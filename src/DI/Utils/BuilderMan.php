<?php declare(strict_types = 1);

namespace Contributte\EventDispatcher\DI\Utils;

use Contributte\EventDispatcher\LazyListener;
use Nette\DI\Container;
use Nette\DI\ContainerBuilder;
use Nette\DI\Definitions\Reference;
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

			$listeners[$serviceName] = Reflector::getSubscriberListeners($serviceName, $className);
		}

		return $this->withoutAliasDuplicates($listeners);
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

			$listeners[$serviceName] = Reflector::getAttributedListeners($serviceName, $className);
		}

		return $this->withoutAliasDuplicates($listeners);
	}

	/**
	 * Alias returns the same instance as the aliased service, so the same listener must not be registered for both of them
	 *
	 * @param array<int|string, list<ListenerDefinition>> $listenersByService
	 * @return list<ListenerDefinition>
	 */
	private function withoutAliasDuplicates(array $listenersByService): array
	{
		$aliases = [];
		$registered = [];

		foreach ($listenersByService as $serviceName => $listeners) {
			$aliases[$serviceName] = $this->getAliasedService((string) $serviceName);

			if ($aliases[$serviceName] === null) {
				foreach ($listeners as $listener) {
					$registered[$serviceName][$listener->eventName][$listener->methodName] = true;
				}
			}
		}

		$result = [];

		foreach ($listenersByService as $serviceName => $listeners) {
			$aliased = $aliases[$serviceName];

			if ($aliased !== null) {
				$known = $registered[$aliased] ?? [];
				$listeners = array_values(array_filter(
					$listeners,
					static fn (ListenerDefinition $listener): bool => !isset($known[$listener->eventName][$listener->methodName]),
				));

				foreach ($listeners as $listener) {
					$registered[$aliased][$listener->eventName][$listener->methodName] = true;
				}
			}

			$result = [...$result, ...$listeners];
		}

		return $result;
	}

	/**
	 * Returns name of the service whose instance is returned by the given alias, null when the service is not an alias
	 *
	 * @param list<string> $visited Names of already visited services
	 */
	private function getAliasedService(string $serviceName, array $visited = []): ?string
	{
		$visited[] = $serviceName;
		$definition = $this->builder->getDefinition($serviceName);

		// Alias with setup is a separate instance
		if (
			!$definition instanceof ServiceDefinition
			|| !($reference = $definition->getEntity()) instanceof Reference
			|| $definition->getFactory()->arguments !== []
			|| $definition->getSetup() !== []
		) {
			return null;
		}

		$aliased = $reference->isType() ? $this->builder->getByType($reference->getValue()) : $reference->getValue();

		// Circular alias does not refer to any service, Nette DI reports it or the container fails when the service is created
		if ($aliased === null || in_array($aliased, $visited, true)) {
			return null;
		}

		return $this->getAliasedService($aliased, $visited) ?? $aliased;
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
