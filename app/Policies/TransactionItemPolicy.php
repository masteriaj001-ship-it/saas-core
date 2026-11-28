<?php

declare(strict_types=1);

namespace App\Policies;

class TransactionItemPolicy extends AbstractRelatedRecordPolicy
{
    protected function permissionPrefix(): string
    {
        return 'transactions';
    }
}
