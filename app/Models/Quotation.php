<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Quotation extends Model
{
    public const STATUSES = ['draft', 'sent', 'accepted', 'rejected'];

    protected $fillable = [
        'quotation_number',
        'company_id',
        'issue_date',
        'validity_days',
        'subtotal',
        'discount',
        'vat_rate',
        'vat_amount',
        'total',
        'currency',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'validity_days' => 'integer',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'vat_rate' => 'decimal:2',
            'vat_amount' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(QuotationItem::class)->orderBy('sort_order');
    }

    public function getValidUntilAttribute()
    {
        return $this->issue_date?->copy()->addDays($this->validity_days);
    }
}
