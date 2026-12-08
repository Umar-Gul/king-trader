<?php

namespace App\Exceptions;

/** Thrown when a stock operation would break an inventory rule (negative stock, batch conflict...). */
class StockException extends BusinessException
{
}
