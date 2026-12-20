<?php declare(strict_types = 1);

namespace Tests\Fixtures;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Contracts\EventDispatcher\Event;

#[AsEventListener(event: 'listener.private', method: 'onPrivate')]
final class PrivateMethodClassListener
{

	private function onPrivate(Event $event): void
	{
		// Used by compile-time validation tests.
	}

}
