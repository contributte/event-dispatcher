<?php declare(strict_types = 1);

use Contributte\EventDispatcher\DI\EventDispatcherExtension;
use Contributte\Tester\Toolkit;
use Contributte\Tester\Utils\ContainerBuilder;
use Contributte\Tester\Utils\Neonkit;
use Nette\DI\Compiler;
use Nette\DI\ServiceCreationException;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Contracts\EventDispatcher\Event;
use Tester\Assert;
use Tests\Fixtures\ClassAttributedListener;
use Tests\Fixtures\ConcreteContractListener;
use Tests\Fixtures\ConventionNamedListener;
use Tests\Fixtures\InferredMethodAttributedListener;
use Tests\Fixtures\InvokableAttributedListener;
use Tests\Fixtures\MethodAttributedListener;
use Tests\Fixtures\MixedAttributedListener;
use Tests\Fixtures\PriorityOrderListener;
use Tests\Fixtures\SubscriberWithAttributeListener;
use Tests\Fixtures\TypedEvent;

require_once __DIR__ . '/../../bootstrap.php';

// Register method-level listeners lazily by default.
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('events', new EventDispatcherExtension());
			$compiler->addConfig(Neonkit::load(<<<'NEON'
				services:
					listener: Tests\Fixtures\MethodAttributedListener
			NEON
			));
		})->build();

	/** @var EventDispatcherInterface $em */
	$em = $container->getByType(EventDispatcherInterface::class);

	Assert::false($container->isCreated('listener'));
	Assert::true($em->hasListeners('listener.method'));

	$listeners = $em->getListeners('listener.method');
	Assert::count(1, $listeners);
	Assert::same(5, $em->getListenerPriority('listener.method', $listeners[0]));

	$event = new Event();
	$em->dispatch($event, 'listener.method');

	Assert::true($container->isCreated('listener'));

	/** @var MethodAttributedListener $listener */
	$listener = $container->getByType(MethodAttributedListener::class);
	Assert::equal([$event], $listener->onMethodCall);
});

// Infer typed events and register repeatable method attributes.
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('events', new EventDispatcherExtension());
			$compiler->addConfig(Neonkit::load(<<<'NEON'
				services:
					listener: Tests\Fixtures\MethodAttributedListener
			NEON
			));
		})->build();

	/** @var EventDispatcherInterface $em */
	$em = $container->getByType(EventDispatcherInterface::class);

	Assert::true($em->hasListeners(TypedEvent::class));
	Assert::count(1, $em->getListeners('listener.repeat.one'));
	Assert::count(1, $em->getListeners('listener.repeat.two'));

	$typedEvent = new TypedEvent();
	$repeatOne = new Event();
	$repeatTwo = new Event();

	$em->dispatch($typedEvent);
	$em->dispatch($repeatOne, 'listener.repeat.one');
	$em->dispatch($repeatTwo, 'listener.repeat.two');

	/** @var MethodAttributedListener $listener */
	$listener = $container->getByType(MethodAttributedListener::class);
	Assert::equal([$typedEvent], $listener->onTypedCall);
	Assert::equal([$repeatOne, $repeatTwo], $listener->onRepeatedCall);
});

// Register class-level listeners with explicit and inferred methods.
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('events', new EventDispatcherExtension());
			$compiler->addConfig(Neonkit::load(<<<'NEON'
				services:
					classListener: Tests\Fixtures\ClassAttributedListener
					inferredListener: Tests\Fixtures\InferredMethodAttributedListener
					invokableListener: Tests\Fixtures\InvokableAttributedListener
			NEON
			));
		})->build();

	/** @var EventDispatcherInterface $em */
	$em = $container->getByType(EventDispatcherInterface::class);

	$classEvent = new Event();
	$inferredEvent = new Event();
	$typedEvent = new TypedEvent();

	$listeners = $em->getListeners('listener.class');
	Assert::count(1, $listeners);
	Assert::same(3, $em->getListenerPriority('listener.class', $listeners[0]));
	Assert::true($em->hasListeners(TypedEvent::class));

	$em->dispatch($classEvent, 'listener.class');
	$em->dispatch($inferredEvent, 'listener.inferred');
	$em->dispatch($typedEvent);

	/** @var ClassAttributedListener $classListener */
	$classListener = $container->getByType(ClassAttributedListener::class);
	Assert::equal([$classEvent], $classListener->onCall);

	/** @var InferredMethodAttributedListener $inferredListener */
	$inferredListener = $container->getByType(InferredMethodAttributedListener::class);
	Assert::equal([$inferredEvent], $inferredListener->onCall);

	/** @var InvokableAttributedListener $invokableListener */
	$invokableListener = $container->getByType(InvokableAttributedListener::class);
	Assert::equal([$typedEvent], $invokableListener->onCall);
});

// Do not autoload attribute listeners when disabled.
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('events', new EventDispatcherExtension());
			$compiler->addConfig(Neonkit::load(<<<'NEON'
				events:
					autoload: false
				services:
					listener: Tests\Fixtures\MethodAttributedListener
			NEON
			));
		})->build();

	/** @var EventDispatcherInterface $em */
	$em = $container->getByType(EventDispatcherInterface::class);

	Assert::false($em->hasListeners());
	Assert::false($container->isCreated('listener'));
});

// Reject method attributes that declare a method name.
Toolkit::test(function (): void {
	Assert::exception(
		static function (): void {
			ContainerBuilder::of()
				->withCompiler(function (Compiler $compiler): void {
					$compiler->addExtension('events', new EventDispatcherExtension());
					$compiler->addConfig(Neonkit::load(<<<'NEON'
						services:
							listener: Tests\Fixtures\InvalidMethodAttributeListener
					NEON
					));
				})->build();
		},
		ServiceCreationException::class,
		'#cannot declare method#',
	);
});

// Reject inferred events without a concrete first argument type.
Toolkit::test(function (): void {
	Assert::exception(
		static function (): void {
			ContainerBuilder::of()
				->withCompiler(function (Compiler $compiler): void {
					$compiler->addExtension('events', new EventDispatcherExtension());
					$compiler->addConfig(Neonkit::load(<<<'NEON'
						services:
							listener: Tests\Fixtures\InvalidInferredEventListener
					NEON
					));
				})->build();
		},
		ServiceCreationException::class,
		'~must define event in #\[AsEventListener\]~',
	);
});

// Reject class attributes without a resolvable handler.
Toolkit::test(function (): void {
	Assert::exception(
		static function (): void {
			ContainerBuilder::of()
				->withCompiler(function (Compiler $compiler): void {
					$compiler->addExtension('events', new EventDispatcherExtension());
					$compiler->addConfig(Neonkit::load(<<<'NEON'
						services:
							listener: Tests\Fixtures\InvalidClassAttributedListener
					NEON
					));
				})->build();
		},
		ServiceCreationException::class,
		'#public __invoke\(\) handler#',
	);
});

// Reject invalid attribute definitions at compile time.
Toolkit::test(function (): void {
	$cases = [
		'NamedDispatcherListener' => '#named dispatchers are not supported#',
		'MissingMethodClassListener' => '#does not have callable method onMissing#',
		'PrivateMethodClassListener' => '#does not have callable method onPrivate#',
		'NoParameterInferredListener' => '~must define event in #\[AsEventListener\]~',
		'BaseEventInferredListener' => '~must define event in #\[AsEventListener\]~',
		'UnionInferredListener' => '~must define event in #\[AsEventListener\]~',
	];

	foreach ($cases as $class => $message) {
		Assert::exception(
			static function () use ($class): void {
				ContainerBuilder::of()
					->withCompiler(function (Compiler $compiler) use ($class): void {
						$compiler->addExtension('events', new EventDispatcherExtension());
						$compiler->addConfig(['services' => ['listener' => 'Tests\Fixtures\\' . $class]]);
					})->build();
			},
			ServiceCreationException::class,
			$message,
		);
	}
});

// Resolve handler by on<Event> naming convention when class attribute has only event.
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('events', new EventDispatcherExtension());
			$compiler->addConfig(['services' => ['listener' => 'Tests\Fixtures\ConventionNamedListener']]);
		})->build();

	/** @var EventDispatcherInterface $em */
	$em = $container->getByType(EventDispatcherInterface::class);

	$event = new Event();
	$em->dispatch($event, 'kernel.request');

	/** @var ConventionNamedListener $listener */
	$listener = $container->getByType(ConventionNamedListener::class);
	Assert::equal([$event], $listener->onCall);
});

// Combine multiple class attributes with method attributes on the same service.
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('events', new EventDispatcherExtension());
			$compiler->addConfig(['services' => ['listener' => 'Tests\Fixtures\MixedAttributedListener']]);
		})->build();

	/** @var EventDispatcherInterface $em */
	$em = $container->getByType(EventDispatcherInterface::class);

	$em->dispatch(new Event(), 'listener.mixed.one');
	$em->dispatch(new Event(), 'listener.mixed.two');
	$em->dispatch(new Event(), 'listener.mixed.method');

	/** @var MixedAttributedListener $listener */
	$listener = $container->getByType(MixedAttributedListener::class);
	Assert::same(['one', 'two', 'method'], $listener->calls);
});

// Call listeners ordered by priority.
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('events', new EventDispatcherExtension());
			$compiler->addConfig(['services' => ['listener' => 'Tests\Fixtures\PriorityOrderListener']]);
		})->build();

	/** @var EventDispatcherInterface $em */
	$em = $container->getByType(EventDispatcherInterface::class);
	$em->dispatch(new Event(), 'listener.order');

	/** @var PriorityOrderListener $listener */
	$listener = $container->getByType(PriorityOrderListener::class);
	Assert::same(['high', 'low'], $listener->calls);
});

// Register subscriber events and attributes of the same service, each exactly once.
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('events', new EventDispatcherExtension());
			$compiler->addConfig(['services' => ['listener' => 'Tests\Fixtures\SubscriberWithAttributeListener']]);
		})->build();

	/** @var EventDispatcherInterface $em */
	$em = $container->getByType(EventDispatcherInterface::class);

	Assert::count(1, $em->getListeners('listener.both.subscriber'));
	Assert::count(1, $em->getListeners('listener.both.attribute'));

	$em->dispatch(new Event(), 'listener.both.subscriber');
	$em->dispatch(new Event(), 'listener.both.attribute');

	/** @var SubscriberWithAttributeListener $listener */
	$listener = $container->getByType(SubscriberWithAttributeListener::class);
	Assert::same(['subscriber', 'attribute'], $listener->calls);
});

// Skip services without a resolvable class.
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('events', new EventDispatcherExtension());
			$compiler->addConfig([
			'services' => [
				'factoryOnly' => ['create' => 'Nette\Utils\ArrayHash::from', 'arguments' => [[]], 'type' => 'Nette\Utils\ArrayHash'],
				'listener' => 'Tests\Fixtures\MethodAttributedListener',
			]]);
		})->build();

	/** @var EventDispatcherInterface $em */
	$em = $container->getByType(EventDispatcherInterface::class);
	Assert::true($em->hasListeners('listener.method'));
});

// Register attributes of a service declared by an interface type and a concrete factory.
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('events', new EventDispatcherExtension());
			$compiler->addConfig([
			'services' => [
			'listener' => [
				'type' => 'Tests\Fixtures\ListenerContract',
				'create' => 'Tests\Fixtures\ConcreteContractListener',
			]]]);
		})->build();

	/** @var EventDispatcherInterface $em */
	$em = $container->getByType(EventDispatcherInterface::class);

	$event = new Event();
	$em->dispatch($event, 'listener.contract');

	/** @var ConcreteContractListener $listener */
	$listener = $container->getService('listener');
	Assert::equal([$event], $listener->onCall);
});

// Do not infer attribute events on subscribers, same as Symfony.
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('events', new EventDispatcherExtension());
			$compiler->addConfig(['services' => ['listener' => 'Tests\Fixtures\SubscriberWithInferredAttributes']]);
		})->build();

	/** @var EventDispatcherInterface $em */
	$em = $container->getByType(EventDispatcherInterface::class);

	Assert::true($em->hasListeners('listener.inferred.subscriber'));
	Assert::false($em->hasListeners(TypedEvent::class));
});

// Watch source files of attributed services, so attribute-only changes rebuild the container.
Toolkit::test(function (): void {
	$compiler = new Compiler();
	$compiler->addExtension('events', new EventDispatcherExtension());
	$compiler->addConfig(['services' => ['listener' => 'Tests\Fixtures\MethodAttributedListener']]);
	$compiler->setClassName('Container_AttributeDependency');
	$compiler->compile();

	$file = (new ReflectionClass(MethodAttributedListener::class))->getFileName();
	Assert::contains($file, array_keys($compiler->exportDependencies()[1]));
});

// Alias is registered only when listeners of the aliased service are not known
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('events', new EventDispatcherExtension());
			$compiler->addConfig(Neonkit::load(<<<'NEON'
				services:
					listener: Tests\Fixtures\MethodAttributedListener
					alias: @listener
					imported:
						type: Tests\Fixtures\ClassAttributedListener
						imported: true
					importedAlias: @imported
			NEON
			));
		})->build();

	/** @var EventDispatcherInterface $em */
	$em = $container->getByType(EventDispatcherInterface::class);

	Assert::count(1, $em->getListeners('listener.method'));
	Assert::count(1, $em->getListeners('listener.class'));
});

// Listener aliased by name, type and chain, before and after its definition
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('events', new EventDispatcherExtension());
			$compiler->addConfig(Neonkit::load(<<<'NEON'
				services:
					before: @listener
					chain: @after
					listener: Tests\Fixtures\MethodAttributedListener
					after: @listener
					typed: @Tests\Fixtures\MethodAttributedListener
			NEON
			));
		})->build();

	/** @var EventDispatcherInterface $em */
	$em = $container->getByType(EventDispatcherInterface::class);

	// The same method listens to more events
	foreach (['listener.method', TypedEvent::class, 'listener.repeat.one', 'listener.repeat.two'] as $eventName) {
		Assert::count(1, $em->getListeners($eventName), $eventName);
	}

	$event = new Event();
	$em->dispatch($event, 'listener.method');
	$em->dispatch($event, 'listener.repeat.one');
	$em->dispatch($event, 'listener.repeat.two');

	$listener = $container->getService('listener');
	Assert::same($listener, $container->getService('chain'));
	Assert::equal([$event], $listener->onMethodCall);
	Assert::equal([$event, $event], $listener->onRepeatedCall);
});

// Two listeners of the same class and separate instance created by alias with setup
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('events', new EventDispatcherExtension());
			$compiler->addConfig(Neonkit::load(<<<'NEON'
				services:
					first: Tests\Fixtures\MethodAttributedListener
					second: Tests\Fixtures\MethodAttributedListener
					separate:
						create: @first
						setup:
							- $onMethodCall([])
			NEON
			));
		})->build();

	$event = new Event();
	$container->getByType(EventDispatcherInterface::class)->dispatch($event, 'listener.method');

	foreach (['first', 'second', 'separate'] as $name) {
		Assert::equal([$event], $container->getService($name)->onMethodCall, $name);
	}
});

// Subscriber with attribute is aliased
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('events', new EventDispatcherExtension());
			$compiler->addConfig(Neonkit::load(<<<'NEON'
				services:
					listener: Tests\Fixtures\SubscriberWithAttributeListener
					alias: @listener
			NEON
			));
		})->build();

	/** @var EventDispatcherInterface $em */
	$em = $container->getByType(EventDispatcherInterface::class);

	Assert::true($em->hasListeners());

	foreach ($em->getListeners() as $eventName => $listeners) {
		Assert::count(1, $listeners, (string) $eventName);
	}
});
