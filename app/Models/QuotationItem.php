<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuotationItem extends Model
{
    protected $fillable = [
        'quotation_id',
        'product_id',
        'product_name',
        'description',
        'specification',
        'image_path',
        'quantity',
        'unit_price',
        'line_total',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'line_total' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * The image to print for this line. Quotation items snapshot the product image
     * path, so a photo replaced later would leave a broken image in an old
     * quotation; fall back to the product's current photo when the snapshot is gone.
     */
    public function displayImagePath(): ?string
    {
        foreach ([$this->image_path, $this->product?->image_path] as $path) {
            if ($path && is_file(storage_path('app/public/'.$path))) {
                return $path;
            }
        }

        return null;
    }
}
