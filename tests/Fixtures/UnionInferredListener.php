<?php declare(strict_types = 1);

namespace Tests\Fixtures;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

final class UnionInferredListener
{

	#[AsEventListener]
	public function onUnion(TypedEvent|OtherTypedEvent $event): void
	{
		// Used by compile-time validation tests.
	}

}
