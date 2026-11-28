<?php

declare(strict_types=1);

namespace App\Policies;

class WorkOrderChecklistItemPolicy extends AbstractRelatedRecordPolicy
{
    protected function permissionPrefix(): string
    {
        return 'work_orders';
    }
}
