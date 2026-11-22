<?php

declare(strict_types=1);

namespace App\Modules\Facturacion\Models;

use App\Enums\InvoiceDocumentTypeEnum;
use App\Enums\InvoiceStatusEnum;
use App\Enums\PaymentMethodEnum;
use App\Models\Contact;
use App\Models\Tenant;
use App\Models\TenantModel;
use App\Modules\Talleres\Models\WorkOrder;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Invoice extends TenantModel
{
    use HasFactory;

    protected static function newFactory(): InvoiceFactory
    {
        return InvoiceFactory::new();
    }

    protected $fillable = [
        'work_order_id',
        'contact_id',
        'credit_account_id',
        'document_type',
        'prefix',
        'sequence',
        'pos_sequence',
        'document_number',
        'status',
        'payment_method',
        'issued_at',
        'due_at',
        'subtotal',
        'discount_total',
        'tax_total',
        'grand_total',
        'notes',
        'cufe',
        'qr_code_url',
    ];

    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'document_type' => InvoiceDocumentTypeEnum::class,
            'status' => InvoiceStatusEnum::class,
            'payment_method' => PaymentMethodEnum::class,
            'issued_at' => 'datetime',
            'due_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'grand_total' => 'decimal:2',
        ]);
    }

    public function issuedTimezone(): string
    {
        $issuedTimezone = $this->getAttribute('issued_timezone');

        if (Tenant::isValidTimezone($issuedTimezone)) {
            return $issuedTimezone;
        }

        return $this->tenant?->timezone() ?? 'UTC';
    }

    public function issuedAtInTimezone(): ?Carbon
    {
        return $this->issued_at?->copy()->setTimezone($this->issuedTimezone());
    }

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function creditAccount(): BelongsTo
    {
        return $this->belongsTo(CreditAccount::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(InvoicePayment::class);
    }

    public function amountPaid(): float
    {
        return (float) $this->payments()->sum('amount');
    }

    public function balanceDue(): float
    {
        return round((float) $this->grand_total - $this->amountPaid(), 2);
    }

    public function isPaid(): bool
    {
        return $this->balanceDue() <= 0;
    }
}
