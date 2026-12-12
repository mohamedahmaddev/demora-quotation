<?php

namespace App\Models;

use App\Models\Category;
use App\Models\ProductImage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'name_en',
        'wood_type',
        'sku',
        'upc',
        'category',
        'category_id',
        'supplier',
        'brand',
        'lead_time',
        'description',
        'price',
        'currency',
        'cost',
        'tax_rate',
        'stock_quantity',
        'width',
        'height',
        'depth',
        'material',
        'finish',
        'spec_rows',
        'internal_notes',
        'tags',
        'image_path',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'cost' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'stock_quantity' => 'integer',
            'width' => 'decimal:2',
            'height' => 'decimal:2',
            'depth' => 'decimal:2',
            'is_active' => 'boolean',
            'tags' => 'array',
            'spec_rows' => 'array',
        ];
    }

    /**
     * Attribute rows as [['label' => 'الخامة', 'value' => 'خشب MDF'], ...].
     */
    public function getAttributeRowsAttribute(): array
    {
        $rows = $this->attributes['spec_rows'] ?? [];

        if (is_string($rows)) {
            $rows = json_decode($rows, true) ?: [];
        }

        if (! is_array($rows)) {
            return [];
        }

        return array_values(array_filter(array_map(function ($row) {
            if (! is_array($row)) {
                return null;
            }

            $label = trim((string) ($row['label'] ?? ''));
            $value = trim((string) ($row['value'] ?? ''));

            return $label !== '' && $value !== '' ? ['label' => $label, 'value' => $value] : null;
        }, $rows)));
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }
    
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Display name of the product's category. Prefers the category_id
     * relation and falls back to the legacy free-text "category" column.
     */
    public function getCategoryNameAttribute(): ?string
    {
        if ($this->category_id) {
            return $this->category()->value('name');
        }

        $legacy = $this->attributes['category'] ?? null;

        return $legacy !== '' ? $legacy : null;
    }
}
