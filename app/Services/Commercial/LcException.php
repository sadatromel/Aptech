<?php

declare(strict_types=1);

namespace App\Services\Commercial;

/** An L/C action refused for a reason the user can act on; its message is shown as is. */
final class LcException extends \RuntimeException
{
}
