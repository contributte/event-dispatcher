<?php declare(strict_types = 1);

namespace Tests\Fixtures;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

#[AsEventListener]
final class SubscriberWithInferredAttributes implements EventSubscriberInterface
{

	/** @var TypedEvent[] */
	public array $onCall = [];

	/**
	 * @return array<string, string>
	 */
	public static function getSubscribedEvents(): array
	{
		return ['listener.inferred.subscriber' => 'onSubscribed'];
	}

	public function onSubscribed(): void
	{
		// Subscribed through getSubscribedEvents()
	}

	#[AsEventListener]
	public function onTyped(TypedEvent $event): void
	{
		$this->onCall[] = $event;
	}

}
