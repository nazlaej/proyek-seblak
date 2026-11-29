<?php

namespace App\Console\Commands;

use App\Models\AntrianDapur;
use Closure;
use Illuminate\Console\Command;
use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use PhpAmqpLib\Wire\AMQPTable;
use Throwable;

class DapurConsumer extends Command
{
    private const MAX_RETRIES = 3;

    protected $signature = 'dapur:consume-orders';

    protected $description = 'Menerima event order.created dari RabbitMQ dan menyimpannya ke antrian dapur';

    /** Simpan satu envelope event order.created; kunci unik order_id melindungi replay serentak. */
    public function processEvent(array $event): bool
    {
        if (! isset($event['data']) || ! is_array($event['data'])) {
            throw new InvalidOrderEvent('Payload pesanan tidak valid.');
        }

        $data = $event['data'];
        if (! isset($data['id'])) {
            throw new InvalidOrderEvent('Payload pesanan tidak memiliki id.');
        }

        $antrian = AntrianDapur::firstOrCreate(
            ['order_id' => $data['id']],
            [
                'nama_pelanggan' => $data['nama_pelanggan'] ?? '-',
                'detail_item' => $data['items'] ?? [],
                'status' => 'menunggu',
            ],
        );

        return $antrian->wasRecentlyCreated;
    }

    /** Callback ini dipisah agar alur decode, ACK, retry, dan DLQ dapat diuji tanpa broker. */
    public function consumerCallback(): Closure
    {
        return function (AMQPMessage $message): void {
            try {
                $payload = json_decode($message->getBody(), true, 512, JSON_THROW_ON_ERROR);
                if (! is_array($payload)) {
                    throw new InvalidOrderEvent('Payload pesanan tidak valid.');
                }

                $created = $this->processEvent($payload);
                $orderId = $payload['data']['id'] ?? '?';

                if ($created) {
                    $this->info('PESANAN MASUK KE DAPUR: pesanan #'.$orderId.' atas nama '.($payload['data']['nama_pelanggan'] ?? '-'));
                } else {
                    $this->line('Pesanan #'.$orderId.' sudah tercatat; duplikat dilewati.');
                }

                $message->ack();
            } catch (InvalidOrderEvent|\JsonException $exception) {
                $this->sendToDeadLetterOrRequeue($message, $exception);
            } catch (Throwable $exception) {
                $this->retryOrDeadLetter($message, $exception);
            }
        };
    }

    private function retryOrDeadLetter(AMQPMessage $message, Throwable $exception): void
    {
        $attempt = $this->retryCount($message);

        try {
            if ($attempt < self::MAX_RETRIES) {
                $this->publishConfirmed(
                    $message->getChannel(),
                    $this->copyMessageWithRetryCount($message, $attempt + 1),
                    'dapur.retry',
                    'order.created.retry',
                );
                $message->ack();
                $this->warn('Gagal sementara; retry '.($attempt + 1).'/'.self::MAX_RETRIES.' dijadwalkan: '.$exception->getMessage());

                return;
            }

            $this->publishDeadLetter($message);
            $message->ack();
            $this->error('Retry habis; pesan dipindahkan ke dapur.orders.dlq: '.$exception->getMessage());
        } catch (Throwable $deliveryError) {
            $this->nackForBrokerRecovery($message, $deliveryError);
        }
    }

    private function sendToDeadLetterOrRequeue(AMQPMessage $message, Throwable $exception): void
    {
        try {
            $this->publishDeadLetter($message);
            $message->ack();
            $this->error('Pesan tidak valid dipindahkan ke dapur.orders.dlq: '.$exception->getMessage());
        } catch (Throwable $deliveryError) {
            $this->nackForBrokerRecovery($message, $deliveryError);
        }
    }

    private function nackForBrokerRecovery(AMQPMessage $message, Throwable $exception): void
    {
        try {
            $message->nack(true);
        } catch (Throwable) {
            // Jika koneksi sudah putus, RabbitMQ mengembalikan pesan yang belum di-ACK.
        }

        $this->error('Pengiriman retry/DLQ belum terkonfirmasi; pesan tidak di-ACK: '.$exception->getMessage());
    }

    private function retryCount(AMQPMessage $message): int
    {
        if (! $message->has('application_headers')) {
            return 0;
        }

        $headers = $message->get('application_headers');
        $values = $headers instanceof AMQPTable ? $headers->getNativeData() : (is_array($headers) ? $headers : []);

        return max(0, (int) ($values['x-retry-count'] ?? 0));
    }

    private function copyMessageWithRetryCount(AMQPMessage $message, int $retryCount): AMQPMessage
    {
        $headers = [];
        if ($message->has('application_headers')) {
            $current = $message->get('application_headers');
            $headers = $current instanceof AMQPTable ? $current->getNativeData() : (is_array($current) ? $current : []);
        }
        $headers['x-retry-count'] = $retryCount;

        $properties = $this->messageProperties($message);
        $properties['delivery_mode'] = AMQPMessage::DELIVERY_MODE_PERSISTENT;
        $properties['application_headers'] = new AMQPTable($headers);

        return new AMQPMessage($message->getBody(), $properties);
    }

    private function publishDeadLetter(AMQPMessage $message): void
    {
        $properties = $this->messageProperties($message);
        $properties['delivery_mode'] = AMQPMessage::DELIVERY_MODE_PERSISTENT;

        $this->publishConfirmed(
            $message->getChannel(),
            new AMQPMessage($message->getBody(), $properties),
            'dapur.dlx',
            '',
        );
    }

    private function messageProperties(AMQPMessage $message): array
    {
        return $message->get_properties();
    }

    private function publishConfirmed(AMQPChannel $channel, AMQPMessage $message, string $exchange, string $routingKey): void
    {
        $returned = null;
        $channel->set_return_listener(function ($replyCode, $replyText) use (&$returned): void {
            $returned = "RabbitMQ menolak routing ({$replyCode}): {$replyText}";
        });
        $channel->basic_publish($message, $exchange, $routingKey, true, false);
        $channel->wait_for_pending_acks_returns();

        if ($returned !== null) {
            throw new \RuntimeException($returned);
        }
    }

    public function handle(): int
    {
        $connection = new AMQPStreamConnection(
            config('rabbitmq.host'),
            config('rabbitmq.port'),
            config('rabbitmq.user'),
            config('rabbitmq.password'),
            config('rabbitmq.vhost')
        );

        $channel = $connection->channel();
        $channel->exchange_declare('seblak.events', 'topic', false, true, false);
        $channel->exchange_declare('dapur.dlx', 'fanout', false, true, false);
        $channel->queue_declare('dapur.orders.dlq', false, true, false, false);
        $channel->queue_bind('dapur.orders.dlq', 'dapur.dlx');
        $channel->exchange_declare('dapur.retry', 'direct', false, true, false);
        $channel->queue_declare('dapur.orders.retry', false, true, false, false, false, new AMQPTable([
            'x-message-ttl' => 5000,
            'x-dead-letter-exchange' => 'seblak.events',
            'x-dead-letter-routing-key' => 'order.created',
        ]));
        $channel->queue_bind('dapur.orders.retry', 'dapur.retry', 'order.created.retry');
        // Keep the existing main queue declaration and order.created routing key unchanged.
        $channel->queue_declare('dapur.orders', false, true, false, false);
        $channel->queue_bind('dapur.orders', 'seblak.events', 'order.created');
        $channel->confirm_select();
        $channel->basic_qos(null, 1, null);

        $this->info('Dapur menunggu pesanan... Tekan Ctrl+C untuk berhenti.');
        $channel->basic_consume('dapur.orders', '', false, false, false, false, $this->consumerCallback());

        try {
            while ($channel->is_consuming()) {
                $channel->wait();
            }
        } finally {
            $channel->close();
            $connection->close();
        }

        return self::SUCCESS;
    }
}
