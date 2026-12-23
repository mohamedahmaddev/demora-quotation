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
            'description' => $i->description,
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
    /* ── Quotation screen: lines on one side, catalogue cards on the other ── */
    .pos-grid { display: grid; gap: 14px; grid-template-columns: minmax(0, 1fr); align-items: start; }
    /* Two columns only once there is room for the lines and the cards side by side;
       a laptop at 1280 still leaves ~200px for the product name. */
    /* The catalogue takes the side the lines used to hold, and the lines move to
       the other side; on a phone the catalogue still comes first. */
    @media (min-width: 1280px) {
        .pos-grid { grid-template-columns: 360px minmax(0, 1fr); }
        .pos-panel { grid-column: 1; grid-row: 1; position: sticky; top: 12px; max-height: calc(100vh - 24px); display: flex; flex-direction: column; }
        .pos-main { grid-column: 2; grid-row: 1; }
    }
    @media (min-width: 1600px) { .pos-grid { grid-template-columns: 420px minmax(0, 1fr); } }

    .pos-shell { border-radius: 18px; background: rgba(255,255,255,.72); border: 1px solid rgba(255,255,255,.9); box-shadow: 0 12px 34px rgba(74,50,32,.09); backdrop-filter: blur(12px); }

    /* Tabs above the catalogue, the way a till screen groups products */
    .pos-tabs { display: flex; gap: 6px; padding: 8px 8px 0; }
    .pos-tab { flex: 1 1 0; display: inline-flex; align-items: center; justify-content: center; gap: 5px; padding: 8px 6px; border-radius: 11px; border: 1px solid transparent; background: transparent; color: #6b5a49; font-size: 12px; font-weight: 700; cursor: pointer; white-space: nowrap; transition: background .15s, color .15s; }
    .pos-tab .material-symbols-outlined { font-size: 16px; }
    .pos-tab .pos-tab-count { font-size: 10px; font-weight: 700; padding: 1px 5px; border-radius: 999px; background: rgba(184,137,59,.16); color: #6d4c2f; }
    .pos-tab.is-active { background: #6d4c2f; color: #fff; box-shadow: 0 8px 18px rgba(109,76,47,.24); }
    .pos-tab.is-active .pos-tab-count { background: rgba(255,255,255,.22); color: #fff; }

    .pos-panel-body { flex: 1 1 auto; min-height: 0; overflow-y: auto; padding-bottom: 6px; }
    .pos-chips { display: flex; gap: 6px; overflow-x: auto; padding: 8px; scrollbar-width: thin; }
    .pos-chips::-webkit-scrollbar { height: 6px; }
    .pos-chip { flex: 0 0 auto; padding: 5px 10px; border-radius: 999px; border: 1px solid rgba(184,137,59,.32); background: #fff; color: #6b5a49; font-size: 11.5px; font-weight: 600; cursor: pointer; white-space: nowrap; }
    .pos-chip.is-active { background: #b8893b; border-color: #b8893b; color: #fff; }
    .pos-chip .pos-chip-count { opacity: .65; font-size: 10px; }

    /* Three cards to a row from tablet width up: the photos are small thumbs, the
       name, code, stock and price carry the card. */
    .pos-cards { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 7px; padding: 0 8px 8px; align-content: start; }
    @media (min-width: 640px) { .pos-cards { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 1023px) { .pos-cards { max-height: 320px; overflow-y: auto; } }

    .pos-card { position: relative; display: flex; flex-direction: column; width: 100%; text-align: start; background: #fff; border: 1px solid rgba(184,137,59,.18); border-radius: 12px; overflow: hidden; cursor: pointer; transition: box-shadow .15s, border-color .15s, transform .15s; }
    .pos-card:hover { border-color: #b8893b; box-shadow: 0 10px 22px rgba(109,76,47,.16); transform: translateY(-1px); }
    .pos-card:active { transform: scale(.985); }
    .pos-card.is-in-cart { border-color: #b8893b; box-shadow: inset 0 0 0 1px #b8893b; }
    .pos-card-thumb { display: flex; align-items: center; justify-content: center; height: 54px; background: #f7f3ec; overflow: hidden; }
    .pos-card-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .pos-card-noimg { color: rgba(184,137,59,.5); font-size: 20px; }
    .pos-card-body { display: flex; flex-direction: column; gap: 1px; padding: 5px 6px 6px; }
    .pos-card-name { font-size: 10.5px; line-height: 1.3; font-weight: 700; color: #2a1d12; height: 2.6em; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }
    .pos-card-bottom { display: flex; align-items: baseline; justify-content: space-between; gap: 4px; margin-top: 1px; }
    .pos-card-bottom > span { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .pos-card-code { display: block; font-family: 'JetBrains Mono', monospace; font-size: 8.5px; color: #a8977f; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .pos-card-stock { font-size: 9.5px; font-weight: 700; color: #6b5a49; }
    .pos-card-stock.is-out { color: #ba1a1a; }
    .pos-card-stock.is-low { color: #b8893b; }
    .pos-card-price { font-size: 10px; font-weight: 800; color: #6d4c2f; }
    .pos-card-count { position: absolute; top: 4px; inset-inline-end: 4px; min-width: 18px; height: 18px; padding: 0 4px; border-radius: 999px; background: #6d4c2f; color: #fff; font-size: 11px; font-weight: 800; display: flex; align-items: center; justify-content: center; box-shadow: 0 3px 10px rgba(74,50,32,.35); }
    .pos-empty { padding: 18px 12px; text-align: center; font-size: 12px; color: #a8977f; }

    /* The lines: a grid, so the same markup works as a wide table on a
       desktop and as a stacked card on a phone. */
    .pos-head, .pos-row { display: grid; grid-template-columns: 22px minmax(0, 1fr) 116px 116px 110px 34px; gap: 5px; align-items: start; }
    .pos-head { padding: 8px 6px; border-bottom: 1px solid rgba(184,137,59,.22); }
    .pos-head span { font-size: 10.5px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: #85735f; }
    .pos-row { position: relative; padding: 6px 6px; border-bottom: 1px solid rgba(184,137,59,.12); }
    .pos-row:hover { background: rgba(184,137,59,.045); }
    .pos-row.is-flash { animation: posFlash .9s ease; }
    @keyframes posFlash { 0% { background: rgba(184,137,59,.38); } 100% { background: transparent; } }
    .cell-num { padding-top: 10px; font-size: 12px; font-weight: 700; color: #a8977f; }
    .cell-total { padding-top: 6px; }
    .cell-label { display: none; }

    .pos-thumb { width: 56px; height: 56px; border-radius: 12px; background: #f7f3ec; border: 1px solid rgba(184,137,59,.18); display: flex; align-items: center; justify-content: center; overflow: hidden; flex: 0 0 auto; }
    .pos-thumb img { width: 100%; height: 100%; object-fit: cover; }
    .pos-thumb .material-symbols-outlined { font-size: 22px; color: rgba(184,137,59,.5); }

    .qty-stepper { display: inline-flex; align-items: center; border: 1px solid rgba(184,137,59,.35); border-radius: 10px; overflow: hidden; background: #fff; }
    .qty-stepper button { width: 26px; height: 30px; display: flex; align-items: center; justify-content: center; border: 0; background: #fbf8f2; color: #6d4c2f; font-size: 15px; font-weight: 800; line-height: 1; cursor: pointer; }
    .qty-stepper button:hover { background: #f3e6c8; }
    .qty-stepper input { width: 46px; height: 30px; padding: 0; border: 0; border-inline: 1px solid rgba(184,137,59,.2); border-radius: 0; background: #fff; text-align: center; font-size: 13px; font-weight: 700; -moz-appearance: textfield; }
    .qty-stepper input::-webkit-outer-spin-button, .qty-stepper input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
    .qty-unit { display: block; margin-top: 3px; font-size: 10px; color: #a8977f; text-align: center; }

    .pos-del { width: 30px; height: 30px; border: 0; border-radius: 9px; background: rgba(186,26,26,.08); color: #ba1a1a; display: flex; align-items: center; justify-content: center; cursor: pointer; }
    .pos-del:hover { background: rgba(186,26,26,.18); }
    .pos-del .material-symbols-outlined { font-size: 17px; }

    .pos-spec-toggle { display: inline-flex; align-items: center; gap: 3px; margin-top: 3px; font-size: 10.5px; font-weight: 600; color: #a8977f; background: none; border: 0; cursor: pointer; }
    .pos-spec-toggle:hover { color: #6d4c2f; }
    .pos-spec-toggle .material-symbols-outlined { font-size: 14px; }

    /* The picked lines scroll inside their card once there are more than a few. */
    .pos-lines-body { max-height: min(62vh, 620px); overflow-y: auto; }
    .pos-row .item-name { padding-top: 4px; padding-bottom: 4px; }
    .pos-row .item-desc, .pos-row .item-spec { padding-top: 3px; padding-bottom: 3px; font-size: 11px; line-height: 1.35; }
    .pos-lines-body .pos-head { position: sticky; top: 0; z-index: 2; background: rgba(255,255,255,.96); backdrop-filter: blur(6px); }

    /* Totals and the two buttons ride at the bottom of the screen, the way the
       till page pins its action bar, so they never scroll out of reach. */
    .pos-actionbar { position: fixed; inset-inline: 0; bottom: 0; z-index: 45;
        background: rgba(255,255,255,.97); -webkit-backdrop-filter: blur(10px); backdrop-filter: blur(10px);
        border-top: 1px solid rgba(184,137,59,.28); box-shadow: 0 -10px 30px rgba(74,50,32,.12);
        padding: 8px 14px calc(8px + env(safe-area-inset-bottom, 0px)); }
    .pos-actionbar-inner { max-width: 1500px; margin: 0 auto; display: flex; align-items: center; justify-content: space-between; gap: 8px 14px; flex-wrap: wrap; }
    .pos-actionbar-totals { display: flex; align-items: center; gap: 6px 14px; flex-wrap: wrap; }
    .pos-actionbar .pos-total-row { width: auto; display: inline-flex; align-items: baseline; gap: 5px; font-size: 12px; color: #85735f; }
    .pos-actionbar .pos-total-row > span:last-child { font-weight: 700; color: #2a1d12; }
    .pos-actionbar-grand { display: inline-flex; align-items: baseline; gap: 6px; padding-inline-start: 12px; border-inline-start: 1px solid rgba(184,137,59,.3); font-size: 12px; color: #85735f; }
    .pos-actionbar-grand #t-total { font-size: 17px; font-weight: 800; color: #6d4c2f; }
    .pos-actionbar-buttons { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; justify-content: flex-end; margin-inline-start: auto; }
    /* Room so the pinned bar never covers the last line. */
    .pos-form { padding-bottom: 96px; }
    @media (max-width: 767px) {
        .pos-actionbar-totals { display: flex; width: 100%; justify-content: space-between; align-items: center; gap: 8px; }
        .pos-actionbar-totals > .pos-total-row { display: none; }
        .pos-actionbar-grand { border: 0; padding: 0; font-size: 12px; }
        .pos-actionbar-buttons { width: 100%; }
        .pos-form { padding-bottom: 168px; }
    }

    /* Phones: one line per card, the product name never scrolls out of view */
    @media (max-width: 767px) {
        .pos-head { display: none; }
        .pos-row {
            grid-template-columns: repeat(3, minmax(0, 1fr));
            grid-template-areas: "product product product" "qty price total";
            row-gap: 10px;
            margin-bottom: 8px;
            padding: 10px;
            background: #fff;
            border: 1px solid rgba(184,137,59,.22);
            border-radius: 12px;
        }
        .pos-row .cell-product { grid-area: product; padding-inline-end: 38px; }
        .pos-row .cell-qty { grid-area: qty; }
        .pos-row .cell-price { grid-area: price; }
        .pos-row .cell-total { grid-area: total; padding-top: 0; text-align: end; }
        .pos-row .cell-num { display: none; }
        .pos-row .cell-remove { position: absolute; top: 8px; inset-inline-end: 8px; }
        .cell-label { display: block; margin-bottom: 3px; font-size: 10px; color: #a8977f; }
        .qty-unit { text-align: start; }
    }

    .pos-total-row { display: flex; justify-content: space-between; gap: 8px; width: 100%; }
    @media (min-width: 640px) { .pos-total-row { width: 20rem; } }
</style>

<div class="px-3 md:px-6 py-4 w-full max-w-[1500px] mx-auto">
    <div class="mb-3 flex flex-wrap items-end justify-between gap-2">
        <div>
            <h1 class="font-headline-md text-headline-md text-primary">{{ $editing ? __('Edit Quotation').' '.$quotation->quotation_number : __('New Quotation') }}</h1>
            <p class="text-sm text-slate-500 mt-1" style="text-wrap:balance;max-width:44rem">{{ __('Pick the products from the catalogue on the side, they drop into the lines here. :vat is applied automatically.', ['vat' => rtrim(rtrim(number_format($vatDefault, 2), '0'), '.').'%']) }}</p>
        </div>
        <a href="{{ $editing ? route('admin.quotations.show', $quotation) : route('admin.quotations.index') }}" class="text-xs font-semibold text-slate-500 hover:text-primary flex items-center gap-1">
            <span class="material-symbols-outlined text-base">arrow_forward</span> {{ __('All quotations') }}
        </a>
    </div>

    <form method="POST" action="{{ $editing ? route('admin.quotations.update', $quotation) : route('admin.quotations.store') }}" id="quotation-form" class="pos-form">
        @csrf
        @if($editing) @method('PUT') @endif

        {{-- Customer band: compact, above the lines --}}
        <div class="pos-shell p-3 mb-3">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-2.5">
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
                <div class="col-span-2">
                    <button type="button" id="toggle-more" class="text-xs font-semibold text-primary flex items-center gap-1 hover:underline h-full">
                        <span class="material-symbols-outlined text-base">tune</span> {{ __("More details") }}
                        <span class="text-[11px] font-normal text-slate-400">{{ __("Payment Terms") }} · {{ __("Status") }} · {{ __("Discount") }} · {{ __("VAT Rate (%)") }}</span>
                    </button>
                </div>
            </div>

            <div id="more-fields" class="hidden grid grid-cols-2 md:grid-cols-4 gap-2.5 mt-3 pt-3 border-t border-slate-100">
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

        <div class="pos-grid">
            {{-- Catalogue panel: tabs, then a card per product --}}
            <div class="pos-shell pos-panel">
                <div class="pos-tabs" id="pos-tabs"></div>
                <div class="pos-panel-body">
                    <div class="pos-chips" id="pos-chips"></div>
                    <div class="pos-cards" id="pos-cards"></div>
                </div>
            </div>

            {{-- Lines + totals + actions --}}
            <div class="pos-main">
                <div class="pos-shell p-3">
                    <div class="flex flex-col sm:flex-row sm:items-center gap-2 mb-2">
                        <h2 class="font-semibold text-slate-800 text-sm shrink-0 flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-base text-[#b8893b]">receipt_long</span>
                            {{ __("Items") }}
                            <span id="items-count-badge" class="text-[11px] font-bold text-[#6d4c2f] bg-[#b8893b]/15 rounded-full px-2 py-0.5">0</span>
                        </h2>
                        <div class="relative flex-1">
                            <input type="search" id="product-search" autocomplete="off" placeholder="{{ __('Search by name, code or brand...') }}"
                                class="w-full bg-white/90 border border-slate-200 rounded-xl ps-9 pe-3 py-2 text-sm focus:ring-2 focus:ring-amber-100 focus:border-[#b8893b] outline-none">
                            <span class="material-symbols-outlined absolute start-2.5 top-1/2 -translate-y-1/2 text-slate-400 text-lg">search</span>
                        </div>
                        <button type="button" id="add-item" class="text-sm font-semibold text-primary flex items-center justify-center gap-1 px-3 py-2 rounded-xl hover:bg-white/70 shrink-0">
                            <span class="material-symbols-outlined text-base">add_circle</span> {{ __("Add Item") }}
                        </button>
                    </div>
                    @error('items') <p class="text-xs text-red-600 mb-2">{{ $message }}</p> @enderror
                    <div class="pos-lines-body">
                    <div class="pos-table">
                        <div class="pos-head">
                            <span>#</span>
                            <span>{{ __("Product") }}</span>
                            <span>{{ __("Quantity") }}</span>
                            <span>{{ __("Unit Price") }}</span>
                            <span class="text-end">{{ __("Line Total") }}</span>
                            <span></span>
                        </div>
                        <div id="items-body"></div>
                    </div>
                    <p id="items-empty" class="text-xs text-slate-400 text-center py-6">{{ __("No lines yet. Pick a product from the catalogue, or tap Add Item for a custom line.") }}</p>
                    </div>
                </div>

            </div>
        </div>

        {{-- Totals and the two buttons, pinned to the bottom of the screen the way the till page does it --}}
        <div class="pos-actionbar">
            <div class="pos-actionbar-inner">
                <div class="pos-actionbar-totals">
                    <div class="pos-total-row"><span>{{ __("Items") }}</span><span id="t-items">0</span></div>
                    <div class="pos-total-row"><span>{{ __("Subtotal") }}</span><span id="t-subtotal">0.00</span></div>
                    <div class="pos-total-row"><span>{{ __("Discount") }}</span><span id="t-discount">0.00</span></div>
                    <div id="vat-row" class="pos-total-row"><span>{{ __("VAT") }} (<span id="t-vat-rate">14</span>%)</span><span id="t-vat">0.00</span></div>
                    <label class="flex items-center gap-1.5 text-[11px] text-slate-500 cursor-pointer select-none">
                        <input type="checkbox" id="vat-toggle" class="rounded border-slate-300 text-[#6d4c2f] focus:ring-amber-100" @checked((float) old('vat_rate', $editing ? (float) $quotation->vat_rate : $vatDefault) > 0)>
                        {{ __("Apply VAT") }}
                    </label>
                    <div class="pos-actionbar-grand"><span>{{ __("Grand Total") }} <bdi>({{ $currency }})</bdi></span><span id="t-total">0.00</span></div>
                </div>
                <div class="pos-actionbar-buttons">
                    <a href="{{ $editing ? route('admin.quotations.show', $quotation) : route('admin.quotations.index') }}" class="text-sm text-slate-500 hover:text-primary px-3 py-2">{{ __("Cancel") }}</a>
                    <button type="submit" class="whitespace-nowrap bg-[#6d4c2f] text-white text-sm font-semibold px-5 py-2.5 rounded-xl hover:bg-[#5a3d24] transition-colors shadow-sm">
                        {{ $editing ? __("Save Changes") : __("Create Quotation") }}
                    </button>
                    @unless($editing)
                    <button type="submit" name="then" value="whatsapp" class="whitespace-nowrap bg-[#25D366] text-white text-sm font-semibold px-5 py-2.5 rounded-xl hover:bg-[#1ebe5a] transition-colors shadow-sm">
                        {{ __("Create and send on WhatsApp") }}
                    </button>
                    @endunless
                </div>
            </div>
        </div>
    </form>
</div>

@section('scripts')
<script>
const PRODUCTS = @json($productsPayload);
const CATEGORIES = @json($categories ?? []);
const BRANDS = @json($brands ?? []);
const FEATURED = @json($featured ?? []);
const INITIAL_ITEMS = @json($initialItems);
const VAT_DEFAULT = Number(@json($vatDefault));
const CURRENCY = @json($currency);
const IS_AR = @json(app()->getLocale() === 'ar');
const T = {
    allCategories: @json(__('All categories')),
    allBrands: @json(__('All brands')),
    categories: @json(__('Categories')),
    brands: @json(__('Brands')),
    featured: @json(__('Most quoted')),
    available: @json(__('available')),
    outOfStock: @json(__('Out of stock')),
    noBrands: @json(__('No brands yet. Add a brand to a product and it shows up here.')),
    noFeatured: @json(__('No quotations yet. The products you quote most will show up here.')),
    noProducts: @json(__('No products in this category yet.')),
    noResults: @json(__('Nothing matches your search.')),
    customItem: @json(__('Custom item')),
    productName: @json(__('Product name')),
    descriptionPlaceholder: @json(__('Line description, printed on the quotation (optional)')),
    specPlaceholder: @json(__('Specification (printed under the name)')),
    specification: @json(__('Specification')),
    unit: @json(__('Piece')),
    quantity: @json(__('Quantity')),
    unitPrice: @json(__('Unit Price')),
    lineTotal: @json(__('Line Total')),
    remove: @json(__('Delete line')),
};

const itemsBody = document.getElementById('items-body');
const byId = id => PRODUCTS.find(p => String(p.id) === String(id));
const fmt = n => (Number(n) || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const shortMoney = n => {
    const v = Number(n) || 0;
    return v.toLocaleString('en-US', Number.isInteger(v)
        ? { maximumFractionDigits: 0 }
        : { minimumFractionDigits: 2, maximumFractionDigits: 2 });
};
const esc = s => String(s ?? '').replace(/[&<>"']/g, ch => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]));

/* ── Lines ───────────────────────────────────────────────────────────── */

function addRow(item = {}) {
    const idx = itemsBody.children.length;
    const tr = document.createElement('div');
    tr.className = 'pos-row';
    tr.dataset.productId = item.product_id || '';
    const spec = item.specification ?? '';
    tr.innerHTML = `
        <div class="cell-num text-slate-400 font-semibold text-xs">${idx + 1}</div>
        <div class="cell-product">
            <div class="flex items-start gap-2">
                <span class="pos-thumb">
                    <img class="item-image ${item.image ? '' : 'hidden'}" src="${item.image ?? ''}" alt="">
                    <span class="material-symbols-outlined ${item.image ? 'hidden' : ''}">chair</span>
                </span>
                <div class="flex-1 min-w-0">
                    <input type="hidden" class="product-id" name="items[${idx}][product_id]" value="${item.product_id ?? ''}">
                    <input type="text" name="items[${idx}][product_name]" required maxlength="255" placeholder="${T.productName}"
                        value="${esc(item.product_name ?? '')}"
                        class="item-name w-full bg-white border border-slate-200 rounded-lg px-2 py-1 text-[13px] font-semibold">
                    <textarea name="items[${idx}][description]" rows="1" maxlength="2000" placeholder="${T.descriptionPlaceholder}"
                        class="item-desc w-full bg-white border border-slate-200 rounded-lg px-2 py-1 text-[11px] text-slate-600 resize-none overflow-hidden mt-0.5">${esc(item.description ?? '')}</textarea>
                    <button type="button" class="pos-spec-toggle spec-toggle">
                        <span class="material-symbols-outlined">notes</span> ${T.specification}
                    </button>
                    <textarea name="items[${idx}][specification]" rows="1" maxlength="1000" placeholder="${T.specPlaceholder}"
                        class="item-spec hidden w-full bg-white border border-slate-200 rounded-lg px-2 py-1 text-[11px] text-slate-600 resize-none overflow-hidden mt-0.5">${esc(spec)}</textarea>
                </div>
            </div>
        </div>
        <div class="cell-qty">
            <span class="cell-label">${T.quantity}</span>
            <div class="qty-stepper">
                <button type="button" class="qty-minus" aria-label="-">−</button>
                <input type="number" name="items[${idx}][quantity]" required min="1" step="1" value="${item.quantity ?? 1}" class="item-qty">
                <button type="button" class="qty-plus" aria-label="+">+</button>
            </div>
            <span class="qty-unit">${T.unit}</span>
        </div>
        <div class="cell-price">
            <span class="cell-label">${T.unitPrice}</span>
            <input type="number" name="items[${idx}][unit_price]" required min="0" step="0.01" value="${item.unit_price ?? ''}"
                class="item-price w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-sm text-end">
        </div>
        <div class="cell-total text-end"><span class="cell-label">${T.lineTotal}</span><span class="line-total font-bold text-slate-800 text-sm">0.00</span></div>
        <div class="cell-remove text-center">
            <button type="button" class="pos-del remove-row" aria-label="${T.remove ?? 'delete'}">
                <span class="material-symbols-outlined">delete</span>
            </button>
        </div>`;
    itemsBody.appendChild(tr);
    wireRow(tr);
    autoGrow(tr.querySelector('.item-desc'));
    recalc();
    syncEmptyState();
    markCards();
    return tr;
}

function revealSpec(tr) {
    const spec = tr.querySelector('.item-spec');
    if (!spec) return;
    spec.classList.remove('hidden');
    autoGrow(spec);
    tr.querySelector('.spec-toggle')?.classList.add('hidden');
}

function autoGrow(el, cap) {
    if (!el) return;
    const limit = cap || 22;           // a line and a half by default, more while it has focus
    el.style.height = 'auto';
    const full = el.scrollHeight;
    el.style.height = Math.min(full, limit) + 'px';
    el.style.overflowY = full > limit ? 'auto' : 'hidden';
}
const descCap = el => (document.activeElement === el ? 150 : 28);

function wireRow(tr) {
    const qty = tr.querySelector('.item-qty');
    const price = tr.querySelector('.item-price');
    const desc = tr.querySelector('.item-desc');
    const spec = tr.querySelector('.item-spec');

    tr.querySelector('.qty-minus')?.addEventListener('click', () => {
        const v = Math.max(1, (parseInt(qty.value, 10) || 1) - 1);
        qty.value = v;
        recalc();
    });
    tr.querySelector('.qty-plus')?.addEventListener('click', () => {
        qty.value = (parseInt(qty.value, 10) || 0) + 1;
        recalc();
    });
    qty?.addEventListener('input', recalc);
    price?.addEventListener('input', recalc);
    desc?.addEventListener('input', () => autoGrow(desc, descCap(desc)));
    spec?.addEventListener('input', () => autoGrow(spec, descCap(spec)));
    [desc, spec].forEach(el => {
        if (!el) return;
        el.addEventListener('focus', () => autoGrow(el, 150));
        el.addEventListener('blur', () => autoGrow(el, 28));
    });
    tr.querySelector('.spec-toggle')?.addEventListener('click', () => revealSpec(tr));
    tr.querySelector('.remove-row')?.addEventListener('click', () => {
        tr.remove();
        renumber();
        recalc();
        syncEmptyState();
        markCards();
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

function syncEmptyState() {
    document.getElementById('items-empty')?.classList.toggle('hidden', itemsBody.children.length > 0);
}

function recalc() {
    let subtotal = 0;
    let count = 0;
    [...itemsBody.children].forEach(tr => {
        const qty = parseFloat(tr.querySelector('.item-qty').value) || 0;
        const price = parseFloat(tr.querySelector('.item-price').value) || 0;
        const line = qty * price;
        tr.querySelector('.line-total').textContent = fmt(line);
        subtotal += line;
        count += qty;
    });
    const discount = Math.min(parseFloat(document.getElementById('discount')?.value) || 0, subtotal);
    const vatRate = parseFloat(document.getElementById('vat_rate')?.value) || 0;
    const taxable = Math.max(subtotal - discount, 0);
    const vat = taxable * vatRate / 100;
    const total = taxable + vat;

    document.getElementById('t-items').textContent = itemsBody.children.length;
    document.getElementById('items-count-badge').textContent = itemsBody.children.length;
    document.getElementById('t-subtotal').textContent = fmt(subtotal);
    document.getElementById('t-discount').textContent = fmt(discount);
    document.getElementById('t-vat-rate').textContent = vatRate;
    document.getElementById('t-vat').textContent = fmt(vat);
    document.getElementById('t-total').textContent = fmt(total);
}

/* Adding a product that is already on the quotation bumps its quantity instead of
   making a second line, the way a till screen behaves. */
function addProduct(product) {
    const existing = [...itemsBody.children].find(tr => String(tr.dataset.productId) === String(product.id));
    if (existing) {
        const qty = existing.querySelector('.item-qty');
        qty.value = (parseInt(qty.value, 10) || 0) + 1;
        recalc();
        flash(existing);
        return existing;
    }
    const tr = addRow({
        product_id: product.id,
        product_name: product.name,
        description: product.description || '',
        specification: product.spec || '',
        quantity: 1,
        unit_price: product.price,
        image: product.image,
    });
    flash(tr);
    return tr;
}

function flash(tr) {
    tr.classList.remove('is-flash');
    void tr.offsetWidth;
    tr.classList.add('is-flash');
    tr.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
}

/* ── Catalogue panel ─────────────────────────────────────────────────── */

const tabsBox = document.getElementById('pos-tabs');
const chipsBox = document.getElementById('pos-chips');
const cardsBox = document.getElementById('pos-cards');
const searchBox = document.getElementById('product-search');
let activeTab = 'categories';
let activeFilter = 'all';
let query = '';

function cardQuantity(id) {
    const row = [...itemsBody.children].find(tr => String(tr.dataset.productId) === String(id));
    return row ? (parseInt(row.querySelector('.item-qty').value, 10) || 0) : 0;
}

function stockLabel(p) {
    if (p.stock === null || p.stock === undefined || p.stock === '') return '';
    const n = Number(p.stock);
    if (n <= 0) return T.outOfStock;
    return `${n} ${T.available}`;
}

function currentIds() {
    if (query) {
        const q = query.toLowerCase();
        return PRODUCTS.filter(p => [p.name, p.sku, p.brand, p.category]
            .filter(Boolean).join(' ').toLowerCase().includes(q)).map(p => p.id);
    }
    if (activeTab === 'featured') return FEATURED;
    if (activeTab === 'brands') {
        if (activeFilter === 'all') return PRODUCTS.filter(p => p.brand).map(p => p.id);
        const brand = BRANDS.find(b => b.name === activeFilter);
        return brand ? brand.product_ids : [];
    }
    if (activeFilter === 'all') return PRODUCTS.map(p => p.id);
    const cat = CATEGORIES.find(c => String(c.id) === String(activeFilter));
    return cat ? cat.product_ids : [];
}

function renderTabs() {
    if (!tabsBox) return;
    const tabs = [
        { key: 'categories', icon: 'category', label: T.categories, count: CATEGORIES.length },
        { key: 'brands', icon: 'sell', label: T.brands, count: BRANDS.length },
        { key: 'featured', icon: 'star', label: T.featured, count: FEATURED.length },
    ];
    tabsBox.innerHTML = tabs.map(t => `
        <button type="button" class="pos-tab ${activeTab === t.key ? 'is-active' : ''}" data-tab="${t.key}">
            <span class="material-symbols-outlined">${t.icon}</span> ${t.label}
            ${t.count ? `<span class="pos-tab-count">${t.count}</span>` : ''}
        </button>`).join('');
}

function renderChips() {
    if (!chipsBox) return;
    let chips = [];
    if (query) {
        chipsBox.classList.add('hidden');
        return;
    }
    chipsBox.classList.remove('hidden');
    if (activeTab === 'categories') {
        chips = [{ value: 'all', label: T.allCategories, count: PRODUCTS.length }].concat(
            CATEGORIES.map(c => ({
                value: String(c.id),
                label: `${'— '.repeat(c.depth || 0)}${!IS_AR && c.name_en ? c.name_en : c.name}`,
                count: c.product_ids.length,
            }))
        );
    } else if (activeTab === 'brands') {
        chips = [{ value: 'all', label: T.allBrands, count: PRODUCTS.filter(p => p.brand).length }].concat(
            BRANDS.map(b => ({ value: b.name, label: b.name, count: b.product_ids.length }))
        );
    } else {
        chipsBox.innerHTML = '';
        chipsBox.classList.add('hidden');
        return;
    }
    chipsBox.innerHTML = chips.map(c => `
        <button type="button" class="pos-chip ${String(activeFilter) === String(c.value) ? 'is-active' : ''}" data-chip="${esc(c.value)}">
            ${esc(c.label)} <span class="pos-chip-count">${c.count}</span>
        </button>`).join('');
}

function renderCards() {
    if (!cardsBox) return;
    const ids = currentIds();
    const products = ids.map(byId).filter(Boolean);

    if (!products.length) {
        let message = T.noProducts;
        if (query) message = T.noResults;
        else if (activeTab === 'brands' && !BRANDS.length) message = T.noBrands;
        else if (activeTab === 'featured') message = T.noFeatured;
        cardsBox.innerHTML = `<p class="pos-empty" style="grid-column:1/-1">${esc(message)}</p>`;
        return;
    }

    cardsBox.innerHTML = products.map(p => {
        const inCart = cardQuantity(p.id);
        const stock = stockLabel(p);
        const low = p.stock !== null && p.stock !== undefined && p.stock !== '' && Number(p.stock) > 0 && Number(p.stock) <= 5;
        return `
        <button type="button" class="pos-card ${inCart ? 'is-in-cart' : ''}" data-add="${p.id}" title="${esc(p.name)}">
            <span class="pos-card-thumb">
                ${p.image
                    ? `<img src="${p.image}" alt="" loading="lazy" onerror="this.style.display='none'">`
                    : `<span class="material-symbols-outlined pos-card-noimg">chair</span>`}
            </span>
            <span class="pos-card-body">
                <span class="pos-card-name">${esc(p.name)}</span>
                <span class="pos-card-code" dir="ltr">${esc(p.sku || '')}</span>
                <span class="pos-card-bottom">
                    <span class="pos-card-stock ${Number(p.stock) <= 0 ? 'is-out' : (low ? 'is-low' : '')}">${esc(stock)}</span>
                    <span class="pos-card-price">${shortMoney(p.price)}</span>
                </span>
            </span>
            ${inCart ? `<span class="pos-card-count">${inCart}</span>` : ''}
        </button>`;
    }).join('');
}

function markCards() {
    if (!cardsBox) return;
    cardsBox.querySelectorAll('[data-add]').forEach(card => {
        const qty = cardQuantity(card.dataset.add);
        card.classList.toggle('is-in-cart', qty > 0);
        let badge = card.querySelector('.pos-card-count');
        if (qty > 0) {
            if (!badge) {
                badge = document.createElement('span');
                badge.className = 'pos-card-count';
                card.appendChild(badge);
            }
            badge.textContent = qty;
        } else if (badge) {
            badge.remove();
        }
    });
}

function renderPanel() {
    renderTabs();
    renderChips();
    renderCards();
}

if (tabsBox) {
    tabsBox.addEventListener('click', e => {
        const btn = e.target.closest('[data-tab]');
        if (!btn) return;
        activeTab = btn.dataset.tab;
        activeFilter = 'all';
        query = '';
        if (searchBox) searchBox.value = '';
        renderPanel();
    });
    chipsBox.addEventListener('click', e => {
        const btn = e.target.closest('[data-chip]');
        if (!btn) return;
        activeFilter = btn.dataset.chip;
        renderPanel();
    });
    cardsBox.addEventListener('click', e => {
        const card = e.target.closest('[data-add]');
        if (!card) return;
        const product = byId(card.dataset.add);
        if (product) {
            addProduct(product);
            markCards();
        }
    });
}

if (searchBox) {
    searchBox.addEventListener('input', () => {
        query = searchBox.value.trim();
        renderPanel();
    });
    // Scanning a barcode or typing a code and pressing Enter adds the first hit.
    searchBox.addEventListener('keydown', e => {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        const first = currentIds().map(byId).filter(Boolean)[0];
        if (first) {
            addProduct(first);
            markCards();
            searchBox.value = '';
            query = '';
            renderPanel();
        }
    });
}

/* ── Totals controls ─────────────────────────────────────────────────── */

document.getElementById('toggle-more')?.addEventListener('click', () => {
    document.getElementById('more-fields').classList.toggle('hidden');
});
document.getElementById('add-item')?.addEventListener('click', () => {
    addRow();
    itemsBody.lastElementChild?.querySelector('.item-name')?.focus();
});
document.getElementById('discount')?.addEventListener('input', recalc);
document.getElementById('vat_rate')?.addEventListener('input', recalc);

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
}

/* ── Issue date: dd/mm/yyyy on screen, Y-m-d on the wire ─────────────── */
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

/* ── Customer field: search the saved customers as he types ──────────── */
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
    const q = foldName(typed);
    const matches = COMPANIES.filter(c => !q || foldName(c.name).includes(q));
    const exact = typed !== '' && COMPANIES.some(c => foldName(c.name) === q);

    let html = matches.slice(0, 50).map(c => `
        <button type="button" data-cid="${c.id}" data-name="${esc(c.name)}"
            class="flex w-full items-center gap-2 px-3 py-2 text-start hover:bg-amber-50 border-b border-slate-50 last:border-0">
            <span class="material-symbols-outlined text-base text-[#b8893b]">storefront</span>
            <span class="flex-1 text-sm text-slate-700">${esc(c.name)}</span>
        </button>`).join('');

    if (typed && !exact) {
        html += `<button type="button" data-new="1"
            class="flex w-full items-center gap-2 px-3 py-2 text-start bg-amber-50/50 hover:bg-amber-50 border-t border-slate-100">
            <span class="material-symbols-outlined text-base text-[#6d4c2f]">add_circle</span>
            <span class="flex-1 text-sm text-slate-700">${COMPANY_HINTS.addNew}: <b class="font-semibold">${esc(typed)}</b></span>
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

    companyInput.addEventListener('keydown', event => {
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
    companyResults.addEventListener('mousedown', event => {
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

    document.addEventListener('click', event => {
        if (!companyResults.contains(event.target) && event.target !== companyInput) closeCompanyResults();
    });

    document.getElementById('quotation-form')?.addEventListener('submit', event => {
        if (!companyInput.value.trim()) {
            event.preventDefault();
            setCompanyHint('missing');
            companyInput.focus();
            companyInput.scrollIntoView({ block: 'center', behavior: 'smooth' });
        }
    });

    setCompanyHint(companyIdField.value ? 'saved' : (companyInput.value.trim() ? 'fresh' : 'idle'));

    // A customer added from the quick-add modal becomes the one on this quotation.
    document.addEventListener('company:added', event => {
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

/* ── Boot ────────────────────────────────────────────────────────────── */
renderPanel();
INITIAL_ITEMS.forEach(item => addRow(item));
syncEmptyState();
if (vatToggle) syncVat();
</script>
@endsection
