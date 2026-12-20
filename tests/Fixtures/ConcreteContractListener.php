<?php declare(strict_types = 1);

namespace Tests\Fixtures;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Contracts\EventDispatcher\Event;

final class ConcreteContractListener implements ListenerContract
{

	/** @var Event[] */
	public array $onCall = [];

	#[AsEventListener(event: 'listener.contract')]
	public function onContract(Event $event): void
	{
		$this->onCall[] = $event;
	}

}
