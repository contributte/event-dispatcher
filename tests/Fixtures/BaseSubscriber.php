<?php declare(strict_types = 1);

namespace Tests\Fixtures;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Contracts\EventDispatcher\Event;

abstract class BaseSubscriber implements EventSubscriberInterface
{

	/** @var Event[] */
	public array $onCall = [];

	/**
	 * @return mixed[]
	 */
	public static function getSubscribedEvents(): array
	{
		return ['base' => 'onBase'];
	}

	public function onBase(Event $event): void
	{
		$this->onCall[] = $event;
	}

}
