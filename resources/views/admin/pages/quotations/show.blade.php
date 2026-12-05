@extends('admin.layouts.app')

@section('title', $quotation->quotation_number)

@section('content')
<div class="px-6 md:px-10 py-8 max-w-5xl">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="font-headline-md text-headline-md text-primary">{{ $quotation->quotation_number }}</h1>
                @php
                    $badge = match($quotation->status) {
                        'accepted' => 'bg-emerald-50 text-emerald-700',
                        'sent' => 'bg-blue-50 text-blue-700',
                        'rejected' => 'bg-red-50 text-red-700',
                        default => 'bg-slate-100 text-slate-600',
                    };
                    $statusLabel = [
                        'accepted' => __('Accepted'),
                        'sent' => __('Sent'),
                        'rejected' => __('Rejected'),
                        'draft' => __('Draft'),
                        'expired' => __('Expired'),
                    ][$quotation->status] ?? $quotation->status;
                @endphp
                <span class="text-xs font-semibold px-2.5 py-1 rounded-full {{ $badge }}">{{ $statusLabel }}</span>
            </div>
            <p class="text-sm text-slate-500 mt-1">
                {{ $quotation->company->name }} &middot; {{ __('Issued') }} {{ $quotation->issue_date->translatedFormat('d M Y') }} &middot; {{ __('Valid') }} {{ $quotation->validity_days }} {{ __('days') }} ({{ __('until') }} {{ $quotation->valid_until->translatedFormat('d M Y') }})
            </p>
        </div>
    
    <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.quotations.print', $quotation) }}" target="_blank"
                class="bg-white border border-slate-200 text-slate-700 text-sm font-semibold px-4 py-2.5 rounded-lg hover:bg-slate-50 flex items-center gap-1.5">
                <span class="material-symbols-outlined text-base">print</span> {{ __('Print') }}
            </a>
            <a href="{{ route('admin.quotations.pdf', $quotation) }}" target="_blank"
                class="bg-[#6d4c2f] text-white text-sm font-semibold px-4 py-2.5 rounded-lg hover:bg-[#5a3d24] flex items-center gap-1.5">
                <span class="material-symbols-outlined text-base">picture_as_pdf</span> PDF
            </a>
            <a href="{{ route('admin.quotations.word', $quotation) }}"
                class="bg-[#8a6a45] text-white text-sm font-semibold px-4 py-2.5 rounded-lg hover:bg-[#6d4c2f] flex items-center gap-1.5">
                <span class="material-symbols-outlined text-base">description</span> {{ __('Word') }}
            </a>
            <a href="{{ route('admin.quotations.powerpoint', $quotation) }}"
                class="bg-[#a9762f] text-white text-sm font-semibold px-4 py-2.5 rounded-lg hover:bg-[#8a6227] flex items-center gap-1.5">
                <span class="material-symbols-outlined text-base">slideshow</span> {{ __('PowerPoint') }}
            </a>
            <a href="{{ route('admin.quotations.edit', $quotation) }}"
                class="bg-[#6d4c2f] text-white text-sm font-semibold px-4 py-2.5 rounded-lg hover:bg-[#5a3d24] flex items-center gap-1.5">
                <span class="material-symbols-outlined text-base">edit</span> {{ __('Edit') }}
            </a>
        </div>
    </div>

    <div class="mb-6 p-4 rounded-xl bg-white border border-slate-200">
        <div class="text-xs font-semibold text-slate-500 mb-2">{{ __('Public link for the customer') }}</div>
        <div class="flex flex-wrap items-center gap-2">
            <input id="public-link" readonly value="{{ $quotation->publicUrl() }}"
                class="flex-1 min-w-0 basis-full md:basis-auto bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-xs text-slate-700" dir="ltr">
            <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('public-link').value); this.textContent='{{ __('Copied') }}'"
                class="bg-[#6d4c2f] text-white text-xs font-semibold px-3 py-2 rounded-lg">{{ __('Copy link') }}</button>
            <a href="{{ $quotation->publicUrl() }}" target="_blank"
                class="bg-white border border-slate-200 text-slate-700 text-xs font-semibold px-3 py-2 rounded-lg">{{ __('Open') }}</a>
        </div>
    </div>

    <div class="bg-surface-container-lowest rounded-xl shadow-sm border border-slate-100 overflow-x-auto mb-6">
        <table class="w-full text-sm min-w-[640px]">
            <thead>
                <tr class="text-left text-xs text-slate-500 uppercase tracking-wide border-b border-slate-100 bg-slate-50/60">
                    <th class="px-5 py-3.5 font-semibold w-10">#</th>
                    <th class="px-5 py-3.5 font-semibold w-16">{{ __("Image") }}</th>
                    <th class="px-5 py-3.5 font-semibold">{{ __("Product") }}</th>
                    <th class="px-5 py-3.5 font-semibold w-20 text-center">{{ __("Qty") }}</th>
                    <th class="px-5 py-3.5 font-semibold w-28 text-right">{{ __("Unit Price") }}</th>
                    <th class="px-5 py-3.5 font-semibold w-32 text-right">{{ __("Line Total") }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($quotation->items as $i => $item)
                <tr>
                    <td class="px-5 py-3.5 text-slate-400 font-semibold">{{ $i + 1 }}</td>
                    <td class="px-5 py-3.5">
                        @if($item->displayImagePath())
                            <img src="{{ asset('storage/'.$item->displayImagePath()) }}" onerror="var h=this.parentElement;h.innerHTML='<div class=&quot;w-14 h-14 rounded-lg bg-slate-50 border border-slate-100 flex flex-col items-center justify-center gap-0.5 text-[#b8893b]/70&quot;><span class=&quot;material-symbols-outlined text-base leading-none&quot;>chair</span><span class=&quot;text-[8px] leading-none&quot;>{{ __('No photo') }}</span></div>';" class="w-12 h-12 rounded-lg object-cover border border-slate-100">
                        @else
                            <div class="w-14 h-14 rounded-lg bg-slate-50 border border-slate-100 flex flex-col items-center justify-center gap-0.5 text-[#b8893b]/70"><span class="material-symbols-outlined text-base leading-none">chair</span><span class="text-[8px] leading-none">{{ __("No photo") }}</span></div>
                        @endif
                    </td>
                    <td class="px-5 py-3.5">
                        <div class="font-semibold text-slate-800">{{ $item->product_name }}</div>
                        @if($item->specification)
                            <div class="text-xs text-slate-500 mt-0.5">{!! nl2br(e($item->specification)) !!}</div>
                        @endif
                    </td>
                    <td class="px-5 py-3.5 text-center">{{ $item->quantity }}</td>
                    <td class="px-5 py-3.5 text-right">{{ number_format((float) $item->unit_price, 2) }}</td>
                    <td class="px-5 py-3.5 text-right font-semibold">{{ number_format((float) $item->line_total, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <div class="px-5 py-4 border-t border-slate-100 flex flex-col items-end gap-1 text-sm">
            <div class="flex justify-between w-72"><span class="text-slate-500">{{ __("Subtotal") }}</span><span class="font-semibold">{{ number_format((float) $quotation->subtotal, 2) }}</span></div>
            <div class="flex justify-between w-72"><span class="text-slate-500">{{ __("Discount") }}</span><span class="font-semibold">{{ number_format((float) $quotation->discount, 2) }}</span></div>
            <div class="flex justify-between w-72"><span class="text-slate-500">{{ __("VAT") }} ({{ (float) $quotation->vat_rate }}%)</span><span class="font-semibold">{{ number_format((float) $quotation->vat_amount, 2) }}</span></div>
            <div class="flex justify-between w-72 border-t border-slate-200 pt-2 mt-1"><span class="font-bold">{{ __('Grand Total') }} ({{ $quotation->currency === 'EGP' ? 'ج.م' : $quotation->currency }})</span><span class="font-bold text-primary">{{ number_format((float) $quotation->total, 2) }}</span></div>
        </div>
    </div>

    @if($quotation->notes)
        <div class="bg-slate-50 border border-slate-100 rounded-xl px-5 py-4 text-sm text-slate-600 mb-6">
            <span class="font-semibold text-slate-700">Internal notes:</span> {{ $quotation->notes }}
        </div>
    @endif

    <a href="{{ route('admin.quotations.index') }}" class="text-sm text-slate-500 hover:text-primary">&larr; All quotations</a>
</div>
@endsection
