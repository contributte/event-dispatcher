<?php declare(strict_types = 1);

namespace Tests\Fixtures;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class SubscriberFactory
{

	public static function create(): EventSubscriberInterface
	{
		return new FooSubscriber();
	}

}
