<?php

declare(strict_types=1);

namespace App\Services\Commercial;

/** A sales order or quotation request that breaks a rule; the message is shown to the user. */
final class SalesOrderException extends \RuntimeException
{
}
