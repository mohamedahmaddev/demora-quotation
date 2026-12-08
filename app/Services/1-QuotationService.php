<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Product;
use App\Models\Quotation;
use Illuminate\Support\Facades\DB;

class QuotationService
{
    /**
     * Generate the next quotation number in the Q-YYYY-#### style,
     * sequential within the issue year.
     */
    public function nextNumber(int $year): string
    {
        $prefix = "Q-{$year}-";

        $last = Quotation::where('quotation_number', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('quotation_number')
            ->value('quotation_number');

        $sequence = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    public function create(array $data): Quotation
    {
        return DB::transaction(function () use ($data) {
            $items = $data['items'];
            unset($data['items']);

            $data['company_id'] = $this->resolveCompany($data);
            unset($data['company_name']);

            $issueYear = (int) date('Y', strtotime($data['issue_date']));
            $data['quotation_number'] = $this->nextNumber($issueYear);
            $data['status'] = $data['status'] ?? 'draft';
            $data['discount'] = $data['discount'] ?? 0;
            $data['vat_rate'] = $data['vat_rate'] ?? 14;

            $quotation = new Quotation($data);
            $this->applyTotals($quotation, $items);
            $quotation->save();

            $this->syncItems($quotation, $items);

            return $quotation->load('items', 'company');
        });
    }

    public function update(Quotation $quotation, array $data): Quotation
    {
        return DB::transaction(function () use ($quotation, $data) {
            $items = $data['items'];
            unset($data['items']);

            $data['company_id'] = $this->resolveCompany($data);
            unset($data['company_name']);

            $quotation->fill($data);
            $this->applyTotals($quotation, $items);
            $quotation->save();

            $quotation->items()->delete();
            $this->syncItems($quotation, $items);

            return $quotation->load('items', 'company');
        });
    }

    /**
     * The quotation form accepts a saved customer or a name the user typed.
     * A name that is not a customer yet becomes one, so every quotation keeps
     * a real company behind it (print, exports, statistics, the customers list).
     */
    protected function resolveCompany(array $data): int
    {
        $id = $data['company_id'] ?? null;

        if ($id && ($company = Company::find($id))) {
            return $company->id;
        }

        $name = trim((string) ($data['company_name'] ?? ''));

        $existing = Company::query()
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)])
            ->first();

        if ($existing) {
            return $existing->id;
        }

        // Only the name is known at this point; the rest of the customer file
        // can be completed later from the companies page.
        $company = Company::create([
            'name' => $name,
            'address' => '',
            'city' => '',
            'state' => '',
            'postal_code' => '',
            'contact_name' => (string) ($data['contact_person'] ?? ''),
            'contact_email' => '',
            'contact_phone' => (string) ($data['contact_phone'] ?? ''),
        ]);

        return $company->id;
    }

    /**
     * Compute subtotal / VAT / total from the submitted items and
     * discount, and fill them on the quotation (unsaved).
     */
    protected function applyTotals(Quotation $quotation, array $items): void
    {
        $subtotal = 0.0;

        foreach ($items as $item) {
            $subtotal += ((int) $item['quantity']) * ((float) $item['unit_price']);
        }

        $discount = min((float) $quotation->discount, $subtotal);
        $taxable = max($subtotal - $discount, 0.0);
        $vatAmount = round($taxable * ((float) $quotation->vat_rate) / 100, 2);

        $quotation->subtotal = round($subtotal, 2);
        $quotation->discount = round($discount, 2);
        $quotation->vat_amount = $vatAmount;
        $quotation->total = round($taxable + $vatAmount, 2);
    }

    /**
     * Persist the submitted items, snapshotting name, specification and
     * image from the linked product so the quotation is immutable even
     * if the product later changes or is deleted.
     */
    protected function syncItems(Quotation $quotation, array $items): void
    {
        $products = Product::with('images')
            ->whereIn('id', array_filter(array_column($items, 'product_id')))
            ->get()
            ->keyBy('id');

        foreach (array_values($items) as $index => $item) {
            $product = !empty($item['product_id']) ? $products->get((int) $item['product_id']) : null;

            $imagePath = $product?->image_path
                ?? $product?->images->first()?->path;

            $quotation->items()->create([
                'product_id' => $product?->id,
                'product_name' => $item['product_name'],
                'specification' => $item['specification'] ?? null,
                'image_path' => $imagePath,
                'quantity' => (int) $item['quantity'],
                'unit_price' => round((float) $item['unit_price'], 2),
                'line_total' => round(((int) $item['quantity']) * ((float) $item['unit_price']), 2),
                'sort_order' => $index,
            ]);
        }
    }
}
