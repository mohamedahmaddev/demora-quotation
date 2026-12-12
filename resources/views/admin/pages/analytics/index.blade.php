@extends('admin.layouts.app')

@section('title', __('Analytics'))

@section('content')
@php
    $currency = \App\Models\Setting::value('currency', 'ج.م');
    $money = fn ($v) => number_format((float) $v, 0) . ' ' . $currency;
    $card = 'background:rgba(255,255,255,.62);border:1px solid rgba(255,255,255,.75);border-radius:18px;box-shadow:0 10px 30px -18px rgba(109,76,47,.45);backdrop-filter:blur(14px);';
    $th = 'padding:10px 12px;font-size:12px;color:#8a7a66;text-align:inherit;font-weight:600;border-bottom:1px solid rgba(109,76,47,.12);white-space:nowrap;';
    $td = 'padding:10px 12px;font-size:13px;color:#3f3128;border-bottom:1px solid rgba(109,76,47,.07);';
    $hasSales = $current['quotes'] > 0;
    // A percentage needs a previous period to compare against; with no baseline the
    // badge is hidden instead of being shown as growth that does not exist.
    $badge = function ($d) {
        if ($d === null) {
            return null;
        }
        if ($d >= 0) {
            return ['▲ ' . number_format($d, 1) . '%', '#15803d', 'rgba(21,128,61,.10)'];
        }
        return ['▼ ' . number_format(abs($d), 1) . '%', '#b91c1c', 'rgba(185,28,28,.10)'];
    };
    $maxProductQty = max(1, (float) $topProducts->max('qty'));
    $maxCategoryRevenue = max(1, (float) $topCategories->max('revenue'));
    $maxTrend = max(1, (float) $months->max('amount'));
    $statusLabels = ['draft' => __('Draft'), 'sent' => __('Sent'), 'accepted' => __('Accepted'), 'rejected' => __('Rejected')];
@endphp

<div class="px-4 md:px-10 py-8">
    <div class="flex flex-wrap items-end justify-between gap-3 mb-6">
        <div>
            <h1 class="font-headline-md text-headline-md text-primary">{{ __('Analytics') }}</h1>
            <p class="text-sm text-slate-500 mt-1">{{ __('Sales figures count accepted quotations only.') }}</p>
        </div>
        <div class="text-xs" style="color:#8a7a66">
            {{ $from->translatedFormat('d M Y') }} — {{ $to->translatedFormat('d M Y') }}
        </div>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-xl px-4 py-3 text-sm" style="background:rgba(21,128,61,.08);color:#15803d;border:1px solid rgba(21,128,61,.2)">
            {{ session('status') }}
        </div>
    @endif

    @if ($demoCounts['quotations'] > 0)
        <div class="mb-4 rounded-xl px-4 py-3 text-sm font-bold" style="background:#fde68a;color:#7c2d12;border:1px solid #d97706">
            {{ __('Demo data: the figures below include sample records, not real sales.') }}
        </div>
    @endif

    {{-- Demo catalogue: the numbers on this page come from these rows, never from the code --}}
    <div class="flex flex-wrap items-center gap-3 mb-6 p-4" style="{{ $card }}">
        <div class="text-xs leading-relaxed" style="color:#6d4c2f">
            <span class="font-semibold">{{ __('Demo data') }}</span>
            <span class="block" style="color:#8a7a66">
                {{ __(':q of the :total quotations in this period are marked as demo, out of :p products and :c companies loaded.', ['q' => $demoInRange, 'total' => $totalInRange, 'p' => $demoCounts['products'], 'c' => $demoCounts['companies']]) }}
            </span>
        </div>
        <div class="flex flex-wrap gap-2 ms-auto">
            <form method="POST" action="{{ route('admin.demo-data.seed') }}">
                @csrf
                <button type="submit" class="text-sm font-semibold px-4 py-2 rounded-xl" style="background:#6d4c2f;color:#fff">
                    {{ __('Load demo data') }}
                </button>
            </form>
            <form method="POST" action="{{ route('admin.demo-data.clear') }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="text-sm font-semibold px-4 py-2 rounded-xl" style="background:rgba(186,26,26,.08);color:#ba1a1a;border:1px solid rgba(186,26,26,.2)">
                    {{ __('Clear demo data') }}
                </button>
            </form>
        </div>
    </div>

    <form method="GET" class="flex flex-wrap gap-3 mb-6 p-4" style="{{ $card }}">
        <label class="text-xs font-semibold" style="color:#6d4c2f">
            {{ __('From') }}
            <input type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="block mt-1 rounded-lg px-3 py-2 text-sm" style="border:1px solid #dccbb3;background:rgba(255,255,255,.9)">
                <span class="block mt-1 text-[11px]" style="color:#8a7a66">{{ $from->translatedFormat('j F Y') }}</span>
        </label>
        <label class="text-xs font-semibold" style="color:#6d4c2f">
            {{ __('To') }}
            <input type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="block mt-1 rounded-lg px-3 py-2 text-sm" style="border:1px solid #dccbb3;background:rgba(255,255,255,.9)">
                <span class="block mt-1 text-[11px]" style="color:#8a7a66">{{ $to->translatedFormat('j F Y') }}</span>
        </label>
        <label class="text-xs font-semibold" style="color:#6d4c2f">
            {{ __('Category') }}
            <select name="category" class="block mt-1 rounded-lg px-3 py-2 text-sm" style="border:1px solid #dccbb3;background:rgba(255,255,255,.9)">
                <option value="">{{ __('All') }}</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((int) $filters['category'] === $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-xs font-semibold" style="color:#6d4c2f">
            {{ __('Wood type') }}
            <select name="wood" class="block mt-1 rounded-lg px-3 py-2 text-sm" style="border:1px solid #dccbb3;background:rgba(255,255,255,.9)">
                <option value="">{{ __('All') }}</option>
                @foreach ($woodOptions as $wood)
                    <option value="{{ $wood }}" @selected($filters['wood'] === $wood)>{{ $wood }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-xs font-semibold" style="color:#6d4c2f">
            {{ __('Company') }}
            <select name="company" class="block mt-1 rounded-lg px-3 py-2 text-sm" style="border:1px solid #dccbb3;background:rgba(255,255,255,.9)">
                <option value="">{{ __('All') }}</option>
                @foreach ($companies as $company)
                    <option value="{{ $company->id }}" @selected((int) $filters['company'] === $company->id)>{{ $company->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-xs font-semibold" style="color:#6d4c2f">
            {{ __('Brand') }}
            <select name="brand" class="block mt-1 rounded-lg px-3 py-2 text-sm" style="border:1px solid #dccbb3;background:rgba(255,255,255,.9)">
                <option value="">{{ __('All') }}</option>
                @foreach ($brandOptions as $brand)
                    <option value="{{ $brand }}" @selected($filters['brand'] === $brand)>{{ $brand }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-xs font-semibold" style="color:#6d4c2f">
            {{ __('Product') }}
            <select name="product" class="block mt-1 rounded-lg px-3 py-2 text-sm" style="border:1px solid #dccbb3;background:rgba(255,255,255,.9)">
                <option value="">{{ __('All') }}</option>
                @foreach ($productOptions as $product)
                    <option value="{{ $product->id }}" @selected((int) $filters['product'] === $product->id)>{{ $product->name }}</option>
                @endforeach
            </select>
        </label>
        <button class="self-end text-sm font-semibold px-4 py-2 rounded-lg text-white" style="background:#6d4c2f">{{ __('Apply') }}</button>
        <a href="{{ route('admin.analytics.index') }}" class="self-end text-sm px-3 py-2 rounded-lg" style="color:#6d4c2f;border:1px solid #dccbb3">{{ __('Reset') }}</a>
    </form>

    @php
        $kpis = [
            [__('Accepted sales'), $money($current['revenue']), $deltaRevenue, $money($previous['revenue'])],
            [__('Units sold'), number_format($current['qty']), $deltaQty, number_format($previous['qty'])],
            [__('Accepted quotations'), number_format($current['quotes']), $deltaQuotes, number_format($previous['quotes'])],
            [__('Average quotation'), $money($current['average']), $deltaAverage, $money($previous['average'])],
        ];
    @endphp

    @if (! $hasSales)
        <div class="p-8 mb-6 text-center" style="{{ $card }}">
            <div class="text-lg font-bold" style="color:#4a3220">{{ __('No accepted quotations yet') }}</div>
            <p class="text-sm mt-2" style="color:#8a7a66">{{ __('Mark a quotation as accepted and its sales appear here.') }}</p>
            <a href="{{ route('admin.quotations.index') }}" class="inline-block mt-4 text-sm font-semibold px-4 py-2 rounded-lg text-white" style="background:#6d4c2f">{{ __('Quotations') }}</a>
        </div>
    @else
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        @foreach ($kpis as [$label, $value, $change, $before])
            @php $mark = $badge($change); @endphp
            <div class="p-4" style="{{ $card }}">
                <div class="text-xs font-semibold" style="color:#8a7a66">{{ $label }}</div>
                <div class="text-2xl font-bold mt-2" style="color:#4a3220">{{ $value }}</div>
                <div class="flex items-center gap-2 mt-2">
                    @if ($mark)
                        <span class="text-[11px] font-bold px-2 py-0.5 rounded-full" style="color:{{ $mark[1] }};background:{{ $mark[2] }}">{{ $mark[0] }}</span>
                        <span class="text-[11px]" style="color:#a08f7b">{{ __('vs') }} {{ $before }}</span>
                    @else
                        <span class="text-[11px]" style="color:#a08f7b">{{ __('No comparison period yet') }}</span>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    <div class="p-4 mb-6" style="{{ $card }}">
        <div class="text-sm font-bold mb-3" style="color:#4a3220">{{ __('Quotation pipeline in this period') }}</div>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            @foreach ($statusLabels as $key => $label)
                @php $row = $statuses->get($key); @endphp
                <div class="rounded-xl p-3" style="background:rgba(255,255,255,.6);border:1px solid rgba(109,76,47,.10)">
                    <div class="text-xs font-semibold" style="color:#8a7a66">{{ $label }}</div>
                    <div class="text-xl font-bold" style="color:#4a3220">{{ number_format((int) ($row->n ?? 0)) }}</div>
                    <div class="text-[11px]" style="color:#a08f7b">{{ $money($row->amount ?? 0) }}</div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="grid lg:grid-cols-3 gap-6 mb-6">
        <div class="lg:col-span-2 p-4 overflow-x-auto" style="{{ $card }}">
            <div class="text-sm font-bold mb-3" style="color:#4a3220">{{ __('Best-selling products') }}</div>
            <table class="w-full">
                <thead>
                    <tr>
                        <th style="{{ $th }}">{{ __('Product') }}</th>
                        <th style="{{ $th }}">{{ __('Category') }}</th>
                        <th style="{{ $th }}">{{ __('Units') }}</th>
                        <th style="{{ $th }}">{{ __('Revenue') }}</th>
                        <th style="{{ $th }}">{{ __('Share') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($topProducts as $row)
                        <tr>
                            <td style="{{ $td }}">
                                <div class="font-semibold">{{ $row->name }}</div>
                                <div class="text-[11px]" style="color:#a08f7b">{{ $row->name_en ?: $row->sku }}</div>
                            </td>
                            <td style="{{ $td }}">{{ $row->category ?: '—' }}</td>
                            <td style="{{ $td }} font-bold">{{ number_format((int) $row->qty) }}</td>
                            <td style="{{ $td }}">{{ $money($row->revenue) }}</td>
                            <td style="{{ $td }} w-28">
                                <div style="height:6px;border-radius:99px;background:rgba(109,76,47,.12)">
                                    <div style="height:6px;border-radius:99px;width:{{ max(3, round(((float) $row->qty / $maxProductQty) * 100)) }}%;background:linear-gradient(90deg,#b8893b,#6d4c2f)"></div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" style="{{ $td }}">{{ __('No accepted quotations in this period yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4" style="{{ $card }}">
            <div class="text-sm font-bold mb-3" style="color:#4a3220">{{ __('Accepted sales by month') }}</div>
            <div class="flex items-end justify-between gap-2" style="height:150px">
                @foreach ($months as $month)
                    <div class="flex-1 flex flex-col items-center justify-end h-full">
                        <div class="text-[10px] font-semibold" style="color:#8a7a66">{{ $month['amount'] > 0 ? number_format($month['amount'] / 1000, 0) . 'k' : '' }}</div>
                        <div style="width:100%;border-radius:8px 8px 0 0;background:linear-gradient(180deg,#c49a5c,#6d4c2f);height:{{ max(2, round(($month['amount'] / $maxTrend) * 110)) }}px"></div>
                        <div class="text-[10px] mt-1 text-center" style="color:#a08f7b">{{ $month['label'] }}</div>
                    </div>
                @endforeach
            </div>
            <p class="text-[11px] mt-2" style="color:#a08f7b">{{ __('Thousands of :currency', ['currency' => $currency]) }}</p>
        </div>
    </div>

    <div class="grid lg:grid-cols-2 gap-6 mb-6">
        <div class="p-4" style="{{ $card }}">
            <div class="text-sm font-bold mb-3" style="color:#4a3220">{{ __('Sales by category') }}</div>
            <table class="w-full">
                <thead><tr><th style="{{ $th }}">{{ __('Category') }}</th><th style="{{ $th }}">{{ __('Units') }}</th><th style="{{ $th }}">{{ __('Revenue') }}</th></tr></thead>
                <tbody>
                    @forelse ($topCategories as $row)
                        <tr>
                            <td style="{{ $td }}">
                                <div class="font-semibold">{{ $row->name }}</div>
                                <div class="mt-1" style="height:5px;border-radius:99px;background:rgba(109,76,47,.10)">
                                    <div style="height:5px;border-radius:99px;width:{{ max(3, round(((float) $row->revenue / $maxCategoryRevenue) * 100)) }}%;background:#b8893b"></div>
                                </div>
                            </td>
                            <td style="{{ $td }}">{{ number_format((int) $row->qty) }}</td>
                            <td style="{{ $td }}">{{ $money($row->revenue) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" style="{{ $td }}">—</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4" style="{{ $card }}">
            <div class="text-sm font-bold mb-3" style="color:#4a3220">{{ __('Best-selling chair types') }}</div>
            <table class="w-full">
                <thead><tr><th style="{{ $th }}">{{ __('Chair type') }}</th><th style="{{ $th }}">{{ __('Units') }}</th><th style="{{ $th }}">{{ __('Revenue') }}</th></tr></thead>
                <tbody>
                    @forelse ($chairTypes as $row)
                        <tr>
                            <td style="{{ $td }}">
                                <div class="font-semibold">{{ $row->name }}</div>
                                <div class="text-[11px]" style="color:#a08f7b">{{ $row->name_en }}</div>
                            </td>
                            <td style="{{ $td }} font-bold">{{ number_format((int) $row->qty) }}</td>
                            <td style="{{ $td }}">{{ $money($row->revenue) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" style="{{ $td }}">{{ __('No chair sales in this period.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="grid lg:grid-cols-2 gap-6 mb-6">
        <div class="p-4" style="{{ $card }}">
            <div class="text-sm font-bold mb-3" style="color:#4a3220">{{ __('Sales by wood type') }}</div>
            <table class="w-full">
                <thead><tr><th style="{{ $th }}">{{ __('Wood type') }}</th><th style="{{ $th }}">{{ __('Units') }}</th><th style="{{ $th }}">{{ __('Revenue') }}</th></tr></thead>
                <tbody>
                    @forelse ($woodTypes as $row)
                        <tr>
                            <td style="{{ $td }} font-semibold">{{ $row->name }}</td>
                            <td style="{{ $td }}">{{ number_format((int) $row->qty) }}</td>
                            <td style="{{ $td }}">{{ $money($row->revenue) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" style="{{ $td }}">—</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4" style="{{ $card }}">
            <div class="text-sm font-bold mb-3" style="color:#4a3220">{{ __('Top customers') }}</div>
            <table class="w-full">
                <thead><tr><th style="{{ $th }}">{{ __('Company') }}</th><th style="{{ $th }}">{{ __('Quotations') }}</th><th style="{{ $th }}">{{ __('Revenue') }}</th></tr></thead>
                <tbody>
                    @forelse ($topCompanies as $row)
                        <tr>
                            <td style="{{ $td }} font-semibold">{{ $row->name }}</td>
                            <td style="{{ $td }}">{{ number_format((int) $row->quotes) }}</td>
                            <td style="{{ $td }}">{{ $money($row->revenue) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" style="{{ $td }}">—</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="grid lg:grid-cols-2 gap-6 mb-6">
        <div class="p-4" style="{{ $card }}">
            <div class="text-sm font-bold mb-3" style="color:#4a3220">{{ __('Best-selling brands') }}</div>
            <table class="w-full">
                <thead><tr><th style="{{ $th }}">{{ __('Brand') }}</th><th style="{{ $th }}">{{ __('Units') }}</th><th style="{{ $th }}">{{ __('Revenue') }}</th></tr></thead>
                <tbody>
                    @forelse ($topBrands as $row)
                        <tr>
                            <td style="{{ $td }} font-semibold">{{ $row->name }}</td>
                            <td style="{{ $td }}">{{ number_format((int) $row->qty) }}</td>
                            <td style="{{ $td }}">{{ $money($row->revenue) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" style="{{ $td }}">—</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4" style="{{ $card }}">
            <div class="text-sm font-bold mb-3" style="color:#4a3220">{{ __('Which section each wood type goes into most') }}</div>
            <table class="w-full">
                <thead><tr><th style="{{ $th }}">{{ __('Wood type') }}</th><th style="{{ $th }}">{{ __('Top section') }}</th><th style="{{ $th }}">{{ __('Units') }}</th></tr></thead>
                <tbody>
                    @forelse ($woodSections as $wood => $row)
                        <tr>
                            <td style="{{ $td }} font-semibold">{{ $wood }}</td>
                            <td style="{{ $td }}">{{ $row->section }}</td>
                            <td style="{{ $td }}">{{ number_format((int) $row->qty) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" style="{{ $td }}">—</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="p-4 mb-6" style="{{ $card }}">
        <div class="text-sm font-bold mb-3" style="color:#4a3220">{{ __('Top accepted quotations') }}</div>
        <table class="w-full">
            <thead><tr><th style="{{ $th }}">{{ __('Quotation') }}</th><th style="{{ $th }}">{{ __('Company') }}</th><th style="{{ $th }}">{{ __('Date') }}</th><th style="{{ $th }}">{{ __('Total') }}</th></tr></thead>
            <tbody>
                @forelse ($topQuotations as $row)
                    <tr>
                        <td style="{{ $td }} font-semibold">{{ $row->quotation_number }}</td>
                        <td style="{{ $td }}">{{ $row->company }}</td>
                        <td style="{{ $td }}">{{ \Illuminate\Support\Carbon::parse($row->issue_date)->translatedFormat('d M Y') }}</td>
                        <td style="{{ $td }} font-bold">{{ $money($row->total) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" style="{{ $td }}">—</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="p-4" style="{{ $card }}">
        <div class="text-sm font-bold mb-3" style="color:#4a3220">{{ __('Low stock') }}</div>
        <table class="w-full">
            <thead><tr><th style="{{ $th }}">{{ __('Product') }}</th><th style="{{ $th }}">{{ __('SKU') }}</th><th style="{{ $th }}">{{ __('In stock') }}</th></tr></thead>
            <tbody>
                @forelse ($lowStock as $product)
                    <tr>
                        <td style="{{ $td }}">{{ $product->name }} <span class="text-[11px]" style="color:#a08f7b">{{ $product->name_en }}</span></td>
                        <td style="{{ $td }}">{{ $product->sku }}</td>
                        <td style="{{ $td }} font-bold" style="color:{{ $product->stock_quantity === 0 ? '#b91c1c' : '#b45309' }}">{{ number_format((int) $product->stock_quantity) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" style="{{ $td }}">{{ __('Every product is above the low-stock threshold.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @endif
</div>
@endsection
