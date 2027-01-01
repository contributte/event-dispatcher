<?php declare(strict_types = 1);

use Contributte\EventDispatcher\DI\EventDispatcherExtension;
use Contributte\Tester\Toolkit;
use Contributte\Tester\Utils\ContainerBuilder;
use Contributte\Tester\Utils\Neonkit;
use Nette\DI\Compiler;
use Nette\DI\ServiceCreationException;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Contracts\EventDispatcher\Event;
use Tester\Assert;
use Tester\FileMock;
use Tests\Fixtures\BaseSubscriber;
use Tests\Fixtures\ChildSubscriber;
use Tests\Fixtures\FooSubscriber;
use Tests\Fixtures\MultiSubscriber;
use Tests\Fixtures\PrioritizedSubscriber;

require_once __DIR__ . '/../../bootstrap.php';

// No defined subscriber for event
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('events', new EventDispatcherExtension());
			$compiler->addConfig(Neonkit::load(<<<'NEON'
				services:
					foo: Tests\Fixtures\FooSubscriber
			NEON
			));
		})->build();

	/** @var EventDispatcherInterface $em */
	$em = $container->getByType(EventDispatcherInterface::class);

	// Subscriber is not created
	Assert::false($container->isCreated('foo'));

	// Dispatcher has some listeners
	Assert::true($em->hasListeners());

	// Dispatcher has no listeners for event
	Assert::false($em->hasListeners('baz.baz'));

	// Dispatch event
	$em->dispatch(new Event(), 'baz.baz');

	// Subscriber is still not created
	Assert::false($container->isCreated('foo'));

	/** @var FooSubscriber $subscriber */
	$subscriber = $container->getByType(FooSubscriber::class);
	Assert::equal([], $subscriber->onCall);
});

// Dispatch event with defined subscriber
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('events', new EventDispatcherExtension());
			$compiler->addConfig(Neonkit::load(<<<'NEON'
				services:
					foo: Tests\Fixtures\FooSubscriber
			NEON
			));
		})->build();

	/** @var EventDispatcherInterface $em */
	$em = $container->getByType(EventDispatcherInterface::class);

	// Subscriber is not created
	Assert::false($container->isCreated('foo'));

	// Dispatcher has some listeners
	Assert::true($em->hasListeners());

	// Dispatcher has listeners for foobar event
	Assert::true($em->hasListeners('foobar'));

	// Dispatch event
	$event = new Event();
	$em->dispatch($event, 'foobar');

	// Subscriber is already created
	Assert::true($container->isCreated('foo'));

	// Dispatcher has some listeners after instantiation
	Assert::true($em->hasListeners());

	// Dispatcher has listeners for foobar event after instantiation
	Assert::true($em->hasListeners('foobar'));

	/** @var FooSubscriber $subscriber */
	$subscriber = $container->getByType(FooSubscriber::class);
	Assert::equal([$event], $subscriber->onCall);
});

// Register multiple subscribers
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('events', new EventDispatcherExtension());
			$compiler->addConfig(Neonkit::load(<<<'NEON'
				services:
					foo: Tests\Fixtures\FooSubscriber
					bar: Tests\Fixtures\BarSubscriber
			NEON
			));
		})->build();

	Assert::count(2, $container->findByType(EventSubscriberInterface::class));
});

// Register subscriber with more events
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('events', new EventDispatcherExtension());
			$compiler->addConfig(Neonkit::load(<<<'NEON'
				services:
					multi: Tests\Fixtures\MultiSubscriber
			NEON
			));
		})->build();

	/** @var EventDispatcherInterface $em */
	$em = $container->getByType(EventDispatcherInterface::class);

	// Subscriber is not created
	Assert::false($container->isCreated('multi'));

	// Dispatch event
	$event1 = new Event();
	$em->dispatch($event1, 'multi.one');

	$event2 = new Event();
	$em->dispatch($event2, 'multi.two');

	// Subscriber is already created
	Assert::true($container->isCreated('multi'));

	/** @var MultiSubscriber $subscriber */
	$subscriber = $container->getByType(MultiSubscriber::class);
	Assert::equal([$event1, $event2], $subscriber->onCall);
});

// Register prioritized subscriber
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('events', new EventDispatcherExtension());
			$compiler->addConfig(Neonkit::load(<<<'NEON'
				services:
					prioritized: Tests\Fixtures\PrioritizedSubscriber
			NEON
			));
		})->build();

	/** @var EventDispatcherInterface $em */
	$em = $container->getByType(EventDispatcherInterface::class);

	// Subscriber is not created
	Assert::false($container->isCreated('prioritized'));

	// Dispatch event
	$event = new Event();
	$em->dispatch($event, 'prioritized');

	// Subscriber is already created
	Assert::true($container->isCreated('prioritized'));

	/** @var PrioritizedSubscriber $subscriber */
	$subscriber = $container->getByType(PrioritizedSubscriber::class);
	Assert::equal([$event], $subscriber->onCall);
});

// No subscribers at all
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('events', new EventDispatcherExtension());
			$compiler->loadConfig(FileMock::create('', 'neon'));
		})->build();

	/** @var EventDispatcherInterface $em */
	$em = $container->getByType(EventDispatcherInterface::class);

	// Dispatcher has no listeners
	Assert::false($em->hasListeners());
});

// Imported subscriber
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('events', new EventDispatcherExtension());
			$compiler->addConfig(Neonkit::load(<<<'NEON'
				services:
					foo:
						type: Tests\Fixtures\FooSubscriber
						imported: true
			NEON
			));
		})->build();

	$subscriber = new FooSubscriber();
	$container->addService('foo', $subscriber);

	$event = new Event();
	$container->getByType(EventDispatcherInterface::class)->dispatch($event, 'foobar');

	Assert::equal([$event], $subscriber->onCall);
});

// Events of imported interface and abstract class are not known
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('events', new EventDispatcherExtension());
			$compiler->addConfig(Neonkit::load(<<<'NEON'
				services:
					interface:
						type: Symfony\Component\EventDispatcher\EventSubscriberInterface
						imported: true
					abstract:
						type: Tests\Fixtures\AbstractSubscriber
						imported: true
			NEON
			));
		})->build();

	Assert::false($container->getByType(EventDispatcherInterface::class)->hasListeners());
});

// Events of abstract class are known when it implements them
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('events', new EventDispatcherExtension());
			$compiler->addConfig(Neonkit::load(<<<'NEON'
				services:
					base:
						type: Tests\Fixtures\BaseSubscriber
						imported: true
					logger:
						type: Tests\Fixtures\DummyLogger
						imported: true
			NEON
			));
		})->build();

	$subscriber = new class extends BaseSubscriber {

	};
	$container->addService('base', $subscriber);

	$event = new Event();
	$dispatcher = $container->getByType(EventDispatcherInterface::class);
	$dispatcher->dispatch($event, 'base');

	Assert::same(['base'], array_keys($dispatcher->getListeners()));
	Assert::equal([$event], $subscriber->onCall);
});

// Events of service typed by interface are not known
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('events', new EventDispatcherExtension());
			$compiler->addConfig(Neonkit::load(<<<'NEON'
				services:
					foo: Tests\Fixtures\SubscriberFactory::create()
			NEON
			));
		})->build();

	Assert::type(FooSubscriber::class, $container->getService('foo'));
	Assert::false($container->getByType(EventDispatcherInterface::class)->hasListeners());
});

// Aliased subscriber is registered only once
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('events', new EventDispatcherExtension());
			$compiler->addConfig(Neonkit::load(<<<'NEON'
				services:
					first: @foo
					second: @first
					third: @Tests\Fixtures\FooSubscriber
					foo: Tests\Fixtures\FooSubscriber
			NEON
			));
		})->build();

	$event = new Event();
	$container->getByType(EventDispatcherInterface::class)->dispatch($event, 'foobar');

	Assert::equal([$event], $container->getByType(FooSubscriber::class)->onCall);
});

// Alias is registered when listeners of the aliased service are not known
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('events', new EventDispatcherExtension());
			$compiler->addConfig(Neonkit::load(<<<'NEON'
				services:
					foo: Tests\Fixtures\SubscriberFactory::create()
					alias:
						create: @foo
						type: Tests\Fixtures\FooSubscriber
					second: @alias
			NEON
			));
		})->build();

	$event = new Event();
	$container->getByType(EventDispatcherInterface::class)->dispatch($event, 'foobar');

	Assert::equal([$event], $container->getService('foo')->onCall);
});

// Service created from the same class is not an alias
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('events', new EventDispatcherExtension());
			$compiler->addConfig(Neonkit::load(<<<'NEON'
				services:
					first: Tests\Fixtures\FooSubscriber
					second: Tests\Fixtures\FooSubscriber
			NEON
			));
		})->build();

	$event = new Event();
	$container->getByType(EventDispatcherInterface::class)->dispatch($event, 'foobar');

	Assert::equal([$event], $container->getService('first')->onCall);
	Assert::equal([$event], $container->getService('second')->onCall);
});

// Alias with own setup is a separate instance
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('events', new EventDispatcherExtension());
			$compiler->addConfig(Neonkit::load(<<<'NEON'
				services:
					foo: Tests\Fixtures\FooSubscriber
					separate:
						create: @foo
						setup:
							- $onCall([])
			NEON
			));
		})->build();

	$event = new Event();
	$container->getByType(EventDispatcherInterface::class)->dispatch($event, 'foobar');

	Assert::notSame($container->getService('foo'), $container->getService('separate'));
	Assert::equal([$event], $container->getService('foo')->onCall);
	Assert::equal([$event], $container->getService('separate')->onCall);
});

// Alias of container
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('events', new EventDispatcherExtension());
			$compiler->addConfig(Neonkit::load(<<<'NEON'
				services:
					foo: Tests\Fixtures\FooSubscriber
					alias: @container
			NEON
			));
		})->build();

	Assert::same($container, $container->getService('alias'));
	Assert::count(1, $container->getByType(EventDispatcherInterface::class)->getListeners('foobar'));
});

// Circular alias and alias of missing service are reported by Nette DI
Toolkit::test(function (): void {
	$cases = [
		'first: @second, second: @first',
		'first: @Tests\Fixtures\FooSubscriber',
		'first: @missing',
		'first: {create: @Tests\Fixtures\FooSubscriber, autowired: self}, foo: Tests\Fixtures\FooSubscriber',
	];

	foreach ($cases as $services) {
		Assert::exception(function () use ($services): void {
			ContainerBuilder::of()
				->withCompiler(function (Compiler $compiler) use ($services): void {
					$compiler->addExtension('events', new EventDispatcherExtension());
					$compiler->addConfig(Neonkit::load(sprintf('services: {bar: Tests\Fixtures\BarSubscriber, %s}', $services)));
				})->build();
		}, ServiceCreationException::class, '%A%first%A%');
	}
});

// Circular alias with types is not reported by Nette DI, other listeners are registered
Toolkit::test(function (): void {
	$cases = [
		['first' => 'second', 'second' => 'first'],
		['first' => 'second', 'second' => 'third', 'third' => 'first'],
		['first' => 'second', 'second' => 'third', 'third' => 'second'],
	];

	foreach ($cases as $aliases) {
		$container = ContainerBuilder::of()
			->withCompiler(function (Compiler $compiler) use ($aliases): void {
				$compiler->addExtension('events', new EventDispatcherExtension());
				$compiler->addConfig(Neonkit::load('services: {bar: Tests\Fixtures\BarSubscriber}'));

				foreach ($aliases as $name => $aliased) {
					$compiler->addConfig(Neonkit::load(sprintf('services: {%s: {create: @%s, type: Tests\Fixtures\FooSubscriber}}', $name, $aliased)));
				}
			})->build();

		Assert::type(EventDispatcherInterface::class, $container->getByType(EventDispatcherInterface::class));
		Assert::count(1, $container->getByType(EventDispatcherInterface::class)->getListeners('baz'));
	}
});

// Alias of imported subscriber
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('events', new EventDispatcherExtension());
			$compiler->addConfig(Neonkit::load(<<<'NEON'
				services:
					alias: @foo
					foo:
						type: Tests\Fixtures\FooSubscriber
						imported: true
			NEON
			));
		})->build();

	$subscriber = new FooSubscriber();
	$container->addService('foo', $subscriber);

	$event = new Event();
	$container->getByType(EventDispatcherInterface::class)->dispatch($event, 'foobar');

	Assert::equal([$event], $subscriber->onCall);
});

// Anonymous services with numeric names
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('events', new EventDispatcherExtension());
			$compiler->addConfig(['services' => array_fill(0, 12, FooSubscriber::class)]);
		})->build();

	Assert::count(12, $container->getByType(EventDispatcherInterface::class)->getListeners('foobar'));
});

// Alias of more specific type listens also to events which are not known for the aliased service
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('events', new EventDispatcherExtension());
			$compiler->addConfig(Neonkit::load(<<<'NEON'
				services:
					base:
						type: Tests\Fixtures\BaseSubscriber
						imported: true
					child:
						create: @base
						type: Tests\Fixtures\ChildSubscriber
			NEON
			));
		})->build();

	$subscriber = new ChildSubscriber();
	$container->addService('base', $subscriber);

	$dispatcher = $container->getByType(EventDispatcherInterface::class);
	$base = new Event();
	$dispatcher->dispatch($base, 'base');
	$child = new Event();
	$dispatcher->dispatch($child, 'child');

	Assert::same([$base], $subscriber->onCall);
	Assert::same([$base, $child], $subscriber->onChildCall);
});
