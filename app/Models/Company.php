<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'dba',
        'industry',
        'website',
        'employees',
        'logo',
        'address',
        'address_line_2',
        'city',
        'state',
        'postal_code',
        'country',
        'same_delivery_address',
        'contact_name',
        'contact_title',
        'contact_email',
        'contact_phone',
        'tax_id',
        'payment_terms',
        'credit_limit',
        'pricing_tier',
        'is_active',
        'account_tier',
        'account_manager',
        'fitout_notes',
    ];

    /**
     * A customer typed by name: reuse the matching record, otherwise create a
     * name-only one that can be completed later from the customers page.
     */
    public static function findOrCreateByName(string $name, array $attributes = []): self
    {
        $name = trim($name);

        $existing = static::query()
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)])
            ->first();

        if ($existing) {
            return $existing;
        }

        return static::create(array_merge([
            'name' => $name,
            'address' => '',
            'city' => '',
            'state' => '',
            'postal_code' => '',
            'contact_name' => '',
            'contact_email' => '',
        ], $attributes));
    }

    /**
     * Get the additional contact persons for the company.
     */
    public function quotations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Quotation::class);
    }

    public function contactPersons(): HasMany
    {
        return $this->hasMany(ContactPerson::class);
    }
}
