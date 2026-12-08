<?php

namespace App\Console\Commands;

use App\Exceptions\ConsumerDeadlineExceeded;
use App\Services\OrderOutbox;
use App\Services\OrderPublisher;
use App\Services\ProcessKitchenStatusCommand;
use App\Support\ConsumerDeadline;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use JsonException;
use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Exception\AMQPTimeoutException;
use PhpAmqpLib\Message\AMQPMessage;
use Throwable;

class ConsumeKitchenStatusCommands extends Command
{
    protected $signature = 'pesanan:consume-kitchen-status';

    protected $description = 'Menerima perintah perubahan status dari layanan Dapur';

    private bool $drainRequested = false;

    private bool $transportCloseRequired = false;

    private ?ConsumerDeadline $handlerDeadline = null;

    private ?ConsumerDeadline $databaseDeadline = null;

    private ?ConsumerDeadline $drainDeadline = null;

    public function handle(ProcessKitchenStatusCommand $processor, OrderOutbox $outbox, OrderPublisher $publisher): int
    {
        $this->validateDeadlineConfiguration();
        $this->drainRequested = false;
        $this->transportCloseRequired = false;
        $this->drainDeadline = null;
        $this->trap([SIGTERM, SIGINT], function (int $signal): void {
            $this->requestDrain($signal);
        });

        $connection = null;
        $channel = null;

        try {
            $connection = $this->createConnection();
            $this->assertNotDraining();
            $channel = $connection->channel();
            $this->assertNotDraining();
            $channel->exchange_declare('seblak.commands', 'topic', false, true, false);
            $this->assertNotDraining();
            $channel->queue_declare('pesanan.kitchen-status', false, true, false, false);
            $this->assertNotDraining();
            $channel->queue_bind('pesanan.kitchen-status', 'seblak.commands', 'order.status_update_requested');
            $this->assertNotDraining();
            $channel->basic_qos(null, 1, null);
            $this->assertNotDraining();

            $this->info('Menunggu perintah perubahan status Dapur.');
            $this->consumeMessages($channel, $processor, $outbox, $publisher);

            return self::SUCCESS;
        } finally {
            if (! $this->transportCloseRequired && $channel !== null) {
                try {
                    $channel->close();
                } catch (Throwable $exception) {
                    report($exception);
                    $this->transportCloseRequired = true;
                }
            }

            if ($this->transportCloseRequired) {
                $this->forceCloseTransport($connection);
            } elseif ($connection !== null) {
                try {
                    if ($connection->isConnected()) {
                        $connection->close();
                    }
                } catch (Throwable $exception) {
                    report($exception);
                    $this->forceCloseTransport($connection);
                }
            }
        }
    }

    protected function createConnection(): AMQPStreamConnection
    {
        return new AMQPStreamConnection(
            config('rabbitmq.host'), config('rabbitmq.port'), config('rabbitmq.user'), config('rabbitmq.password'), config('rabbitmq.vhost'),
            connection_timeout: $this->requiredDeadlineSeconds('connection_close_timeout_seconds'),
            read_write_timeout: (float) config('rabbitmq.read_write_timeout', 3),
            keepalive: (bool) config('rabbitmq.keepalive', false),
            heartbeat: (int) config('rabbitmq.heartbeat', 0),
            channel_rpc_timeout: $this->requiredDeadlineSeconds('channel_rpc_timeout_seconds'),
        );
    }

    protected function consumeMessages(
        AMQPChannel $channel,
        ProcessKitchenStatusCommand $processor,
        OrderOutbox $outbox,
        OrderPublisher $publisher,
    ): void {
        $consumerTag = '';
        $consumerCancelStarted = false;
        $callback = $this->consumerCallback($processor, $outbox, $publisher);
        $guardedCallback = function (AMQPMessage $message) use ($callback): void {
            if ($this->drainRequested) {
                $this->transportCloseRequired = true;

                return;
            }

            $callback($message);
        };

        $consumerTag = $channel->basic_consume(
            'pesanan.kitchen-status', '', false, false, false, false, $guardedCallback,
        );

        while ($channel->is_consuming() && ! $this->drainRequested && ! $this->transportCloseRequired) {
            try {
                $channel->wait(null, false, 1);
            } catch (AMQPTimeoutException) {
                // Poll periodically so idle consumers can observe shutdown signals.
            }
        }

        if ($this->drainRequested && ! $this->transportCloseRequired && ! $consumerCancelStarted && $channel->is_consuming()) {
            $consumerCancelStarted = true;
            try {
                $this->cancelConsumer($channel, $consumerTag);
            } catch (Throwable $exception) {
                $this->transportCloseRequired = true;
                report($exception);
            }
        }
    }

    protected function consumerCallback(
        ProcessKitchenStatusCommand $processor,
        OrderOutbox $outbox,
        OrderPublisher $publisher,
    ): \Closure {
        return function (AMQPMessage $message) use ($processor, $outbox, $publisher): void {
            try {
                $this->handlerDeadline = ConsumerDeadline::afterSeconds($this->requiredDeadlineSeconds('handler_deadline_seconds'));
                $this->databaseDeadline = ConsumerDeadline::afterSeconds($this->requiredDeadlineSeconds('database_deadline_seconds'));
                $payload = json_decode($message->getBody(), true, 512, JSON_THROW_ON_ERROR);
                if (! is_array($payload)) {
                    throw new \InvalidArgumentException('Perintah status dapur tidak valid.');
                }

                $event = $processor->process($payload, $outbox, $this->handlerDeadline, $this->databaseDeadline);
                $this->assertHandlerDeadline();
                if ($event !== null && ! $publisher->publish($event, $this->handlerDeadline)) {
                    $this->nackSafely($message, true);

                    return;
                }

                $this->assertHandlerDeadline();
                $message->ack();
            } catch (\InvalidArgumentException|\DomainException|ModelNotFoundException|JsonException $exception) {
                report($exception);
                $this->nackSafely($message, false);
            } catch (Throwable $exception) {
                report($exception);
                if ($exception instanceof ConsumerDeadlineExceeded && $this->drainRequested) {
                    $this->transportCloseRequired = true;

                    return;
                }

                $this->nackSafely($message, true);
            } finally {
                $this->handlerDeadline = null;
                $this->databaseDeadline = null;
            }
        };
    }

    protected function requestDrain(int $signal): void
    {
        if (in_array($signal, [SIGTERM, SIGINT], true)) {
            $this->drainRequested = true;
            $this->drainDeadline = ConsumerDeadline::afterSeconds(
                max(
                    $this->requiredDeadlineSeconds('handler_deadline_seconds'),
                    $this->requiredDeadlineSeconds('channel_rpc_timeout_seconds'),
                    1.0,
                )
                + $this->requiredDeadlineSeconds('cancel_deadline_seconds')
                + $this->requiredDeadlineSeconds('channel_rpc_timeout_seconds')
                + $this->requiredDeadlineSeconds('connection_close_timeout_seconds'),
            );
        }
    }

    protected function cancelConsumer(AMQPChannel $channel, string $consumerTag): void
    {
        $timeout = $this->requiredDeadlineSeconds('cancel_deadline_seconds');
        if ($this->drainDeadline !== null) {
            $timeout = $this->drainDeadline->timeoutFor($timeout);
        }

        $channel->basic_cancel($consumerTag, false, true);
        $channel->wait(['60,31'], false, $timeout);
    }

    private function requiredDeadlineSeconds(string $key): float
    {
        $value = config('graceful_drain.'.$key);
        if (! is_numeric($value) || ! is_finite((float) $value) || (float) $value <= 0) {
            throw new \RuntimeException('Konfigurasi graceful_drain.'.$key.' harus diisi dengan angka positif.');
        }

        return (float) $value;
    }

    private function validateDeadlineConfiguration(): void
    {
        foreach ([
            'handler_deadline_seconds',
            'database_deadline_seconds',
            'publisher_confirm_deadline_seconds',
            'cancel_deadline_seconds',
            'channel_rpc_timeout_seconds',
            'connection_close_timeout_seconds',
        ] as $key) {
            $this->requiredDeadlineSeconds($key);
        }

        if ($this->requiredDeadlineSeconds('channel_rpc_timeout_seconds') > (float) config('rabbitmq.read_write_timeout', 3)) {
            throw new \RuntimeException('Channel RPC timeout tidak boleh melebihi read/write timeout php-amqplib.');
        }
    }

    private function assertHandlerDeadline(): void
    {
        $this->handlerDeadline?->throwIfExpired();
        $this->drainDeadline?->throwIfExpired();
    }

    private function assertNotDraining(): void
    {
        if ($this->drainRequested) {
            throw new ConsumerDeadlineExceeded('Drain dimulai; setup berikutnya dibatalkan.');
        }
    }

    private function forceCloseTransport(?AMQPStreamConnection $connection): void
    {
        $this->transportCloseRequired = true;
        if ($connection === null) {
            return;
        }

        try {
            $connection->getIO()->close();
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function nackSafely(AMQPMessage $message, bool $requeue): void
    {
        if (($this->handlerDeadline?->isExpired() ?? false) || ($this->drainDeadline?->isExpired() ?? false)) {
            $this->transportCloseRequired = true;

            return;
        }

        try {
            $message->nack($requeue);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
