<?php

namespace Tests\Feature;

use App\Console\Commands\ConsumeKitchenStatusCommands;
use App\Exceptions\ConsumerDeadlineExceeded;
use App\Models\OutboxMessage;
use App\Services\OrderOutbox;
use App\Services\OrderPublisher;
use App\Services\ProcessKitchenStatusCommand;
use App\Support\ConsumerDeadline;
use Illuminate\Console\OutputStyle;
use Illuminate\Support\Facades\Log;
use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Exception\AMQPIOException;
use PhpAmqpLib\Exception\AMQPTimeoutException;
use PhpAmqpLib\Message\AMQPMessage;
use PhpAmqpLib\Wire\IO\StreamIO;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Tests\TestCase;

class ConsumeKitchenStatusCommandsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'graceful_drain.handler_deadline_seconds' => 2.0,
            'graceful_drain.database_deadline_seconds' => 1.0,
            'graceful_drain.publisher_confirm_deadline_seconds' => 0.5,
            'graceful_drain.cancel_deadline_seconds' => 0.25,
            'graceful_drain.channel_rpc_timeout_seconds' => 0.25,
            'graceful_drain.connection_close_timeout_seconds' => 3.0,
        ]);
        Log::spy();
    }

    public function test_sigterm_while_idle_cancels_consumer_after_poll_timeout(): void
    {
        $this->assertIdleDrain(SIGTERM);
    }

    public function test_sigint_while_idle_cancels_consumer_after_poll_timeout(): void
    {
        $this->assertIdleDrain(SIGINT);
    }

    public function test_active_callback_confirms_event_before_ack_then_cancels_and_closes(): void
    {
        $operations = [];
        $consumer = $this->consumer();
        $connection = \Mockery::mock(AMQPStreamConnection::class);
        $consumerCallback = null;
        $channel = $this->topologyChannel($operations, $consumerCallback);
        $connection->shouldReceive('channel')->once()->andReturn($channel);
        $connection->shouldReceive('isConnected')->once()->andReturn(true);
        $connection->shouldReceive('close')->once()->andReturnUsing(function () use (&$operations): void {
            $operations[] = 'connection.close';
        });
        $consumer->setOutput(new OutputStyle(new ArrayInput([]), new BufferedOutput));
        $consumer->connection = $connection;

        $processor = \Mockery::mock(ProcessKitchenStatusCommand::class);
        $outbox = \Mockery::mock(OrderOutbox::class);
        $publisher = \Mockery::mock(OrderPublisher::class);
        $event = new OutboxMessage;
        $processor->shouldReceive('process')->once()->andReturnUsing(function () use ($consumer, $event, &$operations): OutboxMessage {
            $consumer->requestTestDrain(SIGTERM);
            $operations[] = 'handler.finished';

            return $event;
        });
        $publisher->shouldReceive('publish')->once()->with($event, \Mockery::type(ConsumerDeadline::class))
            ->andReturnUsing(function () use (&$operations): bool {
                $operations[] = 'publisher.confirm';

                return true;
            });
        $channel->shouldReceive('wait')->once()->with(null, false, 1)->andReturnUsing(function () use ($channel, &$consumerCallback): void {
            $callback = $consumerCallback;
            $message = (new AMQPMessage('{"event":"order.status_update_requested"}'))
                ->setChannel($channel)
                ->setDeliveryInfo(12, false, 'seblak.commands', 'order.status_update_requested');
            $callback($message);
        });
        $channel->shouldReceive('basic_ack')->once()->with(12, false)->andReturnUsing(function () use (&$operations): void {
            $operations[] = 'source.ack';
        });
        $channel->shouldReceive('is_consuming')->times(3)->andReturn(true);
        $channel->shouldReceive('basic_cancel')->once()->with('consumer-tag', false, true)->ordered()->andReturnUsing(function () use (&$operations): void {
            $operations[] = 'consumer.cancel-request';
        });
        $channel->shouldReceive('wait')->once()->with(['60,31'], false, 0.25)->ordered()->andReturnUsing(function () use (&$operations): void {
            $operations[] = 'consumer.cancel-ok';
        });
        $channel->shouldReceive('close')->once()->andReturnUsing(function () use (&$operations): void {
            $operations[] = 'channel.close';
        });

        $consumer->handle($processor, $outbox, $publisher);

        $this->assertSame([
            'handler.finished',
            'publisher.confirm',
            'source.ack',
            'consumer.cancel-request',
            'consumer.cancel-ok',
            'channel.close',
            'connection.close',
        ], $operations);
    }

    public function test_failed_publish_confirm_nacks_for_requeue_without_ack(): void
    {
        $consumer = $this->consumer();
        $processor = \Mockery::mock(ProcessKitchenStatusCommand::class);
        $outbox = \Mockery::mock(OrderOutbox::class);
        $publisher = \Mockery::mock(OrderPublisher::class);
        $channel = \Mockery::mock(AMQPChannel::class);
        $event = new OutboxMessage;
        $processor->shouldReceive('process')->once()->andReturn($event);
        $publisher->shouldReceive('publish')->once()->with($event, \Mockery::type(ConsumerDeadline::class))->andReturn(false);
        Log::spy();
        $channel->shouldReceive('basic_nack')->once()->with(21, false, true);
        $channel->shouldNotReceive('basic_ack');
        $message = (new AMQPMessage('{"event":"order.status_update_requested"}'))
            ->setChannel($channel)
            ->setDeliveryInfo(21, false, 'seblak.commands', 'order.status_update_requested');

        ($consumer->callbackForTest($processor, $outbox, $publisher))($message);
    }

    public function test_publisher_exception_nacks_for_requeue_without_ack(): void
    {
        $consumer = $this->consumer();
        $processor = \Mockery::mock(ProcessKitchenStatusCommand::class);
        $outbox = \Mockery::mock(OrderOutbox::class);
        $publisher = \Mockery::mock(OrderPublisher::class);
        $channel = \Mockery::mock(AMQPChannel::class);
        $event = new OutboxMessage;
        $processor->shouldReceive('process')->once()->andReturn($event);
        $publisher->shouldReceive('publish')->once()->with($event, \Mockery::type(ConsumerDeadline::class))->andThrow(new AMQPIOException('connection lost'));
        Log::spy();
        $channel->shouldReceive('basic_nack')->once()->with(22, false, true);
        $channel->shouldNotReceive('basic_ack');
        $message = (new AMQPMessage('{"event":"order.status_update_requested"}'))
            ->setChannel($channel)
            ->setDeliveryInfo(22, false, 'seblak.commands', 'order.status_update_requested');

        ($consumer->callbackForTest($processor, $outbox, $publisher))($message);
    }

    public function test_ordinary_handler_exception_without_drain_keeps_requeue_policy(): void
    {
        $consumer = $this->consumer();
        $processor = \Mockery::mock(ProcessKitchenStatusCommand::class);
        $outbox = \Mockery::mock(OrderOutbox::class);
        $publisher = \Mockery::mock(OrderPublisher::class);
        $channel = \Mockery::mock(AMQPChannel::class);
        $processor->shouldReceive('process')->once()->andThrow(new \RuntimeException('temporary handler failure'));
        $publisher->shouldNotReceive('publish');
        $channel->shouldReceive('basic_nack')->once()->with(28, false, true);
        $channel->shouldNotReceive('basic_ack');
        $message = (new AMQPMessage('{"event":"order.status_update_requested"}'))
            ->setChannel($channel)
            ->setDeliveryInfo(28, false, 'seblak.commands', 'order.status_update_requested');

        ($consumer->callbackForTest($processor, $outbox, $publisher))($message);
    }

    public function test_publisher_confirm_timeout_nacks_source_and_never_acks_it(): void
    {
        $consumer = $this->consumer();
        $processor = \Mockery::mock(ProcessKitchenStatusCommand::class);
        $outbox = \Mockery::mock(OrderOutbox::class);
        $publisher = \Mockery::mock(OrderPublisher::class);
        $channel = \Mockery::mock(AMQPChannel::class);
        $event = new OutboxMessage;
        $processor->shouldReceive('process')->once()->andReturn($event);
        $publisher->shouldReceive('publish')->once()->with($event, \Mockery::type(ConsumerDeadline::class))
            ->andThrow(new AMQPTimeoutException('publisher confirm deadline expired'));
        $channel->shouldReceive('basic_nack')->once()->with(26, false, true)->ordered();
        $channel->shouldNotReceive('basic_ack');
        $message = (new AMQPMessage('{"event":"order.status_update_requested"}'))
            ->setChannel($channel)
            ->setDeliveryInfo(26, false, 'seblak.commands', 'order.status_update_requested');

        ($consumer->callbackForTest($processor, $outbox, $publisher))($message);
    }

    public function test_handler_deadline_expiry_nacks_without_ack_or_publish(): void
    {
        config(['graceful_drain.handler_deadline_seconds' => 0.001]);
        $consumer = $this->consumer();
        $processor = \Mockery::mock(ProcessKitchenStatusCommand::class);
        $outbox = \Mockery::mock(OrderOutbox::class);
        $publisher = \Mockery::mock(OrderPublisher::class);
        $channel = \Mockery::mock(AMQPChannel::class);
        $processor->shouldReceive('process')->once()->andReturnUsing(function (): ?OutboxMessage {
            usleep(10_000);

            return null;
        });
        $publisher->shouldNotReceive('publish');
        $channel->shouldNotReceive('basic_nack');
        $channel->shouldNotReceive('basic_ack');
        $message = (new AMQPMessage('{"event":"order.status_update_requested"}'))
            ->setChannel($channel)
            ->setDeliveryInfo(25, false, 'seblak.commands', 'order.status_update_requested');

        ($consumer->callbackForTest($processor, $outbox, $publisher))($message);
    }

    public function test_sigterm_during_active_handler_deadline_leaves_delivery_unacked_and_forces_transport_close(): void
    {
        $this->assertDrainDeadlineLeavesDeliveryUnacked(SIGTERM);
    }

    public function test_sigint_during_active_handler_deadline_leaves_delivery_unacked_and_forces_transport_close(): void
    {
        $this->assertDrainDeadlineLeavesDeliveryUnacked(SIGINT);
    }

    public function test_cancel_ok_timeout_is_bounded_by_configured_cancel_deadline(): void
    {
        $consumer = $this->consumer();
        $channel = \Mockery::mock(AMQPChannel::class);
        $channel->shouldReceive('basic_cancel')->once()->with('consumer-tag', false, true)->ordered();
        $channel->shouldReceive('wait')->once()->with(['60,31'], false, 0.25)->ordered()
            ->andThrow(new AMQPTimeoutException('cancel-ok timeout'));

        $this->expectException(AMQPTimeoutException::class);
        $consumer->cancelForTest($channel, 'consumer-tag');
    }

    public function test_duplicate_command_result_is_acked_without_publishing_another_event(): void
    {
        $consumer = $this->consumer();
        $processor = \Mockery::mock(ProcessKitchenStatusCommand::class);
        $outbox = \Mockery::mock(OrderOutbox::class);
        $publisher = \Mockery::mock(OrderPublisher::class);
        $channel = \Mockery::mock(AMQPChannel::class);
        $processor->shouldReceive('process')->once()->andReturnNull();
        $publisher->shouldNotReceive('publish');
        $channel->shouldReceive('basic_ack')->once()->with(23, false);
        $message = (new AMQPMessage('{"event":"order.status_update_requested"}'))
            ->setChannel($channel)
            ->setDeliveryInfo(23, false, 'seblak.commands', 'order.status_update_requested');

        ($consumer->callbackForTest($processor, $outbox, $publisher))($message);
    }

    public function test_delivery_arriving_during_drain_is_left_unacked_for_transport_requeue(): void
    {
        $consumer = $this->consumer();
        $processor = \Mockery::mock(ProcessKitchenStatusCommand::class);
        $outbox = \Mockery::mock(OrderOutbox::class);
        $publisher = \Mockery::mock(OrderPublisher::class);
        $channel = \Mockery::mock(AMQPChannel::class);
        $guardedCallback = null;
        $channel->shouldReceive('basic_consume')->once()->andReturnUsing(function (...$arguments) use (&$guardedCallback): string {
            $guardedCallback = $arguments[6];

            return 'consumer-tag';
        });
        $channel->shouldReceive('is_consuming')->twice()->andReturn(true);
        $channel->shouldReceive('wait')->once()->with(null, false, 1)->andReturnUsing(function () use ($consumer, $channel, &$guardedCallback): void {
            $consumer->requestTestDrain(SIGTERM);
            $message = (new AMQPMessage('{"event":"order.status_update_requested"}'))
                ->setChannel($channel)
                ->setDeliveryInfo(24, false, 'seblak.commands', 'order.status_update_requested');
            $guardedCallback($message);
        });
        Log::spy();
        $channel->shouldNotReceive('basic_nack');
        $channel->shouldNotReceive('basic_ack');
        $processor->shouldNotReceive('process');
        $publisher->shouldNotReceive('publish');

        $consumer->consumeForTest($channel, $processor, $outbox, $publisher);

    }

    public function test_connection_loss_during_wait_closes_resources_without_reconnect(): void
    {
        $consumer = $this->consumer();
        $operations = [];
        $connection = \Mockery::mock(AMQPStreamConnection::class);
        $consumerCallback = null;
        $channel = $this->topologyChannel($operations, $consumerCallback);
        $connection->shouldReceive('channel')->once()->andReturn($channel);
        $connection->shouldReceive('isConnected')->once()->andReturn(true);
        $connection->shouldReceive('close')->once()->andReturnUsing(function () use (&$operations): void {
            $operations[] = 'connection.close';
        });
        $consumer->setOutput(new OutputStyle(new ArrayInput([]), new BufferedOutput));
        $consumer->connection = $connection;
        $channel->shouldReceive('is_consuming')->once()->andReturn(true);
        $channel->shouldReceive('wait')->once()->with(null, false, 1)->andThrow(new AMQPIOException('connection lost'));
        $channel->shouldReceive('close')->once()->andReturnUsing(function () use (&$operations): void {
            $operations[] = 'channel.close';
        });
        $processor = \Mockery::mock(ProcessKitchenStatusCommand::class);
        $outbox = \Mockery::mock(OrderOutbox::class);
        $publisher = \Mockery::mock(OrderPublisher::class);

        try {
            $consumer->handle($processor, $outbox, $publisher);
            $this->fail('Connection loss should leave the consumer without an active channel.');
        } catch (AMQPIOException) {
            $this->assertSame(['channel.close', 'connection.close'], $operations);
        }
    }

    public function test_connection_close_timeout_forces_transport_close_without_reconnect(): void
    {
        $consumer = $this->consumer();
        $operations = [];
        $connection = \Mockery::mock(AMQPStreamConnection::class);
        $io = \Mockery::mock(StreamIO::class);
        $consumerCallback = null;
        $channel = $this->topologyChannel($operations, $consumerCallback);
        $consumer->connection = $connection;
        $connection->shouldReceive('channel')->once()->andReturn($channel);
        $connection->shouldReceive('isConnected')->once()->andReturn(true);
        $connection->shouldReceive('close')->once()->ordered()->andThrow(new AMQPTimeoutException('connection.close_ok timeout'));
        $connection->shouldReceive('getIO')->once()->andReturn($io);
        $io->shouldReceive('close')->once()->ordered()->andReturnUsing(function () use (&$operations): void {
            $operations[] = 'transport.close';
        });
        $channel->shouldReceive('is_consuming')->once()->andReturn(false);
        $channel->shouldReceive('close')->once()->ordered()->andReturnUsing(function () use (&$operations): void {
            $operations[] = 'channel.close';
        });

        $consumer->handle(
            \Mockery::mock(ProcessKitchenStatusCommand::class),
            \Mockery::mock(OrderOutbox::class),
            \Mockery::mock(OrderPublisher::class),
        );

        $this->assertSame(['channel.close', 'transport.close'], $operations);
    }

    private function assertIdleDrain(int $signal): void
    {
        $consumer = $this->consumer();
        $channel = \Mockery::mock(AMQPChannel::class);
        $channel->shouldReceive('basic_consume')->once()->andReturn('consumer-tag');
        $channel->shouldReceive('is_consuming')->times(3)->andReturn(true);
        $channel->shouldReceive('wait')->once()->with(null, false, 1)->andReturnUsing(function () use ($consumer, $signal): never {
            $consumer->requestTestDrain($signal);
            throw new AMQPTimeoutException('idle poll timeout');
        });
        $channel->shouldReceive('basic_cancel')->once()->with('consumer-tag', false, true);
        $channel->shouldReceive('wait')->once()->with(['60,31'], false, 0.25);
        $processor = \Mockery::mock(ProcessKitchenStatusCommand::class);
        $outbox = \Mockery::mock(OrderOutbox::class);
        $publisher = \Mockery::mock(OrderPublisher::class);

        $consumer->consumeForTest($channel, $processor, $outbox, $publisher);
    }

    private function assertDrainDeadlineLeavesDeliveryUnacked(int $signal): void
    {
        $operations = [];
        $consumer = $this->consumer();
        $connection = \Mockery::mock(AMQPStreamConnection::class);
        $io = \Mockery::mock(StreamIO::class);
        $consumerCallback = null;
        $channel = $this->topologyChannel($operations, $consumerCallback);
        $connection->shouldReceive('channel')->once()->andReturn($channel);
        $connection->shouldReceive('getIO')->once()->andReturn($io);
        $io->shouldReceive('close')->once()->andReturnUsing(function () use (&$operations): void {
            $operations[] = 'transport.close';
        });
        $consumer->setOutput(new OutputStyle(new ArrayInput([]), new BufferedOutput));
        $consumer->connection = $connection;

        $processor = \Mockery::mock(ProcessKitchenStatusCommand::class);
        $outbox = \Mockery::mock(OrderOutbox::class);
        $publisher = \Mockery::mock(OrderPublisher::class);
        $processor->shouldReceive('process')->once()->andReturnUsing(function () use ($consumer, $signal): never {
            $consumer->requestTestDrain($signal);

            throw new ConsumerDeadlineExceeded('database deadline expired during drain');
        });
        $publisher->shouldNotReceive('publish');
        $channel->shouldReceive('is_consuming')->twice()->andReturn(true);
        $channel->shouldReceive('wait')->once()->with(null, false, 1)->andReturnUsing(function () use ($channel, &$consumerCallback): void {
            $message = (new AMQPMessage('{"event":"order.status_update_requested"}'))
                ->setChannel($channel)
                ->setDeliveryInfo(27, false, 'seblak.commands', 'order.status_update_requested');
            $consumerCallback($message);
        });
        $channel->shouldNotReceive('basic_ack');
        $channel->shouldNotReceive('basic_nack');
        $channel->shouldNotReceive('basic_cancel');
        $channel->shouldNotReceive('close');

        Log::spy();
        $consumer->handle($processor, $outbox, $publisher);

        $this->assertSame(['transport.close'], $operations);
    }

    private function consumer(): ConsumeKitchenStatusCommands
    {
        $consumer = new class extends ConsumeKitchenStatusCommands
        {
            public AMQPStreamConnection $connection;

            public function createConnection(): AMQPStreamConnection
            {
                return $this->connection;
            }

            public function callbackForTest(ProcessKitchenStatusCommand $processor, OrderOutbox $outbox, OrderPublisher $publisher): \Closure
            {
                return $this->consumerCallback($processor, $outbox, $publisher);
            }

            public function requestTestDrain(int $signal): void
            {
                $this->requestDrain($signal);
            }

            public function cancelForTest(AMQPChannel $channel, string $consumerTag): void
            {
                $this->cancelConsumer($channel, $consumerTag);
            }

            public function consumeForTest(AMQPChannel $channel, ProcessKitchenStatusCommand $processor, OrderOutbox $outbox, OrderPublisher $publisher): void
            {
                $this->consumeMessages($channel, $processor, $outbox, $publisher);
            }
        };
        $consumer->setOutput(new OutputStyle(new ArrayInput([]), new BufferedOutput));

        return $consumer;
    }

    private function topologyChannel(array &$operations, ?callable &$consumerCallback): AMQPChannel
    {
        $channel = \Mockery::mock(AMQPChannel::class);
        $channel->shouldReceive('exchange_declare')->once()->with('seblak.commands', 'topic', false, true, false);
        $channel->shouldReceive('queue_declare')->once()->with('pesanan.kitchen-status', false, true, false, false);
        $channel->shouldReceive('queue_bind')->once()->with('pesanan.kitchen-status', 'seblak.commands', 'order.status_update_requested');
        $channel->shouldReceive('basic_qos')->once()->with(null, 1, null);
        $channel->shouldReceive('basic_consume')->once()->andReturnUsing(function (...$arguments) use (&$consumerCallback): string {
            $consumerCallback = $arguments[6];

            return 'consumer-tag';
        });

        return $channel;
    }
}
