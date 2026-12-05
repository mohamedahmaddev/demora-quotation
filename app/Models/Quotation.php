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
        'public_token',
        'company_id',
        'project_name',
        'contact_person',
        'contact_phone',
        'delivery_lead_time',
        'payment_terms',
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

    protected static function booted(): void
    {
        // A shared quotation link must be unguessable and unique per quotation.
        static::creating(function (Quotation $quotation) {
            $quotation->public_token ??= \Illuminate\Support\Str::random(48);
        });
    }

    /** Last day the offer is valid: issue date plus validity days. */
    public function validUntil(): \Illuminate\Support\Carbon
    {
        return \Illuminate\Support\Carbon::parse($this->issue_date)->startOfDay()->addDays((int) $this->validity_days);
    }

    /**
     * What an anonymous visitor may see: "open" (sent or accepted and in date),
     * "expired" (in a viewable status but past its date) or "unavailable"
     * (draft or rejected, never shared by link).
     */
    public function publicState(): string
    {
        if (! in_array($this->status, ['sent', 'accepted'], true)) {
            return 'unavailable';
        }

        return now()->startOfDay()->gt($this->validUntil()) ? 'expired' : 'open';
    }

    public function publicUrl(): string
    {
        $url = route('quotations.public.show', $this->public_token);
        $appUrl = rtrim((string) config('app.url'), '/');

        // A share link must never point at a local host when the app knows its public address.
        if ($appUrl !== '' && ! str_contains($appUrl, 'localhost') && str_contains($url, 'localhost')) {
            return $appUrl.'/q/'.$this->public_token;
        }

        return $url;
    }

    public function isExpired(): bool
    {
        return $this->valid_until !== null && $this->valid_until->isPast();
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
