<?php

namespace App\Services;

use App\Exceptions\ConsumerDeadlineExceeded;
use App\Models\OutboxMessage;
use App\Support\ConsumerDeadline;
use Illuminate\Support\Facades\Log;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use Throwable;

class OrderPublisher
{
    private const EXCHANGE = 'seblak.events';

    public function publish(
        OutboxMessage $outboxMessage,
        ?ConsumerDeadline $handlerDeadline = null,
        ?ConsumerDeadline $databaseDeadline = null,
    ): bool {
        $connection = null;
        $channel = null;

        try {
            $connection = $this->createConnection($handlerDeadline);

            $channel = $connection->channel();
            $channel->exchange_declare(
                self::EXCHANGE,
                'topic',
                false,
                true,
                false
            );
            $handlerDeadline?->throwIfExpired();
            $channel->confirm_select();
            $handlerDeadline?->throwIfExpired();

            $returned = null;
            $nacked = false;
            $channel->set_return_listener(
                function ($replyCode, $replyText) use (&$returned): void {
                    $returned = "RabbitMQ menolak routing ({$replyCode}): {$replyText}";
                }
            );
            $channel->set_nack_handler(function () use (&$nacked): void {
                $nacked = true;
            });

            $message = new AMQPMessage(
                json_encode($outboxMessage->payload, JSON_THROW_ON_ERROR),
                [
                    'content_type' => 'application/json',
                    'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT,
                    'message_id' => $outboxMessage->event_id,
                    'type' => $outboxMessage->event_name,
                ]
            );

            $handlerDeadline?->throwIfExpired();
            $databaseDeadline?->throwIfExpired();
            $channel->basic_publish(
                $message,
                self::EXCHANGE,
                $outboxMessage->event_name,
                true,
                false
            );
            $handlerDeadline?->throwIfExpired();
            $timeout = $this->requiredDeadlineSeconds('publisher_confirm_deadline_seconds');
            if ($handlerDeadline !== null) {
                $cleanupReserve = $this->requiredDeadlineSeconds('channel_rpc_timeout_seconds')
                    + $this->requiredDeadlineSeconds('connection_close_timeout_seconds');
                $remainingForPublish = $handlerDeadline->remainingSeconds() - $cleanupReserve;
                if ($remainingForPublish <= 0) {
                    throw new ConsumerDeadlineExceeded('Sisa deadline tidak cukup untuk confirm dan penutupan koneksi.');
                }
                $timeout = min($timeout, $remainingForPublish);
            }
            $channel->wait_for_pending_acks_returns($timeout);
            $handlerDeadline?->throwIfExpired();
            $databaseDeadline?->throwIfExpired();

            if ($nacked) {
                throw new \RuntimeException('RabbitMQ menolak publisher confirm.');
            }

            if ($returned !== null) {
                throw new \RuntimeException($returned);
            }

            $outboxMessage->forceFill([
                'attempts' => $outboxMessage->attempts + 1,
                'last_error' => null,
                'published_at' => now(),
            ])->save();
            $databaseDeadline?->throwIfExpired();
            $handlerDeadline?->throwIfExpired();

            Log::info('Outbox event dikonfirmasi RabbitMQ', [
                'event_id' => $outboxMessage->event_id,
                'event' => $outboxMessage->event_name,
                'aggregate_id' => $outboxMessage->aggregate_id,
            ]);

            return true;
        } catch (Throwable $e) {
            $diagnostic = $this->safeDiagnostic($e);
            if (! ($handlerDeadline?->isExpired() ?? false) && ! ($databaseDeadline?->isExpired() ?? false)) {
                try {
                    $outboxMessage->forceFill([
                        'attempts' => $outboxMessage->attempts + 1,
                        'last_error' => $diagnostic,
                    ])->save();
                } catch (Throwable $databaseException) {
                    Log::warning('Outbox gagal mencatat hasil publish; row tetap dapat dikirim ulang', [
                        'event_id' => $outboxMessage->event_id,
                        'exception' => class_basename($databaseException),
                    ]);
                }
            }

            Log::error('Outbox event gagal dikirim; pesan tetap tertunda', [
                'event_id' => $outboxMessage->event_id,
                'event' => $outboxMessage->event_name,
                'aggregate_id' => $outboxMessage->aggregate_id,
                'error' => $diagnostic,
                'exception' => class_basename($e),
                'error_code' => $e->getCode(),
            ]);

            return false;
        } finally {
            if (($handlerDeadline?->isExpired() ?? false) || ($connection !== null && $channel !== null && ! $connection->isConnected())) {
                $this->forceClose($connection);
            } elseif ($channel !== null) {
                try {
                    $channel->close();
                } catch (Throwable $e) {
                    Log::warning('Outbox RabbitMQ channel gagal ditutup', [
                        'error' => $this->safeDiagnostic($e),
                        'exception' => class_basename($e),
                        'error_code' => $e->getCode(),
                    ]);
                    $this->forceClose($connection);
                }
            }

            if (! ($handlerDeadline?->isExpired() ?? false) && $connection !== null) {
                try {
                    if ($connection->isConnected()) {
                        $connection->close();
                    }
                } catch (Throwable $e) {
                    Log::warning('Outbox RabbitMQ connection gagal ditutup', [
                        'error' => $this->safeDiagnostic($e),
                        'exception' => class_basename($e),
                        'error_code' => $e->getCode(),
                    ]);
                    $this->forceClose($connection);
                }
            } elseif ($connection !== null) {
                $this->forceClose($connection);
            }
        }
    }

    private function requiredDeadlineSeconds(string $key): float
    {
        $value = config('graceful_drain.'.$key);
        if (! is_numeric($value) || ! is_finite((float) $value) || (float) $value <= 0) {
            throw new \RuntimeException('Konfigurasi graceful_drain.'.$key.' harus diisi dengan angka positif.');
        }

        return (float) $value;
    }

    protected function createConnection(?ConsumerDeadline $handlerDeadline): AMQPStreamConnection
    {
        return new AMQPStreamConnection(
            config('rabbitmq.host'),
            config('rabbitmq.port'),
            config('rabbitmq.user'),
            config('rabbitmq.password'),
            config('rabbitmq.vhost'),
            connection_timeout: $this->connectionTimeout($handlerDeadline),
            read_write_timeout: (float) config('rabbitmq.read_write_timeout', 3),
            keepalive: (bool) config('rabbitmq.keepalive', false),
            heartbeat: (int) config('rabbitmq.heartbeat', 0),
            channel_rpc_timeout: $this->channelRpcTimeout($handlerDeadline),
        );
    }

    private function connectionTimeout(?ConsumerDeadline $handlerDeadline): float
    {
        $timeout = $this->requiredDeadlineSeconds('connection_close_timeout_seconds');

        return $handlerDeadline === null ? $timeout : $handlerDeadline->timeoutFor($timeout);
    }

    private function channelRpcTimeout(?ConsumerDeadline $handlerDeadline): float
    {
        $timeout = $this->requiredDeadlineSeconds('channel_rpc_timeout_seconds');

        return $handlerDeadline === null ? $timeout : $handlerDeadline->timeoutFor($timeout);
    }

    private function forceClose(?AMQPStreamConnection $connection): void
    {
        if ($connection === null) {
            return;
        }

        try {
            $connection->getIO()->close();
        } catch (Throwable $exception) {
            Log::warning('Outbox RabbitMQ transport gagal ditutup paksa', [
                'exception' => class_basename($exception),
            ]);
        }
    }

    private function safeDiagnostic(Throwable $exception): string
    {
        $message = strtolower($exception->getMessage());
        $diagnostics = [
            'connection refused' => 'Broker connection refused',
            'connection timed out' => 'Broker connection timed out',
            'operation timed out' => 'Broker connection timed out',
            'network is unreachable' => 'Broker network unreachable',
            'no route to host' => 'Broker route unavailable',
            'temporary failure in name resolution' => 'Broker hostname resolution failed',
            'name or service not known' => 'Broker hostname resolution failed',
            'broken pipe' => 'Broker connection interrupted',
            'server unexpectedly closed' => 'Broker connection closed',
        ];

        foreach ($diagnostics as $needle => $diagnostic) {
            if (str_contains($message, $needle)) {
                return $diagnostic;
            }
        }

        return sprintf('Broker publish failed (%s, code %s)', class_basename($exception), $exception->getCode());
    }
}
