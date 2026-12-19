<?php

namespace App\Exceptions;

use RuntimeException;

class SlotUnavailableException extends RuntimeException
{
    public function __construct(string $message = 'That time slot was just taken. Please pick another one.')
    {
        parent::__construct($message);
    }
}
