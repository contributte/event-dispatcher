<?php declare(strict_types = 1);

namespace Tests\Fixtures;

use Symfony\Contracts\EventDispatcher\Event;

final class ChildSubscriber extends BaseSubscriber
{

	/** @var Event[] */
	public array $onChildCall = [];

	/**
	 * @return mixed[]
	 */
	public static function getSubscribedEvents(): array
	{
		return [
			'base' => [['onBase'], ['onChild']],
			'child' => 'onChild',
		];
	}

	public function onChild(Event $event): void
	{
		$this->onChildCall[] = $event;
	}

}
