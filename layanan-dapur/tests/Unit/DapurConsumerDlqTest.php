<?php

namespace Tests\Unit;

use App\Console\Commands\DapurConsumer;
use Illuminate\Console\OutputStyle;
use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Message\AMQPMessage;
use PhpAmqpLib\Wire\AMQPTable;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Tests\TestCase;

class DapurConsumerDlqTest extends TestCase
{
    public function test_dead_letter_preserves_application_headers_and_message_properties(): void
    {
        $headers = [
            'x-retry-count' => 3,
            'trace-id' => 'trace-123',
        ];
        $message = new AMQPMessage('{invalid-json', [
            'content_type' => 'application/json',
            'message_id' => 'event-123',
            'type' => 'order.created',
            'correlation_id' => 'correlation-123',
            'timestamp' => 1730000000,
            'priority' => 4,
            'application_headers' => new AMQPTable($headers),
        ]);
        $channel = \Mockery::mock(AMQPChannel::class);
        $channel->shouldReceive('set_return_listener')->once();
        $channel->shouldReceive('basic_publish')
            ->once()
            ->withArgs(function (AMQPMessage $deadLetter, string $exchange, string $routingKey, bool $mandatory): bool {
                $applicationHeaders = $deadLetter->get('application_headers');

                $this->assertSame('dapur.dlx', $exchange);
                $this->assertSame('', $routingKey);
                $this->assertTrue($mandatory);
                $this->assertSame([
                    'x-retry-count' => 3,
                    'trace-id' => 'trace-123',
                ], $applicationHeaders->getNativeData());
                $this->assertSame('application/json', $deadLetter->get('content_type'));
                $this->assertSame('event-123', $deadLetter->get('message_id'));
                $this->assertSame('order.created', $deadLetter->get('type'));
                $this->assertSame('correlation-123', $deadLetter->get('correlation_id'));
                $this->assertSame(1730000000, $deadLetter->get('timestamp'));
                $this->assertSame(4, $deadLetter->get('priority'));
                $this->assertSame(AMQPMessage::DELIVERY_MODE_PERSISTENT, $deadLetter->get('delivery_mode'));

                return true;
            });
        $channel->shouldReceive('wait_for_pending_acks_returns')->once();
        $channel->shouldReceive('basic_ack')->once()->with(42, false);
        $message->setChannel($channel)->setDeliveryInfo(42, false, 'seblak.events', 'order.created');

        $consumer = new DapurConsumer;
        $consumer->setOutput(new OutputStyle(new ArrayInput([]), new BufferedOutput));
        ($consumer->consumerCallback())($message);

        $this->addToAssertionCount(1);
    }
}
