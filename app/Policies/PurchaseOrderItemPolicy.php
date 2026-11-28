<?php

declare(strict_types=1);

namespace App\Policies;

class PurchaseOrderItemPolicy extends AbstractRelatedRecordPolicy
{
    protected function permissionPrefix(): string
    {
        return 'purchase_orders';
    }
}
