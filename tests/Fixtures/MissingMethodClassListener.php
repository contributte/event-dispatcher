<?php declare(strict_types = 1);

namespace Tests\Fixtures;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: 'listener.missing', method: 'onMissing')]
final class MissingMethodClassListener
{

}
