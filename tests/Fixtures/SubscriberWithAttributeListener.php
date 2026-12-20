<?php declare(strict_types = 1);

namespace Tests\Fixtures;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Contracts\EventDispatcher\Event;

final class SubscriberWithAttributeListener implements EventSubscriberInterface
{

	/** @var string[] */
	public array $calls = [];

	/**
	 * @return array<string, string>
	 */
	public static function getSubscribedEvents(): array
	{
		return ['listener.both.subscriber' => 'onSubscribed'];
	}

	public function onSubscribed(Event $event): void
	{
		$this->calls[] = 'subscriber';
	}

	#[AsEventListener(event: 'listener.both.attribute')]
	public function onAttribute(Event $event): void
	{
		$this->calls[] = 'attribute';
	}

}
