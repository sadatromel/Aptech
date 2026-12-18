<?php

declare(strict_types=1);

namespace App\Services\Production;

/** A line plan change that breaks a rule; the message is shown to the user. */
final class LinePlanException extends \RuntimeException
{
}
