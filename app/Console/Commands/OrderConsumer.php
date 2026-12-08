<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use Throwable;

class OrderConsumer extends Command
{
    protected $signature = 'rabbitmq:consume-orders';

    protected $description = 'Menerima event pesanan dari RabbitMQ';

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

        $channel->exchange_declare(
            'seblak.events',
            'topic',
            false,
            true,
            false
        );

        $channel->queue_declare(
            'seblak.orders',
            false,
            true,
            false,
            false
        );

        $channel->queue_bind(
            'seblak.orders',
            'seblak.events',
            'order.created'
        );

        // Memproses satu pesan sekaligus per consumer agar adil dan cepat.
        $channel->basic_qos(null, 1, null);

        $this->info('Menunggu pesanan dari RabbitMQ... Tekan Ctrl+C untuk berhenti.');

        Log::info('RabbitMQ consumer siap menerima pesan', [
            'queue' => 'seblak.orders',
            'routing_key' => 'order.created',
            'pid' => getmypid(),
        ]);

        $callback = function (AMQPMessage $message) {
            $startedAt = microtime(true);

            try {
                $data = json_decode($message->getBody(), true, 512, JSON_THROW_ON_ERROR);
                $order = is_array($data) ? ($data['data'] ?? null) : null;
                if (! is_array($data)
                    || ! is_string($data['event_id'] ?? null)
                    || trim($data['event_id']) === ''
                    || ($data['event'] ?? null) !== 'order.created'
                    || ! is_array($order)
                    || ! is_int($order['id'] ?? null)
                    || $order['id'] < 1
                    || ! is_string($order['nama_menu'] ?? null)
                    || trim($order['nama_menu']) === ''
                    || ! is_int($order['jumlah'] ?? null)
                    || $order['jumlah'] < 1
                    || ! in_array($order['status'] ?? null, ['menunggu', 'diterima', 'dimasak', 'siap', 'selesai', 'dibatalkan'], true)
                    || ! is_numeric($order['total_harga'] ?? null)
                    || ! is_finite((float) $order['total_harga'])
                    || (float) $order['total_harga'] < 0
                    || ! is_array($order['items'] ?? null)
                    || $order['items'] === []
                    || ($order['status_pembayaran'] ?? null) !== 'lunas') {
                    throw new \InvalidArgumentException('Event order.created tidak valid atau belum lunas.');
                }
                foreach ($order['items'] as $item) {
                    if (! is_array($item)
                        || ! is_int($item['menu_id'] ?? null)
                        || $item['menu_id'] < 1
                        || ! is_string($item['nama_menu'] ?? null)
                        || trim($item['nama_menu']) === ''
                        || ! is_int($item['jumlah'] ?? null)
                        || $item['jumlah'] < 1
                        || ! is_numeric($item['harga_satuan'] ?? null)
                        || ! is_finite((float) $item['harga_satuan'])
                        || (float) $item['harga_satuan'] < 0
                        || ! is_numeric($item['subtotal'] ?? null)
                        || ! is_finite((float) $item['subtotal'])
                        || (float) $item['subtotal'] < 0) {
                        throw new \InvalidArgumentException('Detail item order.created tidak valid.');
                    }
                }

                $eventId = $data['event_id'];
                $orderId = $order['id'];

                $message->ack();

                Log::info('RabbitMQ pesan diproses dan di-ACK', [
                    'event_id' => $eventId,
                    'event' => $data['event'],
                    'order_id' => $orderId,
                    'result' => 'processed',
                    'routing_key' => $message->get('routing_key'),
                    'durasi_ms' => round((microtime(true) - $startedAt) * 1000, 2),
                    'pid' => getmypid(),
                ]);
            } catch (Throwable $e) {
                // Menolak pesan tanpa requeue agar tidak berputar tanpa akhir,
                // namun tetap tercatat agar tidak hilang secara diam-diam.
                $message->nack(false);

                $this->error('Gagal memproses event pesanan; pesan di-NACK.');

                Log::warning('RabbitMQ event pesanan ditolak', [
                    'event_id' => is_array($data ?? null) && is_string($data['event_id'] ?? null) ? $data['event_id'] : null,
                    'order_id' => is_array($data['data'] ?? null) && is_int($data['data']['id'] ?? null) ? $data['data']['id'] : null,
                    'event' => is_array($data ?? null) && is_string($data['event'] ?? null) ? $data['event'] : null,
                    'result' => 'rejected',
                    'pid' => getmypid(),
                ]);
            }
        };

        $channel->basic_consume(
            'seblak.orders',
            '',
            false,
            false,
            false,
            false,
            $callback
        );

        try {
            while ($channel->is_consuming()) {
                $channel->wait();
            }
        } finally {
            $channel->close();
            $connection->close();

            Log::info('RabbitMQ consumer berhenti', [
                'pid' => getmypid(),
            ]);
        }

        return self::SUCCESS;
    }
}
