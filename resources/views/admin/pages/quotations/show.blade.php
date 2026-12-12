@extends('admin.layouts.app')

@section('title', $quotation->quotation_number)

@section('content')
<div class="px-6 md:px-10 py-8 max-w-5xl">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="font-headline-md text-headline-md text-primary">{{ $quotation->quotation_number }}</h1>
    @if ($quotation->is_demo)
        <div class="mb-3 rounded-xl px-4 py-2 text-sm font-bold" style="background:#fde68a;color:#7c2d12;border:1px solid #d97706">
            {{ __('Demo data: this quotation is a sample, not a real offer.') }}
        </div>
    @endif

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
            <button type="button" id="wa-share" data-pdf="{{ route('admin.quotations.pdf', $quotation) }}" data-name="{{ $quotation->quotation_number }}.pdf"
                data-text="{{ __('DEMORA quotation :number', ['number' => $quotation->quotation_number]) }}{{ in_array($quotation->status, ['sent','accepted']) ? ' - '.$quotation->publicUrl() : '' }}"
                data-busy="{{ __('Preparing PDF...') }}" data-fallback="{{ __('PDF downloaded. WhatsApp Web is open: choose the customer and attach the file.') }}" data-failed="{{ __('Could not prepare the PDF. Try again.') }}"
                class="bg-[#25D366] text-white text-sm font-semibold px-4 py-2.5 rounded-lg hover:bg-[#1ebe5a] flex items-center gap-1.5 {{ session('wa_ready') ? 'ring-4 ring-[#25D366]/40 animate-pulse' : '' }}">
                <svg viewBox="0 0 24 24" class="w-4 h-4 fill-current"><path d="M12.04 2a9.9 9.9 0 0 0-8.4 15.1L2 22l5-1.6A9.9 9.9 0 1 0 12.04 2Zm5.8 14c-.25.7-1.4 1.3-1.95 1.35-.5.05-1.1.07-1.75-.12-.4-.13-.9-.3-1.6-.6-2.8-1.2-4.6-4-4.75-4.2-.14-.2-1.1-1.5-1.1-2.8s.7-2 .95-2.25c.25-.27.55-.33.73-.33h.52c.17 0 .4-.06.6.45.25.6.85 2.1.92 2.25.07.15.12.33.02.52-.1.2-.15.33-.3.5-.15.18-.3.38-.45.5-.15.15-.3.3-.13.6.17.3.77 1.27 1.65 2.05 1.13 1 2.1 1.3 2.4 1.45.3.15.47.12.65-.07.17-.2.75-.87.95-1.17.2-.3.4-.25.67-.15.27.1 1.72.8 2.02.95.3.15.5.22.57.35.07.12.07.72-.18 1.4Z"/></svg>
                {{ __('Send on WhatsApp') }}
            </button>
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

    @if(session('wa_ready'))
    <div class="mb-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-sm text-emerald-800">{{ __('The quotation is saved. Tap "Send on WhatsApp" to attach the PDF and pick the customer.') }}</div>
    @endif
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
                        @if($item->description)
                            <div class="text-xs text-slate-600 mt-0.5">{!! nl2br(e($item->description)) !!}</div>
                        @endif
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
<div id="wa-toast" class="hidden fixed bottom-4 inset-x-4 md:inset-x-auto md:right-6 md:w-96 z-50 bg-slate-900 text-white text-sm rounded-xl px-4 py-3 shadow-lg"></div>
<script>
(function () {
    var b = document.getElementById('wa-share'); if (!b) return;
    var toast = document.getElementById('wa-toast');
    function say(m) { toast.textContent = m; toast.classList.remove('hidden'); setTimeout(function(){ toast.classList.add('hidden'); }, 7000); }
    b.addEventListener('click', async function () {
        var label = b.innerHTML; b.disabled = true; b.textContent = b.dataset.busy;
        var probe = new File([''], 'a.pdf', { type: 'application/pdf' });
        var canFiles = !!(navigator.canShare && navigator.canShare({ files: [probe] }));
        var win = canFiles ? null : window.open('about:blank', '_blank');
        try {
            var r = await fetch(b.dataset.pdf, { credentials: 'same-origin' });
            if (!r.ok) throw new Error('pdf');
            var blob = await r.blob();
            var file = new File([blob], b.dataset.name, { type: 'application/pdf' });
            if (canFiles) {
                try { await navigator.share({ files: [file], text: b.dataset.text }); }
                catch (e) { if (e.name !== 'AbortError') throw e; }
            } else {
                var a = document.createElement('a');
                a.href = URL.createObjectURL(blob); a.download = b.dataset.name;
                document.body.appendChild(a); a.click(); a.remove();
                if (win) { win.location.href = 'https://web.whatsapp.com/'; say(b.dataset.fallback); }
                else { say(b.dataset.fallback + ' (web.whatsapp.com)'); }
            }
        } catch (e) { if (win) win.close(); say(b.dataset.failed); }
        b.disabled = false; b.innerHTML = label;
    });
})();
</script>
@endsection
