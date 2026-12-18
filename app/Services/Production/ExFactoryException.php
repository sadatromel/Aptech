<?php

declare(strict_types=1);

namespace App\Services\Production;

/** An ex-factory or order-closing request that breaks a rule; the message is shown to the user. */
final class ExFactoryException extends \RuntimeException
{
}
