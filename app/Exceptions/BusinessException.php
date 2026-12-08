<?php

namespace App\Exceptions;

use RuntimeException;

/** A business rule was broken (credit limit, overpayment, void not allowed...). The message is safe to show the user. */
class BusinessException extends RuntimeException
{
}
