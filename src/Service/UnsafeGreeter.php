<?php

declare(strict_types=1);

namespace App\Service;

/**
 * The same as Greeter, but not listed as a stateful service: with coroutines, every request shares this one
 * instance. See the /stateful page.
 */
final class UnsafeGreeter extends Greeter
{
}
