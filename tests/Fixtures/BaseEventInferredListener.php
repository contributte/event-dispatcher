<?php declare(strict_types = 1);

namespace Tests\Fixtures;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Contracts\EventDispatcher\Event;

final class BaseEventInferredListener
{

	#[AsEventListener]
	public function onBase(Event $event): void
	{
		// Used by compile-time validation tests.
	}

}
