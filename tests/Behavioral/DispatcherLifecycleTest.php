<?php

namespace BlueFission\Tests\Behavioral;

use BlueFission\Behavioral\Behaves;
use BlueFission\Behavioral\Dispatches;
use BlueFission\Behavioral\IDispatcher;
use BlueFission\Behavioral\Behaviors\Event;
use BlueFission\Behavioral\Behaviors\Handler;
use BlueFission\Behavioral\Behaviors\HandlerCollection;
use BlueFission\Behavioral\Behaviors\Meta;

class DispatcherLifecycleTest extends \PHPUnit\Framework\TestCase
{
    public function testDispatcherInitializationNotificationFailureIsAtMostOnce(): void
    {
        $attempts = 0;
        $handlers = new HandlerCollection();
        $handlers->add(new Handler(new Event(Event::INITIALIZED), function () use (&$attempts): void {
            $attempts++;
            throw new \RuntimeException('Initialization observer failed.');
        }));

        $dispatcher = new class implements IDispatcher {
            use Dispatches;
        };

        try {
            $dispatcher->initializeDispatches($handlers);
            $this->fail('The initialization observer exception should propagate.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Initialization observer failed.', $exception->getMessage());
        }

        // The capability is prepared before notification. A retry is therefore
        // idempotent and does not retry the failed observer notification.
        $this->assertSame($dispatcher, $dispatcher->initializeDispatches());
        $this->assertSame(1, $attempts);

        $dispatched = 0;
        $dispatcher->behavior('usable-after-notification-failure', function () use (&$dispatched): void {
            $dispatched++;
        });
        $dispatcher->dispatch('usable-after-notification-failure');

        $this->assertSame(1, $dispatched);
    }

    public function testDispatcherLifecycleNotificationsCarryCapabilityMetadata(): void
    {
        $metadata = [];
        $handlers = new HandlerCollection();

        $handlers->add(new Handler(new Event(Event::INITIALIZED), function ($behavior, $args) use (&$metadata): void {
            $metadata['initialized'] = $args instanceof Meta ? $args : null;
        }));
        $handlers->add(new Handler(new Event(Event::FINALIZED), function ($behavior, $args) use (&$metadata): void {
            $metadata['finalized'] = $args instanceof Meta ? $args : null;
        }));

        $dispatcher = new class implements IDispatcher {
            use Dispatches;
        };

        $dispatcher->initializeDispatches($handlers);
        $dispatcher->finalizeDispatches();

        $this->assertInstanceOf(Meta::class, $metadata['initialized']);
        $this->assertSame('dispatches', $metadata['initialized']->data['capability']);
        $this->assertSame('initialized', $metadata['initialized']->data['stage']);
        $this->assertInstanceOf(Meta::class, $metadata['finalized']);
        $this->assertSame('dispatches', $metadata['finalized']->data['capability']);
        $this->assertSame('finalized', $metadata['finalized']->data['stage']);
    }

    public function testBehavioralAndDispatcherLifecycleEventsRemainCapabilityScoped(): void
    {
        $metadata = [];
        $handlers = new HandlerCollection();

        $handlers->add(new Handler(new Event(Event::INITIALIZED), function ($behavior, $args) use (&$metadata): void {
            $meta = $args instanceof Meta ? $args : (is_array($args) ? ($args[0] ?? null) : null);
            if ($meta instanceof Meta) {
                $metadata['initialized'][] = $meta->data['capability'] ?? null;
            }
        }));
        $handlers->add(new Handler(new Event(Event::FINALIZED), function ($behavior, $args) use (&$metadata): void {
            $meta = $args instanceof Meta ? $args : (is_array($args) ? ($args[0] ?? null) : null);
            if ($meta instanceof Meta) {
                $metadata['finalized'][] = $meta->data['capability'] ?? null;
            }
        }));

        $object = new class implements IDispatcher {
            use Behaves;
        };

        $object->initializeBehaves($handlers);
        $object->finalizeBehaves();

        $this->assertSame(['dispatches', 'behaves'], $metadata['initialized']);
        $this->assertSame(['behaves', 'dispatches'], $metadata['finalized']);
    }
}
