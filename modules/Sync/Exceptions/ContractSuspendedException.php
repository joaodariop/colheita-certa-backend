<?php

namespace Modules\Sync\Exceptions;

use RuntimeException;

class ContractSuspendedException extends RuntimeException
{
    public function __construct(string $message = 'Contrato suspenso ou expirado. Entre em contato com a Resoluto Digital.')
    {
        parent::__construct($message);
    }
}
