@php
    $editing = isset($quotation);
    $initialItems = old('items', $editing
        ? $quotation->items->map(fn ($i) => [
            'product_id' => $i->product_id,
            'product_name' => $i->product_name,
            'specification' => $i->specification,
            'quantity' => $i->quantity,
            'unit_price' => (float) $i->unit_price,
            'image' => $i->image_path ? asset('storage/'.$i->image_path) : null,
        ])->values()
        : [['product_id' => '', 'product_name' => '', 'specification' => '', 'quantity' => 1, 'unit_price' => '', 'image' => null]]);
@endphp
<div class="px-6 md:px-10 py-8 max-w-6xl">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="font-headline-md text-headline-md text-primary">{{ $editing ? 'Edit '.$quotation->quotation_number : 'New Quotation' }}</h1>
            <p class="text-sm text-slate-500 mt-1">Pick a customer, add products, set the discount. VAT 14% is applied automatically.</p>
        </div>
        <a href="{{ $editing ? route('admin.quotations.show', $quotation) : route('admin.quotations.index') }}" class="text-sm text-slate-500 hover:text-primary">{{ __("Cancel") }}</a>
    </div>

    @if($companies->isEmpty())
        <div class="bg-amber-50 border border-amber-200 text-amber-800 rounded-xl px-5 py-4 text-sm">
            {{ __("You need at least one company before creating a quotation.") }}
            <a href="{{ route('admin.companies.create') }}" class="font-semibold underline">{{ __("Add a company") }}</a>.
        </div>
    @else
    <form method="POST" action="{{ $editing ? route('admin.quotations.update', $quotation) : route('admin.quotations.store') }}" id="quotation-form">
        @csrf
        @if($editing) @method('PUT') @endif

        {{-- Header fields --}}
        <div class="bg-surface-container-lowest rounded-xl shadow-sm border border-slate-100 p-6 grid grid-cols-1 md:grid-cols-4 gap-5 mb-6">
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-slate-500 mb-1.5">{{ __("Customer (Company)") }} <span class="text-red-500">*</span></label>
                <select name="company_id" required class="w-full bg-white border border-slate-200 rounded-lg px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-blue-100 focus:border-primary-container outline-none">
                    <option value="">{{ __("Select a company...") }}</option>
                    @foreach($companies as $company)
                        <option value="{{ $company->id }}" @selected((string) old('company_id', $editing ? $quotation->company_id : '') === (string) $company->id)>{{ $company->name }}</option>
                    @endforeach
                </select>
                @error('company_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1.5">{{ __("Issue Date") }} <span class="text-red-500">*</span></label>
                <input type="date" name="issue_date" required value="{{ old('issue_date', $editing ? $quotation->issue_date->format('Y-m-d') : now()->format('Y-m-d')) }}"
                    class="w-full bg-white border border-slate-200 rounded-lg px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-blue-100 outline-none">
                @error('issue_date') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1.5">{{ __("Validity (days)") }} <span class="text-red-500">*</span></label>
                <input type="number" name="validity_days" required min="1" max="365" value="{{ old('validity_days', $editing ? $quotation->validity_days : 30) }}"
                    class="w-full bg-white border border-slate-200 rounded-lg px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-blue-100 outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1.5">{{ __("Status") }}</label>
                <select name="status" class="w-full bg-white border border-slate-200 rounded-lg px-3.5 py-2.5 text-sm">
                    @foreach(\App\Models\Quotation::STATUSES as $status)
                        <option value="{{ $status }}" @selected(old('status', $editing ? $quotation->status : 'draft') === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1.5">{{ __("Discount") }} (EGP)</label>
                <input type="number" name="discount" id="discount" min="0" step="0.01" value="{{ old('discount', $editing ? (float) $quotation->discount : 0) }}"
                    class="w-full bg-white border border-slate-200 rounded-lg px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-blue-100 outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1.5">{{ __("VAT Rate (%)") }}</label>
                <input type="number" name="vat_rate" id="vat_rate" min="0" max="100" step="0.01" value="{{ old('vat_rate', $editing ? (float) $quotation->vat_rate : 14) }}"
                    class="w-full bg-white border border-slate-200 rounded-lg px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-blue-100 outline-none">
            </div>
            <div class="md:col-span-4">
                <label class="block text-xs font-semibold text-slate-500 mb-1.5">{{ __("Internal Notes") }}</label>
                <input type="text" name="notes" value="{{ old('notes', $editing ? $quotation->notes : '') }}" placeholder="{{ __("Not printed on the quotation") }}"
                    class="w-full bg-white border border-slate-200 rounded-lg px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-blue-100 outline-none">
            </div>
        </div>

        {{-- Items --}}
        <div class="bg-surface-container-lowest rounded-xl shadow-sm border border-slate-100 p-6 mb-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-semibold text-slate-800">{{ __("Items") }}</h2>
                <button type="button" id="add-item" class="text-sm font-semibold text-primary flex items-center gap-1 hover:underline">
                    <span class="material-symbols-outlined text-base">add_circle</span> Add Item
                </button>
            </div>
            @error('items') <p class="text-xs text-red-600 mb-2">{{ $message }}</p> @enderror
            <div class="overflow-x-auto">
                <table class="w-full text-sm min-w-0 md:min-w-[760px]">
                    <thead>
                        <tr class="text-left text-xs text-slate-500 uppercase tracking-wide border-b border-slate-100">
                            <th class="pb-2 pr-2 font-semibold w-8">#</th>
                            <th class="pb-2 pr-2 font-semibold w-16">{{ __("Image") }}</th>
                            <th class="pb-2 pr-2 font-semibold w-56">{{ __("Product") }}</th>
                            <th class="pb-2 pr-2 font-semibold">Name &amp; Specification</th>
                            <th class="pb-2 pr-2 font-semibold w-20">{{ __("Qty") }}</th>
                            <th class="pb-2 pr-2 font-semibold w-28">{{ __("Unit Price") }}</th>
                            <th class="pb-2 pr-2 font-semibold w-28 text-right">{{ __("Line Total") }}</th>
                            <th class="pb-2 w-10"></th>
                        </tr>
                    </thead>
                    <tbody id="items-body"></tbody>
                </table>
            </div>
        </div>

        {{-- Totals --}}
        <div class="bg-surface-container-lowest rounded-xl shadow-sm border border-slate-100 p-6 mb-6">
            <div class="flex flex-col items-end gap-1.5 text-sm">
                <div class="flex justify-between w-full sm:w-72"><span class="text-slate-500">{{ __("Subtotal") }}</span><span id="t-subtotal" class="font-semibold">0.00</span></div>
                <div class="flex justify-between w-full sm:w-72"><span class="text-slate-500">{{ __("Discount") }}</span><span id="t-discount" class="font-semibold">0.00</span></div>
                <div class="flex justify-between w-full sm:w-72"><span class="text-slate-500">{{ __("VAT") }} (<span id="t-vat-rate">14</span>%)</span><span id="t-vat" class="font-semibold">0.00</span></div>
                <div class="flex justify-between w-full sm:w-72 border-t border-slate-200 pt-2 mt-1"><span class="font-bold text-slate-800">{{ __("Grand Total") }} (EGP)</span><span id="t-total" class="font-bold text-primary text-base">0.00</span></div>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <button type="submit" class="bg-[#6d4c2f] text-white text-sm font-semibold px-6 py-2.5 rounded-lg hover:bg-[#5a3d24] transition-colors shadow-sm">
                {{ $editing ? __("Save Changes") : __("Create Quotation") }}
            </button>
            <a href="{{ $editing ? route('admin.quotations.show', $quotation) : route('admin.quotations.index') }}" class="text-sm text-slate-500 hover:text-primary">{{ __("Cancel") }}</a>
        </div>
    </form>
    @endif
</div>

@section('scripts')
<script>
const PRODUCTS = @json($productsPayload);
const INITIAL_ITEMS = @json($initialItems);
const itemsBody = document.getElementById('items-body');
const fmt = n => n.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});

function productOptions(selectedId) {
    let html = '<option value="">{{ __("Custom item...") }}</option>';
    PRODUCTS.forEach(p => {
        html += `<option value="${p.id}" ${String(p.id) === String(selectedId) ? 'selected' : ''}>${p.name}</option>`;
    });
    return html;
}

function addRow(item = {}) {
    const idx = itemsBody.children.length;
    const tr = document.createElement('tr');
    tr.className = 'border-b border-slate-50 align-top';
    tr.innerHTML = `
        <td class="py-3 pr-2 row-num text-slate-400 font-semibold">${idx + 1}</td>
        <td class="py-3 pr-2">
            <div class="w-12 h-12 rounded-lg bg-slate-50 border border-slate-100 flex items-center justify-center overflow-hidden">
                <img class="item-image max-w-full max-h-full ${item.image ? '' : 'hidden'}" src="${item.image ?? ''}">
                <span class="material-symbols-outlined text-slate-300 text-xl ${item.image ? 'hidden' : ''}">image</span>
            </div>
        </td>
        <td class="py-3 pr-2">
            <select class="product-select w-full bg-white border border-slate-200 rounded-lg px-2.5 py-2 text-sm">${productOptions(item.product_id ?? '')}</select>
            <input type="hidden" class="product-id" name="items[${idx}][product_id]" value="${item.product_id ?? ''}">
        </td>
        <td class="py-3 pr-2">
            <input type="text" name="items[${idx}][product_name]" required maxlength="255" placeholder="{{ __("Product name") }}"
                value="${(item.product_name ?? '').replace(/"/g, '&quot;')}"
                class="item-name w-full bg-white border border-slate-200 rounded-lg px-2.5 py-2 text-sm mb-1.5">
            <textarea name="items[${idx}][specification]" rows="2" maxlength="1000" placeholder="{{ __("Specification (printed under the name)") }}"
                class="item-spec w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs text-slate-600">${item.specification ?? ''}</textarea>
        </td>
        <td class="py-3 pr-2">
            <input type="number" name="items[${idx}][quantity]" required min="1" step="1" value="${item.quantity ?? 1}"
                class="item-qty w-full bg-white border border-slate-200 rounded-lg px-2.5 py-2 text-sm text-center">
        </td>
        <td class="py-3 pr-2">
            <input type="number" name="items[${idx}][unit_price]" required min="0" step="0.01" value="${item.unit_price ?? ''}"
                class="item-price w-full bg-white border border-slate-200 rounded-lg px-2.5 py-2 text-sm text-right">
        </td>
        <td class="py-3 pr-2 text-right font-semibold line-total">0.00</td>
        <td class="py-3 text-center">
            <button type="button" class="remove-row p-1 text-slate-300 hover:text-red-500"><span class="material-symbols-outlined text-lg">close</span></button>
        </td>`;
    itemsBody.appendChild(tr);
    wireRow(tr);
    recalc();
}

function wireRow(tr) {
    tr.querySelector('.product-select').addEventListener('change', function () {
        const p = PRODUCTS.find(x => String(x.id) === this.value);
        tr.querySelector('.product-id').value = p ? p.id : '';
        if (p) {
            tr.querySelector('.item-name').value = p.name;
            tr.querySelector('.item-spec').value = p.spec || '';
            const priceInput = tr.querySelector('.item-price');
            if (!priceInput.value) priceInput.value = p.price;
            const img = tr.querySelector('.item-image');
            const placeholder = tr.querySelector('.material-symbols-outlined', tr.children[1]);
            if (p.image) { img.src = p.image; img.classList.remove('hidden'); tr.children[1].querySelector('span').classList.add('hidden'); }
        }
        recalc();
    });
    tr.querySelectorAll('.item-qty, .item-price').forEach(el => el.addEventListener('input', recalc));
    tr.querySelector('.remove-row').addEventListener('click', function () {
        tr.remove();
        renumber();
        recalc();
    });
}

function renumber() {
    [...itemsBody.children].forEach((tr, idx) => {
        tr.querySelector('.row-num').textContent = idx + 1;
        tr.querySelectorAll('[name]').forEach(el => {
            el.name = el.name.replace(/items\[\d+\]/, `items[${idx}]`);
        });
    });
}

function recalc() {
    let subtotal = 0;
    [...itemsBody.children].forEach(tr => {
        const qty = parseFloat(tr.querySelector('.item-qty').value) || 0;
        const price = parseFloat(tr.querySelector('.item-price').value) || 0;
        const line = qty * price;
        tr.querySelector('.line-total').textContent = fmt(line);
        subtotal += line;
    });
    const discount = Math.min(parseFloat(document.getElementById('discount').value) || 0, subtotal);
    const vatRate = parseFloat(document.getElementById('vat_rate').value) || 0;
    const taxable = Math.max(subtotal - discount, 0);
    const vat = taxable * vatRate / 100;
    document.getElementById('t-subtotal').textContent = fmt(subtotal);
    document.getElementById('t-discount').textContent = fmt(discount);
    document.getElementById('t-vat-rate').textContent = vatRate;
    document.getElementById('t-vat').textContent = fmt(vat);
    document.getElementById('t-total').textContent = fmt(taxable + vat);
}

document.getElementById('add-item')?.addEventListener('click', () => addRow());
document.getElementById('discount')?.addEventListener('input', recalc);
document.getElementById('vat_rate')?.addEventListener('input', recalc);
if (itemsBody) {
    INITIAL_ITEMS.forEach(item => addRow(item));
}
</script>
@endsection
