@php
    $editing = isset($quotation);
    $currencyRaw = \App\Models\Setting::value('currency', 'ج.م');
    $currency = app()->getLocale() === 'ar' ? $currencyRaw : 'EGP';
    $vatDefault = (float) \App\Models\Setting::value('vat_rate', 14);
    $validityDefault = (int) \App\Models\Setting::value('validity_days', 30);
    $initialItems = old('items', $editing
        ? $quotation->items->map(fn ($i) => [
            'product_id' => $i->product_id,
            'product_name' => $i->product_name,
            'specification' => $i->specification,
            'quantity' => $i->quantity,
            'unit_price' => (float) $i->unit_price,
            'image' => $i->image_path ? asset('storage/'.$i->image_path) : null,
        ])->values()
        : []);
    $inputClass = 'w-full bg-white/90 border border-slate-200 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-amber-100 focus:border-[#b8893b] outline-none';
    $labelClass = 'block text-[11px] font-semibold text-slate-500 mb-1';
@endphp
<style>
    @media (max-width: 767px) {
        main form .quote-band { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; }
        main form .quote-band > .col-span-2 { grid-column: 1 / -1 !important; }
    }
</style>
<div class="px-4 md:px-10 py-5 max-w-6xl pb-52 md:pb-8">
    <div class="mb-4">
        <h1 class="font-headline-md text-headline-md text-primary">{{ $editing ? __('Edit Quotation').' '.$quotation->quotation_number : __('New Quotation') }}</h1>
        <p class="text-sm text-slate-500 mt-1" style="text-wrap:balance;max-width:38rem">{{ __('Pick a customer, add products, set the discount. :vat is applied automatically.', ['vat' => rtrim(rtrim(number_format($vatDefault, 2), '0'), '.').'%']) }}</p>
    </div>

    <form method="POST" action="{{ $editing ? route('admin.quotations.update', $quotation) : route('admin.quotations.store') }}" id="quotation-form">
        @csrf
        @if($editing) @method('PUT') @endif

        {{-- Customer band: compact, above the table --}}
        <div class="rounded-2xl p-4 mb-4" style="background:rgba(255,255,255,.78);border:1px solid rgba(255,255,255,.9);box-shadow:0 10px 30px rgba(74,50,32,.08);backdrop-filter:blur(12px)">
            <div class="quote-band grid grid-cols-2 md:grid-cols-4 gap-3">
                <div class="col-span-2">
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <label class="block text-[11px] font-semibold text-slate-500">{{ __("Customer (Company)") }} <span class="text-red-500">*</span></label>
                        <x-quick-add-company :button-class="'inline-flex items-center gap-1 text-[11px] font-semibold text-[#6d4c2f] hover:underline'" />
                    </div>
                    <div class="relative" id="company-combo">
                        <input type="text" id="company-input" name="company_name" autocomplete="off" maxlength="255"
                            placeholder="{{ __('Type a name or pick a saved customer...') }}"
                            value="{{ old('company_name', $editing ? ($quotation->company?->name ?? '') : '') }}"
                            class="{{ $inputClass }}" style="padding-inline-start:2.25rem">
                        <input type="hidden" name="company_id" id="company-id"
                            value="{{ old('company_id', $editing ? $quotation->company_id : '') }}">
                        <span class="material-symbols-outlined absolute start-2.5 top-1/2 -translate-y-1/2 text-slate-400 text-lg pointer-events-none">search</span>
                        <div id="company-results" class="hidden absolute z-50 mt-1 w-full max-h-64 overflow-auto rounded-xl bg-white shadow-xl border border-slate-100"></div>
                    </div>
                    <p id="company-hint" class="text-[11px] text-slate-400 mt-1">{{ __('Pick a saved customer, or type a new company name and it will be added as a customer.') }}</p>
                    @error('company_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    @error('company_name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="{{ $labelClass }}">{{ __("Project / Site") }}</label>
                    <input type="text" name="project_name" maxlength="160" value="{{ old('project_name', $editing ? $quotation->project_name : '') }}" class="{{ $inputClass }}">
                </div>
                <div>
                    <label class="{{ $labelClass }}">{{ __("Authorized Person") }}</label>
                    <input type="text" name="contact_person" maxlength="120" value="{{ old('contact_person', $editing ? $quotation->contact_person : '') }}" class="{{ $inputClass }}">
                </div>
                <div>
                    <label class="{{ $labelClass }}">{{ __("Contact Phone") }}</label>
                    <input type="tel" name="contact_phone" dir="ltr" maxlength="60" value="{{ old('contact_phone', $editing ? $quotation->contact_phone : '') }}" class="{{ $inputClass }}">
                </div>
                <div>
                    <label class="{{ $labelClass }}">{{ __("Issue Date") }} <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <input type="text" id="issue_date_text" dir="ltr" inputmode="numeric" placeholder="dd/mm/yyyy" autocomplete="off"
                            value="{{ old('issue_date', $editing ? $quotation->issue_date->format('Y-m-d') : now()->format('Y-m-d')) ? \Carbon\Carbon::parse(old('issue_date', $editing ? $quotation->issue_date->format('Y-m-d') : now()->format('Y-m-d')))->format('d/m/Y') : '' }}"
                            class="{{ $inputClass }} pe-9">
                        <button type="button" id="issue_date_pick" aria-label="{{ __('Pick a date') }}"
                            class="absolute inset-y-0 end-1 my-auto h-8 w-8 flex items-center justify-center rounded-lg text-slate-400 hover:text-primary">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 11h18"/></svg>
                        </button>
                        <input type="date" name="issue_date" id="issue_date" required
                            value="{{ old('issue_date', $editing ? $quotation->issue_date->format('Y-m-d') : now()->format('Y-m-d')) }}"
                            style="position:absolute;inset-inline-end:0;bottom:0;width:1px;height:1px;opacity:0;pointer-events:none;">
                    </div>
                    @error('issue_date') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="{{ $labelClass }}">{{ __("Validity (days)") }} <span class="text-red-500">*</span></label>
                    <input type="number" name="validity_days" required min="1" max="365" placeholder="{{ $validityDefault }}" value="{{ old('validity_days', $editing ? $quotation->validity_days : $validityDefault) }}" class="{{ $inputClass }}">
                </div>
                <div>
                    <label class="{{ $labelClass }}">{{ __("Delivery Lead Time") }}</label>
                    <input type="text" name="delivery_lead_time" maxlength="120" placeholder="{{ __('Delivery placeholder') }}" value="{{ old('delivery_lead_time', $editing ? $quotation->delivery_lead_time : '') }}" class="{{ $inputClass }}">
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3 mt-3">
                <button type="button" id="toggle-more" class="text-xs font-semibold text-primary flex items-center gap-1 hover:underline">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/><circle cx="9" cy="6" r="2" fill="currentColor" stroke="none"/><circle cx="15" cy="12" r="2" fill="currentColor" stroke="none"/><circle cx="8" cy="18" r="2" fill="currentColor" stroke="none"/></svg> {{ __("More details") }}
                </button>
                <span class="text-[11px] text-slate-400">{{ __("Payment Terms") }} · {{ __("Status") }} · {{ __("Discount") }} · {{ __("VAT Rate (%)") }} · {{ __("Internal Notes") }}</span>
            </div>

            <div id="more-fields" class="hidden grid grid-cols-2 md:grid-cols-4 gap-3 mt-3 pt-3 border-t border-slate-100">
                <div>
                    <label class="{{ $labelClass }}">{{ __("Payment Terms") }}</label>
                    <input type="text" name="payment_terms" maxlength="160" placeholder="{{ __('Payment placeholder') }}" value="{{ old('payment_terms', $editing ? $quotation->payment_terms : '') }}" class="{{ $inputClass }}">
                </div>
                <div>
                    <label class="{{ $labelClass }}">{{ __("Status") }}</label>
                    <select name="status" class="{{ $inputClass }}">
                        @foreach(\App\Models\Quotation::STATUSES as $status)
                            <option value="{{ $status }}" @selected(old('status', $editing ? $quotation->status : 'draft') === $status)>{{ __($status) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="{{ $labelClass }}">{{ __("Discount") }} <bdi>({{ $currency }})</bdi></label>
                    <input type="number" name="discount" id="discount" min="0" step="0.01" value="{{ old('discount', $editing ? (float) $quotation->discount : 0) }}" class="{{ $inputClass }}">
                </div>
                <div>
                    <label class="{{ $labelClass }}">{{ __("VAT Rate (%)") }}</label>
                    <input type="number" name="vat_rate" id="vat_rate" min="0" max="100" step="0.01" value="{{ old('vat_rate', $editing ? (float) $quotation->vat_rate : $vatDefault) }}" class="{{ $inputClass }}">
                </div>
                <div class="col-span-2 md:col-span-4">
                    <label class="{{ $labelClass }}">{{ __("Internal Notes") }}</label>
                    <input type="text" name="notes" maxlength="2000" value="{{ old('notes', $editing ? $quotation->notes : '') }}" placeholder="{{ __("Not printed on the quotation") }}" class="{{ $inputClass }}">
                </div>
            </div>
        </div>


        {{-- Catalogue: pick a category, then a product; the product drops into the table as a filled row --}}
        <div class="rounded-2xl p-3 mb-4" style="background:rgba(255,255,255,.82);border:1px solid rgba(255,255,255,.9);box-shadow:0 10px 30px rgba(74,50,32,.08);backdrop-filter:blur(12px)">
            <div class="flex items-center justify-between mb-2">
                <h2 class="font-semibold text-slate-800 text-sm">{{ __("Catalogue") }}</h2>
                <span class="hidden sm:inline text-[11px] text-slate-400">{{ __("Pick a category, then tap a product to add it") }}</span>
            </div>
            <style>
    /* Catalogue cards: plain CSS so the grid never depends on the utility build. */
    #catalog-products { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; align-content: start; max-height: 18rem; overflow-y: auto; }
    @media (min-width: 640px) { #catalog-products { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (min-width: 1024px) { #catalog-products { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
    #catalog-products button { display: flex; flex-direction: column; width: 100%; min-height: 112px; border: 1px solid #eef2f6; border-radius: 12px; background: rgba(255,255,255,.85); overflow: hidden; text-align: start; }
    #catalog-products button > span:first-child { display: flex; align-items: center; justify-content: center; height: 80px; background: #f8fafc; overflow: hidden; }
    #catalog-products button > span:first-child img { width: 100%; height: 100%; object-fit: cover; }
    #catalog-products button > span:last-child { display: block; padding: 6px 8px; }
</style>
<div class="grid grid-cols-1 md:grid-cols-[220px_1fr] gap-3">
                <div id="catalog-cats" class="flex md:flex-col gap-1.5 overflow-x-auto md:overflow-y-auto md:max-h-64 pb-1 md:pb-0"></div>
                <div id="catalog-products" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-2 content-start max-h-72 overflow-y-auto pe-1"></div>
            </div>
        </div>
        {{-- Items: the hero --}}
        <div class="rounded-2xl p-4 mb-4" style="background:rgba(255,255,255,.82);border:1px solid rgba(255,255,255,.9);box-shadow:0 10px 30px rgba(74,50,32,.08);backdrop-filter:blur(12px)">
            <div class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-3 mb-3">
                <h2 class="font-semibold text-slate-800 text-sm shrink-0">{{ __("Items") }}</h2>
                <div class="relative flex-1">
                    <input type="search" id="product-search" autocomplete="off" placeholder="{{ __('Search products...') }}"
                        class="w-full bg-white/90 border border-slate-200 rounded-xl ps-9 pe-3 py-2 text-sm focus:ring-2 focus:ring-amber-100 focus:border-[#b8893b] outline-none">
                    <span class="material-symbols-outlined absolute start-2.5 top-1/2 -translate-y-1/2 text-slate-400 text-lg">search</span>
                    <div id="product-results" class="hidden absolute z-40 mt-1 w-full max-h-72 overflow-auto rounded-xl bg-white shadow-xl border border-slate-100"></div>
                </div>
                <button type="button" id="add-item" class="text-sm font-semibold text-primary flex items-center justify-center gap-1 px-3 py-2 rounded-xl hover:bg-white/70 shrink-0">
                    <span class="material-symbols-outlined text-base">add_circle</span> {{ __("Add Item") }}
                </button>
            </div>
            @error('items') <p class="text-xs text-red-600 mb-2">{{ $message }}</p> @enderror
            <div class="overflow-x-auto">
                <table class="items-table w-full text-sm min-w-0 md:min-w-[760px]">
                    <thead>
                        <tr class="text-start text-[11px] text-slate-500 uppercase tracking-wide border-b border-slate-100">
                            <th class="pb-2 pe-2 font-semibold w-8">#</th>
                            <th class="pb-2 pe-2 font-semibold w-16">{{ __("Image") }}</th>
                            <th class="pb-2 pe-2 font-semibold w-52">{{ __("Product") }}</th>
                            <th class="pb-2 pe-2 font-semibold">{{ __("Name & Specification") }}</th>
                            <th class="pb-2 pe-2 font-semibold w-20">{{ __("Qty") }}</th>
                            <th class="pb-2 pe-2 font-semibold w-28">{{ __("Unit Price") }}</th>
                            <th class="pb-2 pe-2 font-semibold w-28 text-end">{{ __("Line Total") }}</th>
                            <th class="pb-2 w-10"></th>
                        </tr>
                    </thead>
                    <tbody id="items-body"></tbody>
                </table>
                <p id="items-empty" class="text-xs text-slate-400 text-center py-6">{{ __("No lines yet. Pick a product from the catalogue, or tap Add Item for a custom line.") }}</p>
            </div>
        </div>

        {{-- Totals --}}
        <div class="rounded-2xl p-4 mb-4 sticky bottom-3 z-20" style="background:rgba(255,255,255,.9);border:1px solid rgba(255,255,255,.95);box-shadow:0 10px 30px rgba(74,50,32,.12);backdrop-filter:blur(14px)">
            <div class="flex flex-col items-end gap-1.5 text-sm">
                <div class="flex justify-between w-full sm:w-72"><span class="text-slate-500">{{ __("Subtotal") }}</span><span id="t-subtotal" class="font-semibold">0.00</span></div>
                <div class="flex justify-between w-full sm:w-72"><span class="text-slate-500">{{ __("Discount") }}</span><span id="t-discount" class="font-semibold">0.00</span></div>
                <div id="vat-row" class="flex justify-between w-full sm:w-72"><span class="text-slate-500">{{ __("VAT") }} (<span id="t-vat-rate">14</span>%)</span><span id="t-vat" class="font-semibold">0.00</span></div>
                <label class="flex items-center gap-2 w-full sm:w-72 justify-end text-[11px] text-slate-500 cursor-pointer select-none">
                    <input type="checkbox" id="vat-toggle" class="rounded border-slate-300 text-[#6d4c2f] focus:ring-amber-100" @checked((float) old('vat_rate', $editing ? (float) $quotation->vat_rate : $vatDefault) > 0)>
                    {{ __("Apply VAT") }}
                </label>
                <div class="flex justify-between w-full sm:w-72 border-t border-slate-200 pt-2 mt-1"><span class="font-bold text-slate-800">{{ __("Grand Total") }} <bdi>({{ $currency }})</bdi></span><span id="t-total" class="font-bold text-primary text-base">0.00</span></div>
            </div>
            <div class="flex flex-wrap items-center justify-end gap-2 mt-3">
                <a href="{{ $editing ? route('admin.quotations.show', $quotation) : route('admin.quotations.index') }}" class="text-sm text-slate-500 hover:text-primary px-3 py-2 order-3 basis-full text-center md:order-none md:basis-auto">{{ __("Cancel") }}</a>
                <button type="submit" class="flex-1 md:flex-none whitespace-nowrap bg-[#6d4c2f] text-white text-sm font-semibold px-5 py-2.5 rounded-xl hover:bg-[#5a3d24] transition-colors shadow-sm">
                    {{ $editing ? __("Save Changes") : __("Create Quotation") }}
                </button>
                @unless($editing)
                <button type="submit" name="then" value="whatsapp" class="flex-1 md:flex-none whitespace-nowrap bg-[#25D366] text-white text-sm font-semibold px-5 py-2.5 rounded-xl hover:bg-[#1ebe5a] transition-colors shadow-sm">
                    {{ __("Create and send on WhatsApp") }}
                </button>
                @endunless
            </div>
        </div>
    </form>
</div>

@section('scripts')
<script>
const PRODUCTS = @json($productsPayload);
const INITIAL_ITEMS = @json($initialItems);
const CATALOG = @json($catalog ?? []);
const UNCATEGORISED = @json($uncategorised ?? []);
const VAT_DEFAULT = Number(@json($vatDefault));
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
    tr.className = 'item-row border-b border-slate-50 align-top';
    tr.innerHTML = `
        <td class="cell-num py-3 pe-2 text-slate-400 font-semibold">${idx + 1}</td>
        <td class="cell-img py-3 pe-2">
            <div class="w-12 h-12 rounded-lg bg-slate-50 border border-slate-100 flex items-center justify-center overflow-hidden">
                <img class="item-image max-w-full max-h-full ${item.image ? '' : 'hidden'}" src="${item.image ?? ''}">
                <span class="material-symbols-outlined text-slate-300 text-xl ${item.image ? 'hidden' : ''}">image</span>
            </div>
        </td>
        <td class="cell-product hidden">
            <input type="hidden" class="product-id" name="items[${idx}][product_id]" value="${item.product_id ?? ''}">
        </td>
        <td class="cell-name py-3 pe-2">
            <input type="text" name="items[${idx}][product_name]" required maxlength="255" placeholder="{{ __("Product name") }}"
                value="${(item.product_name ?? '').replace(/"/g, '&quot;')}"
                class="item-name w-full bg-white border border-slate-200 rounded-lg px-2.5 py-2 text-sm mb-1.5">
            <textarea name="items[${idx}][specification]" rows="2" maxlength="1000" placeholder="{{ __("Specification (printed under the name)") }}"
                class="item-spec w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs text-slate-600 resize-none overflow-hidden">${item.specification ?? ''}</textarea>
        </td>
        <td class="cell-qty py-3 pe-2">
            <input type="number" name="items[${idx}][quantity]" required min="1" step="1" value="${item.quantity ?? 1}"
                class="item-qty w-full bg-white border border-slate-200 rounded-lg px-2.5 py-2 text-sm text-center">
        </td>
        <td class="cell-price py-3 pe-2">
            <input type="number" name="items[${idx}][unit_price]" required min="0" step="0.01" value="${item.unit_price ?? ''}"
                class="item-price w-full bg-white border border-slate-200 rounded-lg px-2.5 py-2 text-sm text-end">
        </td>
        <td class="cell-total py-3 pe-2 text-end font-semibold line-total">0.00</td>
        <td class="cell-remove py-3 text-center">
            <button type="button" class="remove-row p-1 text-slate-300 hover:text-red-500"><span class="material-symbols-outlined text-lg">close</span></button>
        </td>`;
    itemsBody.appendChild(tr);
    wireRow(tr);
    autoGrow(tr.querySelector('.item-spec'));
    recalc();
    syncEmptyState();
}

/* A description is the part the customer reads, so the box grows to the whole text. */
function autoGrow(el) {
    if (!el) return;
    el.style.height = 'auto';
    el.style.height = el.scrollHeight + 'px';
}

function syncEmptyState() {
    const empty = document.getElementById('items-empty');
    if (!empty) return;
    empty.classList.toggle('hidden', itemsBody.children.length > 0);
}

function wireRow(tr) {
    tr.querySelector('.product-select')?.addEventListener('change', function () {
        const p = PRODUCTS.find(x => String(x.id) === this.value);
        tr.querySelector('.product-id').value = p ? p.id : '';
        if (p) {
            tr.querySelector('.item-name').value = p.name;
            tr.querySelector('.item-spec').value = p.spec || '';
            const priceInput = tr.querySelector('.item-price');
            if (!priceInput.value) priceInput.value = p.price;
            const img = tr.querySelector('.item-image');
            if (p.image && img) { img.src = p.image; img.classList.remove('hidden'); tr.querySelector('.cell-img span')?.classList.add('hidden'); }
        }
        recalc();
    });
    tr.querySelectorAll('.item-qty, .item-price').forEach(el => el.addEventListener('input', recalc));
    const spec = tr.querySelector('.item-spec');
    spec?.addEventListener('input', () => autoGrow(spec));
    tr.querySelector('.remove-row').addEventListener('click', function () {
        tr.remove();
        renumber();
        recalc();
        syncEmptyState();
    });
}

function renumber() {
    [...itemsBody.children].forEach((tr, idx) => {
        tr.querySelector('.cell-num').textContent = idx + 1;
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
    const discount = Math.min(parseFloat(document.getElementById('discount')?.value) || 0, subtotal);
    const vatRate = parseFloat(document.getElementById('vat_rate')?.value) || 0;
    const taxable = Math.max(subtotal - discount, 0);
    const vat = taxable * vatRate / 100;
    const total = taxable + vat;
    document.getElementById('t-subtotal').textContent = fmt(subtotal);
    document.getElementById('t-discount').textContent = fmt(discount);
    document.getElementById('t-vat-rate').textContent = vatRate;
    document.getElementById('t-vat').textContent = fmt(vat);
    document.getElementById('t-total').textContent = fmt(total);
}

/* Day-first date field: what he types and sees is dd/mm/yyyy; the form still submits Y-m-d. */
const issueDate = document.getElementById('issue_date');
const issueDateText = document.getElementById('issue_date_text');
const isoToText = v => { const [y, m, d] = (v || '').split('-'); return (d && m && y) ? `${d}/${m}/${y}` : ''; };
const textToIso = v => {
    const m = (v || '').match(/^\s*(\d{1,2})[\/.-](\d{1,2})[\/.-](\d{2,4})\s*$/);
    if (!m) return null;
    let [, d, mo, y] = m;
    if (y.length === 2) y = '20' + y;
    return `${y}-${mo.padStart(2, '0')}-${d.padStart(2, '0')}`;
};
if (issueDateText && issueDate) {
    issueDateText.value = isoToText(issueDate.value);
    issueDateText.addEventListener('input', () => {
        const iso = textToIso(issueDateText.value);
        if (iso) issueDate.value = iso;
    });
    issueDateText.addEventListener('blur', () => {
        const iso = textToIso(issueDateText.value);
        if (iso) { issueDate.value = iso; issueDateText.value = isoToText(iso); }
    });
    issueDate.addEventListener('change', () => { issueDateText.value = isoToText(issueDate.value); });
    document.getElementById('issue_date_pick')?.addEventListener('click', () => {
        if (typeof issueDate.showPicker === 'function') { try { issueDate.showPicker(); return; } catch (e) {} }
        issueDate.click();
    });
}

document.getElementById('toggle-more')?.addEventListener('click', function () {
    document.getElementById('more-fields').classList.toggle('hidden');
});
document.getElementById('add-item')?.addEventListener('click', () => addRow());
document.getElementById('discount')?.addEventListener('input', recalc);
document.getElementById('vat_rate')?.addEventListener('input', recalc);

/* Product search */
const search = document.getElementById('product-search');
const results = document.getElementById('product-results');
if (search) {
    search.addEventListener('input', function () {
        const q = this.value.trim().toLowerCase();
        if (!q) { results.classList.add('hidden'); results.innerHTML = ''; return; }
        const hits = PRODUCTS.filter(p => (p.name || '').toLowerCase().includes(q) || (p.spec || '').toLowerCase().includes(q) || String(p.sku || '').toLowerCase().includes(q)).slice(0, 8);
        results.innerHTML = hits.length
            ? hits.map(p => `<button type="button" class="flex w-full items-center gap-2 px-3 py-2 text-start hover:bg-amber-50 border-b border-slate-50 last:border-0" data-pid="${p.id}">
                    <span class="flex-1 text-sm text-slate-700">${p.name}</span>
                    <span class="text-xs text-slate-400" dir="ltr">${fmt(p.price)}</span>
                </button>`).join('')
            : `<div class="px-3 py-3 text-xs text-slate-400">{{ __("No products match your search.") }}</div>`;
        results.classList.remove('hidden');
    });
    results.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-pid]');
        if (!btn) return;
        const p = PRODUCTS.find(x => String(x.id) === String(btn.dataset.pid));
        if (p) addRow({ product_id: p.id, product_name: p.name, specification: p.spec || '', quantity: 1, unit_price: p.price, image: p.image });
        search.value = '';
        results.classList.add('hidden');
        itemsBody.lastElementChild?.querySelector('.item-qty')?.focus();
    });
    document.addEventListener('click', e => { if (!results.contains(e.target) && e.target !== search) results.classList.add('hidden'); });
}


/* Catalogue panel: categories on the side, products underneath, one tap to add a filled row. */
const catBox = document.getElementById('catalog-cats');
const prodBox = document.getElementById('catalog-products');
let activeCat = 'all';

function productRow(item) {
    return addRow({
        product_id: item.id,
        product_name: item.name,
        specification: (PRODUCTS.find(x => String(x.id) === String(item.id)) || {}).spec || '',
        quantity: 1,
        unit_price: item.price,
        image: item.image,
    });
}

function renderProducts() {
    if (!prodBox) return;
    // "All" reads the product list itself, so a product filed under a sub-category
    // is not listed twice through its parent.
    const items = activeCat === 'all'
        ? PRODUCTS.map(p => ({ id: p.id, name: p.name, price: p.price, image: p.image }))
        : (CATALOG.find(c => String(c.id) === String(activeCat))?.products || []);
    if (!items.length) {
        prodBox.innerHTML = `<p class="text-xs text-slate-400 col-span-full">{{ __("No products in this category yet.") }}</p>`;
        return;
    }
    prodBox.style.display = 'grid';
    prodBox.style.gap = '8px';
    const cols = window.innerWidth >= 1024 ? 4 : (window.innerWidth >= 640 ? 3 : 2);
    prodBox.style.gridTemplateColumns = `repeat(${cols}, minmax(0, 1fr))`;
    prodBox.innerHTML = items.map(p => `
        <button type="button" data-add="${p.id}" class="group text-start rounded-xl border border-slate-100 bg-white/80 hover:border-[#b8893b] hover:shadow-md transition-all overflow-hidden" style="display:flex;flex-direction:column;width:100%">
            <span class="block h-20 bg-slate-50 overflow-hidden flex items-center justify-center" style="display:flex;height:80px;align-items:center;justify-content:center;overflow:hidden">
                ${p.image
                    ? `<img src="${p.image}" alt="" class="catalog-thumb h-full w-full object-cover group-hover:scale-105 transition-transform">`
                    : `<span class="flex flex-col items-center justify-center gap-0.5 text-[#b8893b]/60"><span class="material-symbols-outlined text-xl">chair</span><span class="text-[9px]">{{ __("No photo") }}</span></span>`}
            </span>
            <span style="display:block;padding:6px 8px 8px">
                <span style="display:block;font-size:11.5px;line-height:1.35;color:#111827;font-weight:600;max-height:2.7em;overflow:hidden">${p.name}</span>
                <span style="display:block;font-size:11px;font-weight:700;color:#6d4c2f;margin-top:2px" dir="ltr">${fmt(p.price)}</span>
            </span>
        </button>`).join('');

    prodBox.querySelectorAll('img.catalog-thumb').forEach((img) => {
        img.addEventListener('error', () => {
            const holder = img.parentElement;
            holder.innerHTML = `<span class="flex flex-col items-center justify-center gap-0.5 text-[#b8893b]/60"><span class="material-symbols-outlined text-xl">chair</span><span class="text-[9px]">{{ __("No photo") }}</span></span>`;
        });
    });
}

function renderCats() {
    if (!catBox) return;
    const all = `<button type="button" data-cat="all" class="shrink-0 md:w-full text-start rounded-lg px-2.5 py-1.5 text-xs font-semibold border ${activeCat === 'all' ? 'bg-[#6d4c2f] text-white border-[#6d4c2f]' : 'bg-white/80 text-slate-600 border-slate-200'}">{{ __("All") }}</button>`;
    catBox.innerHTML = all + CATALOG.map(c => `
        <button type="button" data-cat="${c.id}" class="shrink-0 md:w-full text-start rounded-lg px-2.5 py-1.5 text-xs font-semibold border whitespace-nowrap md:whitespace-normal ${String(activeCat) === String(c.id) ? 'bg-[#6d4c2f] text-white border-[#6d4c2f]' : 'bg-white/80 text-slate-600 border-slate-200'}">
            ${'<span class="opacity-40">—</span> '.repeat(c.depth || 0)}${c.name}
            <span class="opacity-60">(${c.products.length})</span>
        </button>`).join('');
}

if (catBox) {
    catBox.addEventListener('click', (event) => {
        const btn = event.target.closest('[data-cat]');
        if (!btn) return;
        activeCat = btn.dataset.cat;
        renderCats();
        renderProducts();
    });
    prodBox.addEventListener('click', (event) => {
        const btn = event.target.closest('[data-add]');
        if (!btn) return;
        const all = CATALOG.flatMap(c => c.products).concat(UNCATEGORISED);
        const item = all.find(p => String(p.id) === String(btn.dataset.add));
        if (!item) return;
        productRow(item);
        document.querySelector('.items-table')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
    renderCats();
    renderProducts();
}

/* VAT on/off: a client who is not charged VAT gets a quotation with no VAT line at all. */
const vatToggle = document.getElementById('vat-toggle');
const vatRateInput = document.getElementById('vat_rate');
const vatRow = document.getElementById('vat-row');
function syncVat() {
    if (!vatToggle || !vatRateInput) return;
    if (!vatToggle.checked) {
        vatRateInput.value = 0;
    } else if (!(parseFloat(vatRateInput.value) > 0)) {
        vatRateInput.value = VAT_DEFAULT;
    }
    vatRow?.classList.toggle('hidden', !(parseFloat(vatRateInput.value) > 0));
    recalc();
}
if (vatToggle) {
    vatToggle.addEventListener('change', syncVat);
    vatRateInput?.addEventListener('input', () => {
        vatToggle.checked = parseFloat(vatRateInput.value) > 0;
        vatRow?.classList.toggle('hidden', !vatToggle.checked);
    });
    syncVat();
}

if (itemsBody) {
    INITIAL_ITEMS.forEach(item => addRow(item));
    syncEmptyState();
}

/* Customer field: search the saved customers as he types, or keep the new name he typed. */
const COMPANIES = @json($companies);
const companyInput = document.getElementById('company-input');
const companyIdField = document.getElementById('company-id');
const companyResults = document.getElementById('company-results');
const companyHint = document.getElementById('company-hint');
const COMPANY_HINTS = {
    idle: @json(__('Pick a saved customer, or type a new company name and it will be added as a customer.')),
    saved: @json(__('Saved customer')),
    fresh: @json(__('New customer, it will be saved with this quotation.')),
    missing: @json(__('Type or pick the customer first.')),
    addNew: @json(__('Add as a new customer')),
    none: @json(__('No saved customer matches')),
};
let companyActive = -1;

/* Arabic-friendly matching: hamza forms, taa marbuta, diacritics and tatweel are ignored. */
const foldName = s => (s || '').toString().toLowerCase()
    .replace(/[\u064B-\u0652\u0670\u0640]/g, '')
    .replace(/[\u0623\u0625\u0622\u0671]/g, '\u0627')
    .replace(/\u0649/g, '\u064A')
    .replace(/\u0629/g, '\u0647')
    .replace(/\s+/g, ' ')
    .trim();
const escapeHtml = s => String(s).replace(/[&<>"']/g, ch => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[ch]));

function setCompanyHint(kind) {
    if (!companyHint) return;
    const prefix = kind === 'saved' ? '\u2713 ' : (kind === 'fresh' ? '\u002B ' : '');
    companyHint.textContent = prefix + (COMPANY_HINTS[kind] || COMPANY_HINTS.idle);
    companyHint.className = kind === 'missing'
        ? 'text-[11px] text-red-600 mt-1'
        : (kind === 'saved' || kind === 'fresh' ? 'text-[11px] font-semibold text-[#8a6a3d] mt-1' : 'text-[11px] text-slate-400 mt-1');
}

function companyRows() {
    return [...companyResults.querySelectorAll('[data-cid],[data-new]')];
}

function renderCompanyResults() {
    if (!companyResults || !companyInput) return;
    const typed = companyInput.value.trim();
    const query = foldName(typed);
    const matches = COMPANIES.filter(c => !query || foldName(c.name).includes(query));
    const exact = typed !== '' && COMPANIES.some(c => foldName(c.name) === query);

    let html = matches.slice(0, 50).map(c => `
        <button type="button" data-cid="${c.id}" data-name="${escapeHtml(c.name)}"
            class="flex w-full items-center gap-2 px-3 py-2 text-start hover:bg-amber-50 border-b border-slate-50 last:border-0">
            <span class="material-symbols-outlined text-base text-[#b8893b]">storefront</span>
            <span class="flex-1 text-sm text-slate-700">${escapeHtml(c.name)}</span>
        </button>`).join('');

    if (typed && !exact) {
        html += `<button type="button" data-new="1"
            class="flex w-full items-center gap-2 px-3 py-2 text-start bg-amber-50/50 hover:bg-amber-50 border-t border-slate-100">
            <span class="material-symbols-outlined text-base text-[#6d4c2f]">add_circle</span>
            <span class="flex-1 text-sm text-slate-700">${COMPANY_HINTS.addNew}: <b class="font-semibold">${escapeHtml(typed)}</b></span>
        </button>`;
    }
    if (!html) {
        html = `<div class="px-3 py-3 text-xs text-slate-400">${COMPANY_HINTS.none}</div>`;
    }

    companyResults.innerHTML = html;
    companyResults.classList.remove('hidden');
    companyActive = -1;
}

function closeCompanyResults() {
    if (!companyResults) return;
    companyResults.classList.add('hidden');
    companyActive = -1;
}

if (companyInput && companyResults) {
    companyInput.addEventListener('focus', renderCompanyResults);

    companyInput.addEventListener('input', () => {
        // Typing means "this is the name I want", not the customer picked before.
        companyIdField.value = '';
        setCompanyHint(companyInput.value.trim() ? 'fresh' : 'idle');
        renderCompanyResults();
    });

    companyInput.addEventListener('keydown', (event) => {
        if (companyResults.classList.contains('hidden')) {
            if (event.key === 'ArrowDown') renderCompanyResults();
            return;
        }
        const rows = companyRows();
        if (!rows.length) return;

        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            companyActive = event.key === 'ArrowDown'
                ? (companyActive + 1) % rows.length
                : (companyActive - 1 + rows.length) % rows.length;
            rows.forEach((row, i) => row.classList.toggle('bg-amber-50', i === companyActive));
            rows[companyActive].scrollIntoView({ block: 'nearest' });
        } else if (event.key === 'Enter') {
            if (companyActive >= 0) {
                event.preventDefault();
                rows[companyActive].click();
            } else {
                closeCompanyResults();
            }
        } else if (event.key === 'Escape') {
            closeCompanyResults();
        }
    });

    // mousedown, so the pick lands before the input loses focus.
    companyResults.addEventListener('mousedown', (event) => {
        const picked = event.target.closest('[data-cid],[data-new]');
        if (!picked) return;
        event.preventDefault();
        if (picked.dataset.cid) {
            companyInput.value = picked.dataset.name;
            companyIdField.value = picked.dataset.cid;
            setCompanyHint('saved');
        } else {
            companyIdField.value = '';
            setCompanyHint('fresh');
        }
        closeCompanyResults();
        companyInput.focus();
    });

    document.addEventListener('click', (event) => {
        if (!companyResults.contains(event.target) && event.target !== companyInput) closeCompanyResults();
    });

    document.getElementById('quotation-form')?.addEventListener('submit', (event) => {
        if (!companyInput.value.trim()) {
            event.preventDefault();
            setCompanyHint('missing');
            companyInput.focus();
            companyInput.scrollIntoView({ block: 'center', behavior: 'smooth' });
        }
    });

    setCompanyHint(companyIdField.value ? 'saved' : (companyInput.value.trim() ? 'fresh' : 'idle'));

    // A customer added from the quick-add modal becomes the one on this quotation.
    document.addEventListener('company:added', (event) => {
        const company = event.detail || {};
        if (!company.id || !company.name) return;
        if (!COMPANIES.some(c => String(c.id) === String(company.id))) {
            COMPANIES.push({ id: company.id, name: company.name });
        }
        companyInput.value = company.name;
        companyIdField.value = company.id;
        setCompanyHint('saved');
        closeCompanyResults();
    });
}
</script>
@endsection
