<?php

namespace Tests\Feature;

use App\Models\OutboxMessage;
use App\Services\OrderPublisher;
use App\Support\ConsumerDeadline;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Exception\AMQPTimeoutException;
use PhpAmqpLib\Message\AMQPMessage;
use Tests\TestCase;

class OrderPublisherDeadlineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'graceful_drain.handler_deadline_seconds' => 10.0,
            'graceful_drain.database_deadline_seconds' => 5.0,
            'graceful_drain.publisher_confirm_deadline_seconds' => 0.5,
            'graceful_drain.cancel_deadline_seconds' => 0.25,
            'graceful_drain.channel_rpc_timeout_seconds' => 0.25,
            'graceful_drain.connection_close_timeout_seconds' => 3.0,
            'rabbitmq.read_write_timeout' => 3.0,
        ]);
        Log::spy();
    }

    public function test_confirm_timeout_keeps_outbox_unpublished_and_returns_failure(): void
    {
        $outbox = $this->pendingOutbox();
        $operations = [];
        $connection = \Mockery::mock(AMQPStreamConnection::class);
        $channel = \Mockery::mock(AMQPChannel::class);
        $connection->shouldReceive('channel')->once()->andReturn($channel);
        $connection->shouldReceive('isConnected')->twice()->andReturn(true);
        $connection->shouldReceive('close')->once()->ordered();
        $channel->shouldReceive('exchange_declare')->once()->ordered();
        $channel->shouldReceive('confirm_select')->once()->ordered();
        $channel->shouldReceive('set_return_listener')->once();
        $channel->shouldReceive('set_nack_handler')->once();
        $channel->shouldReceive('basic_publish')->once()->ordered()->with(
            \Mockery::type(AMQPMessage::class), 'seblak.events', 'order.status_changed', true, false,
        )->andReturnUsing(function () use (&$operations): void {
            $operations[] = 'publish';
        });
        $channel->shouldReceive('wait_for_pending_acks_returns')->once()->with(0.5)->ordered()
            ->andReturnUsing(function () use (&$operations): never {
                $operations[] = 'confirm.timeout';
                throw new AMQPTimeoutException('confirm deadline expired');
            });
        $channel->shouldReceive('close')->once()->ordered();
        $publisher = new class($connection) extends OrderPublisher
        {
            public function __construct(public AMQPStreamConnection $connection) {}

            protected function createConnection(?ConsumerDeadline $handlerDeadline): AMQPStreamConnection
            {
                return $this->connection;
            }
        };

        $result = $publisher->publish($outbox, ConsumerDeadline::afterSeconds(10), ConsumerDeadline::afterSeconds(5));

        $this->assertFalse($result);
        $this->assertSame(['publish', 'confirm.timeout'], $operations);
        $this->assertNull($outbox->fresh()->published_at);
    }

    public function test_confirm_success_finishes_before_outbox_is_marked_published(): void
    {
        $outbox = $this->pendingOutbox();
        $connection = \Mockery::mock(AMQPStreamConnection::class);
        $channel = \Mockery::mock(AMQPChannel::class);
        $connection->shouldReceive('channel')->once()->andReturn($channel);
        $connection->shouldReceive('isConnected')->twice()->andReturn(true);
        $connection->shouldReceive('close')->once()->ordered();
        $channel->shouldReceive('exchange_declare')->once()->ordered();
        $channel->shouldReceive('confirm_select')->once()->ordered();
        $channel->shouldReceive('set_return_listener')->once();
        $channel->shouldReceive('set_nack_handler')->once();
        $channel->shouldReceive('basic_publish')->once()->ordered();
        $channel->shouldReceive('wait_for_pending_acks_returns')->once()->with(0.5)->ordered();
        $channel->shouldReceive('close')->once()->ordered();
        $publisher = new class($connection) extends OrderPublisher
        {
            public function __construct(public AMQPStreamConnection $connection) {}

            protected function createConnection(?ConsumerDeadline $handlerDeadline): AMQPStreamConnection
            {
                return $this->connection;
            }
        };

        $result = $publisher->publish($outbox, ConsumerDeadline::afterSeconds(10), ConsumerDeadline::afterSeconds(5));

        $this->assertTrue($result);
        $this->assertNotNull($outbox->fresh()->published_at);
    }

    public function test_negative_confirm_keeps_outbox_unpublished(): void
    {
        $outbox = $this->pendingOutbox();
        $connection = \Mockery::mock(AMQPStreamConnection::class);
        $channel = \Mockery::mock(AMQPChannel::class);
        $nackHandler = null;
        $connection->shouldReceive('channel')->once()->andReturn($channel);
        $connection->shouldReceive('isConnected')->twice()->andReturn(true);
        $connection->shouldReceive('close')->once();
        $channel->shouldReceive('exchange_declare')->once();
        $channel->shouldReceive('confirm_select')->once();
        $channel->shouldReceive('set_return_listener')->once();
        $channel->shouldReceive('set_nack_handler')->once()->andReturnUsing(function (callable $handler) use (&$nackHandler): void {
            $nackHandler = $handler;
        });
        $channel->shouldReceive('basic_publish')->once();
        $channel->shouldReceive('wait_for_pending_acks_returns')->once()->with(0.5)->andReturnUsing(function () use (&$nackHandler): void {
            $nackHandler();
        });
        $channel->shouldReceive('close')->once();
        $publisher = new class($connection) extends OrderPublisher
        {
            public function __construct(public AMQPStreamConnection $connection) {}

            protected function createConnection(?ConsumerDeadline $handlerDeadline): AMQPStreamConnection
            {
                return $this->connection;
            }
        };

        $result = $publisher->publish($outbox, ConsumerDeadline::afterSeconds(10), ConsumerDeadline::afterSeconds(5));

        $this->assertFalse($result);
        $this->assertNull($outbox->fresh()->published_at);
    }

    private function pendingOutbox(): OutboxMessage
    {
        return OutboxMessage::query()->create([
            'event_id' => (string) Str::uuid(),
            'event_name' => 'order.status_changed',
            'aggregate_type' => 'order',
            'aggregate_id' => '31',
            'payload' => ['event_id' => 'stable-event-id', 'event' => 'order.status_changed'],
        ]);
    }
}
