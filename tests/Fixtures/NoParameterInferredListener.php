<?php declare(strict_types = 1);

namespace Tests\Fixtures;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

final class NoParameterInferredListener
{

	#[AsEventListener]
	public function onNothing(): void
	{
		// Used by compile-time validation tests.
	}

}
