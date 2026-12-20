<?php declare(strict_types = 1);

namespace Tests\Fixtures;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Contracts\EventDispatcher\Event;

#[AsEventListener(event: 'listener.mixed.one', method: 'onOne', priority: 1)]
#[AsEventListener(event: 'listener.mixed.two', method: 'onTwo', priority: 2)]
final class MixedAttributedListener
{

	/** @var string[] */
	public array $calls = [];

	public function onOne(Event $event): void
	{
		$this->calls[] = 'one';
	}

	public function onTwo(Event $event): void
	{
		$this->calls[] = 'two';
	}

	#[AsEventListener(event: 'listener.mixed.method')]
	public function onMethod(Event $event): void
	{
		$this->calls[] = 'method';
	}

}
