<?php

declare(strict_types=1);

namespace App\Policies;

class PriceListItemPolicy extends AbstractRelatedRecordPolicy
{
    protected function permissionPrefix(): string
    {
        return 'price_lists';
    }
}
