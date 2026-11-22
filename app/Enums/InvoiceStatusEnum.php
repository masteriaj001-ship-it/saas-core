<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum InvoiceStatusEnum: string implements HasColor, HasLabel
{
    case Draft = 'draft';
    case Issued = 'issued';
    case Paid = 'paid';
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';

    public function isIssued(): bool
    {
        return in_array($this, [self::Issued, self::Paid, self::Confirmed], true);
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Draft => __('Borrador'),
            self::Issued => __('Emitida'),
            self::Paid => __('Pagada'),
            self::Confirmed => __('Confirmada'),
            self::Cancelled => __('Anulada'),
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Issued => 'info',
            self::Paid => 'success',
            self::Confirmed => 'success',
            self::Cancelled => 'danger',
        };
    }
}
