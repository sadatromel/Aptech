<?php

declare(strict_types=1);

namespace App\Services\Inventory;

/** A goods receipt or supplier bill request that breaks a rule; the message is shown to the user. */
final class GrnException extends \RuntimeException
{
}
