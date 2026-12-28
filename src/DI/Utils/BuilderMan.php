<?php declare(strict_types = 1);

namespace Contributte\EventDispatcher\DI\Utils;

use Contributte\EventDispatcher\LazyListener;
use Nette\DI\Container;
use Nette\DI\ContainerBuilder;
use Nette\DI\Definitions\ServiceDefinition;
use Nette\DI\Definitions\Statement;
use ReflectionClass;
use ReflectionMethod;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class BuilderMan
{

	private function __construct(private readonly ContainerBuilder $builder)
	{
	}

	public static function of(ContainerBuilder $builder): self
	{
		return new self($builder);
	}

	public function registerListeners(ServiceDefinition $dispatcher): void
	{
		$container = $this->builder->getDefinitionByType(Container::class);

		foreach ($this->getListeners() as $listener) {
			$dispatcher->addSetup('addListener', [
				'eventName' => $listener->eventName,
				'listener' => new Statement(LazyListener::class, [$listener->serviceName, $listener->methodName, $container]),
				'priority' => $listener->priority,
			]);
		}
	}

	/**
	 * @return list<ListenerDefinition>
	 */
	private function getListeners(): array
	{
		return [
			...$this->getSubscriberListeners(),
			...$this->getAttributedListeners(),
		];
	}

	/**
	 * @return list<ListenerDefinition>
	 */
	private function getSubscriberListeners(): array
	{
		$listeners = [];

		$subscribers = $this->builder->findByType(EventSubscriberInterface::class);

		foreach ($subscribers as $serviceName => $subscriber) {
			$className = $subscriber instanceof ServiceDefinition ? $this->getDefinitionClass($subscriber) : $subscriber->getType();
			if ($className === null || !is_a($className, EventSubscriberInterface::class, true)) {
				continue;
			}

			// Events of interface or abstract class are not known
			if ((new ReflectionMethod($className, 'getSubscribedEvents'))->isAbstract()) {
				continue;
			}

			$listeners = [...$listeners, ...Reflector::getSubscriberListeners($serviceName, $className)];
		}

		return $listeners;
	}

	/**
	 * @return list<ListenerDefinition>
	 */
	private function getAttributedListeners(): array
	{
		$listeners = [];

		foreach ($this->builder->getDefinitions() as $serviceName => $definition) {
			if (!$definition instanceof ServiceDefinition) {
				continue;
			}

			$className = $this->getDefinitionClass($definition);
			if ($className === null) {
				continue;
			}

			// Nette tracks class structure, but not attributes, so watch the source file explicitly
			$file = (new ReflectionClass($className))->getFileName();
			if ($file !== false) {
				$this->builder->addDependency($file);
			}

			$listeners = [...$listeners, ...Reflector::getAttributedListeners($serviceName, $className)];
		}

		return $listeners;
	}

	/**
	 * @return class-string|null
	 */
	private function getDefinitionClass(ServiceDefinition $definition): ?string
	{
		// Prefer the concrete factory class, the declared type may be an interface or a base class
		$entity = $definition->getEntity();
		if (is_string($entity) && class_exists($entity)) {
			return $entity;
		}

		$type = $definition->getType();
		if ($type !== null && class_exists($type)) {
			return $type;
		}

		return null;
	}

}
