<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreQuotationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Either a saved customer (company_id) or a name typed into the form.
            'company_id' => ['nullable', 'integer', 'exists:companies,id'],
            'company_name' => ['required_without:company_id', 'nullable', 'string', 'max:255'],
            'project_name' => ['nullable', 'string', 'max:160'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'contact_phone' => ['nullable', 'string', 'max:60'],
            'delivery_lead_time' => ['nullable', 'string', 'max:120'],
            'payment_terms' => ['nullable', 'string', 'max:160'],
            'issue_date' => ['required', 'date'],
            'validity_days' => ['required', 'integer', 'min:1', 'max:365'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'vat_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'status' => ['nullable', 'in:draft,sent,accepted,rejected'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['nullable', 'exists:products,id'],
            'items.*.product_name' => ['required', 'string', 'max:255'],
            'items.*.description' => ['nullable', 'string', 'max:2000'],
            'items.*.specification' => ['nullable', 'string', 'max:1000'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'company_name.required_without' => __('Choose a customer or type a new company name.'),
            'items.required' => 'Add at least one item to the quotation.',
            'items.min' => 'Add at least one item to the quotation.',
            'items.*.product_name.required' => 'Every item needs a product name.',
            'items.*.quantity.min' => 'Quantity must be at least 1.',
            'items.*.unit_price.min' => 'Unit price cannot be negative.',
        ];
    }
}
