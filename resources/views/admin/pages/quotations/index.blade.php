@extends('admin.layouts.app')

@section('title', __('Quotations'))

@section('content')

<style>
    /* Phones: the seven-column table becomes one card per quotation. */
    @media (max-width: 767px) {
        main table thead { display: none; }
        main table, main table tbody { display: block; width: 100%; }
        main table tbody tr.month-row {
            display: block; background: #f7f1e7; border-radius: 10px; margin: 6px 0 10px; padding: 8px 12px;
        }
        main table tbody tr.month-row td { display: inline; border: 0; padding: 0 !important; font-size: 12px; }
        main table tbody tr:not(.month-row) {
            display: flex; flex-direction: column; background: #fff; border: 1px solid #eadfce; border-radius: 14px;
            padding: 10px 12px 8px; margin-bottom: 10px;
        }
        main table tbody tr:not(.month-row) td {
            display: block; border: 0; padding: 3px 0 !important; text-align: start;
        }
        main table tbody tr:not(.month-row) td::before {
            content: attr(data-label); display: block; color: #8a7a66; font-size: 10px; font-weight: 600; margin-bottom: 1px;
        }
        main table tbody tr:not(.month-row) td:last-child { border-top: 1px solid #f1e7d8; margin-top: 2px; padding-top: 6px !important; text-align: end; }
        main table tbody tr:not(.month-row) td:last-child::before { content: none; }
        main table tbody tr:not(.month-row) td:last-child .q-actions { justify-content: flex-start; flex-wrap: wrap; gap: 6px; }
        main table tbody tr:not(.month-row) td:last-child .q-actions a,
        main table tbody tr:not(.month-row) td:last-child .q-actions button {
            display: inline-flex; align-items: center; gap: 3px; padding: 5px 10px; border: 1px solid #eadfce;
            border-radius: 999px; color: #6d4c2f; font-size: 11px; font-weight: 600; background: #fdfaf4;
        }
        main table tbody tr:not(.month-row) td:last-child .q-actions .material-symbols-outlined { display: none; }
    }
</style>

<div class="px-6 md:px-10 py-8">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="font-headline-md text-headline-md text-primary">{{ __("Quotations") }}</h1>
            <p class="text-sm text-slate-500 mt-1">{{ __("Create, track and print customer quotations.") }}</p>
        </div>
        <a href="{{ route('admin.quotations.create') }}"
            class="bg-[#6d4c2f] text-white text-sm font-semibold px-4 py-2.5 rounded-lg hover:bg-[#5a3d24] transition-colors shadow-sm flex items-center gap-1.5">
            <span class="material-symbols-outlined text-base">add</span>
            {{ __("New Quotation") }}
        </a>
    </div>

    <form method="GET" class="flex flex-wrap gap-3 mb-5">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __("Search number or company...") }}"
            class="bg-white border border-slate-200 rounded-lg px-3.5 py-2 text-sm w-72 focus:ring-2 focus:ring-blue-100 focus:border-primary-container outline-none">
        <select name="status" class="bg-white border border-slate-200 rounded-lg px-3 py-2 text-sm">
            <option value="">{{ __("All statuses") }}</option>
            @foreach(\App\Models\Quotation::STATUSES as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ __($status) }}</option>
            @endforeach
        </select>
        <button class="bg-slate-800 text-white text-sm font-medium px-4 py-2 rounded-lg">{{ __("Filter") }}</button>
    </form>

    <div class="bg-surface-container-lowest rounded-xl shadow-sm border border-slate-100 overflow-hidden">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs text-slate-500 uppercase tracking-wide border-b border-slate-100 bg-slate-50/60">
                    <th class="px-5 py-3.5 font-semibold">{{ __("Number") }}</th>
                    <th class="px-5 py-3.5 font-semibold">{{ __("Company") }}</th>
                    <th class="px-5 py-3.5 font-semibold">{{ __("Issue Date") }}</th>
                    <th class="px-5 py-3.5 font-semibold">{{ __("Items") }}</th>
                    <th class="px-5 py-3.5 font-semibold">{{ __('Total') }} ({{ \App\Models\Setting::value('currency', 'ج.م') }})</th>
                    <th class="px-5 py-3.5 font-semibold">{{ __("Status") }}</th>
                    <th class="px-5 py-3.5 font-semibold text-right">{{ __("Actions") }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @php
                    $byMonth = $quotations->getCollection()->groupBy(fn ($q) => $q->issue_date->format('Y-m'));
                @endphp
                @forelse($byMonth as $monthKey => $monthRows)
                <tr class="month-row bg-[#f7f1e7]">
                    <td colspan="4" class="px-5 py-2.5 text-xs font-bold" style="color:#6d4c2f">
                        {{ $monthRows->first()->issue_date->translatedFormat('F Y') }}
                        <span class="font-normal" style="color:#8a7a66">· {{ $monthRows->count() }} {{ __('quotations') }}</span>
                    </td>
                    <td colspan="3" class="px-5 py-2.5 text-xs font-bold text-end" style="color:#6d4c2f">
                        {{ __('Total') }}: {{ number_format((float) $monthRows->sum('total'), 2) }}
                    </td>
                </tr>
                @foreach($monthRows as $quotation)
                <tr class="hover:bg-slate-50/60">
                    <td data-label="{{ __('Number') }}" class="px-5 py-3.5 font-semibold text-primary">
                        <a href="{{ route('admin.quotations.show', $quotation) }}" class="hover:underline">{{ $quotation->quotation_number }}</a>
                        @if ($quotation->is_demo)
                            <span class="ms-1 text-[10px] font-bold px-1.5 py-0.5 rounded-full" style="background:#fde68a;color:#7c2d12">{{ __('Demo') }}</span>
                        @endif
                    </td>
                    <td data-label="{{ __('Company') }}" class="px-5 py-3.5">{{ $quotation->company->name }}</td>
                    <td data-label="{{ __('Issue Date') }}" class="px-5 py-3.5 text-slate-600">{{ $quotation->issue_date->translatedFormat('j F Y') }}</td>
                    <td data-label="{{ __('Items') }}" class="px-5 py-3.5 text-slate-600">{{ $quotation->items_count }}</td>
                    <td data-label="{{ __('Total') }}" class="px-5 py-3.5 font-semibold">{{ number_format((float) $quotation->total, 2) }}</td>
                    <td data-label="{{ __('Status') }}" class="px-5 py-3.5">
                        @php
                            $badge = match($quotation->status) {
                                'accepted' => 'bg-emerald-50 text-emerald-700',
                                'sent' => 'bg-blue-50 text-blue-700',
                                'rejected' => 'bg-red-50 text-red-700',
                                default => 'bg-slate-100 text-slate-600',
                            };
                        @endphp
                        <span class="text-xs font-semibold px-2.5 py-1 rounded-full {{ $badge }}">{{ __($quotation->status) }}</span>
                    </td>
                    <td data-label="{{ __('Actions') }}" class="px-5 py-3.5">
                        <div class="q-actions flex items-center justify-end gap-1">
                            <a href="{{ route('admin.quotations.show', $quotation) }}" title="{{ __('View') }}" class="p-1.5 text-slate-400 hover:text-primary"><span class="material-symbols-outlined text-lg">visibility</span><span class="md:hidden">{{ __('View') }}</span></a>
                            <a href="{{ route('admin.quotations.print', $quotation) }}" title="{{ __('Print') }}" target="_blank" class="p-1.5 text-slate-400 hover:text-primary"><span class="material-symbols-outlined text-lg">print</span><span class="md:hidden">{{ __('Print') }}</span></a>
                            <a href="{{ route('admin.quotations.pdf', $quotation) }}" title="PDF" target="_blank" class="p-1.5 text-slate-400 hover:text-primary"><span class="material-symbols-outlined text-lg">picture_as_pdf</span><span class="md:hidden">PDF</span></a>
                            <a href="{{ route('admin.quotations.edit', $quotation) }}" title="{{ __('Edit') }}" class="p-1.5 text-slate-400 hover:text-primary"><span class="material-symbols-outlined text-lg">edit</span><span class="md:hidden">{{ __('Edit') }}</span></a>
                            <form method="POST" action="{{ route('admin.quotations.destroy', $quotation) }}" onsubmit="return confirm('Delete {{ $quotation->quotation_number }}?');">
                                @csrf @method('DELETE')
                                <button title="{{ __('Delete') }}" class="p-1.5 text-slate-400 hover:text-red-600"><span class="material-symbols-outlined text-lg">delete</span><span class="md:hidden">{{ __('Delete') }}</span></button>
                            </form>
                        </div>
                    </td>
                </tr>
                @endforeach
                @empty
                <tr>
                    <td colspan="7" class="px-5 py-12 text-center text-slate-400">
                        No quotations yet.
                        <a href="{{ route('admin.quotations.create') }}" class="text-primary font-semibold hover:underline">Create the first one</a>.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-5">{{ $quotations->links() }}</div>
</div>
@endsection
