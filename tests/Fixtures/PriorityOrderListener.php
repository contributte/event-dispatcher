<?php declare(strict_types = 1);

namespace Tests\Fixtures;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Contracts\EventDispatcher\Event;

final class PriorityOrderListener
{

	/** @var string[] */
	public array $calls = [];

	#[AsEventListener(event: 'listener.order', priority: -10)]
	public function onLow(Event $event): void
	{
		$this->calls[] = 'low';
	}

	#[AsEventListener(event: 'listener.order', priority: 10)]
	public function onHigh(Event $event): void
	{
		$this->calls[] = 'high';
	}

}
