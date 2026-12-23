@extends('admin.layouts.app')

@section('title', __('Dashboard'))

@section('content')
@php
    $money = fn ($v) => number_format((float) $v, 0) . ' ' . $currency;
    $percent = fn ($v) => number_format((float) $v, 1) . '%';
    $card = 'background:rgba(255,255,255,.66);border:1px solid rgba(255,255,255,.8);border-radius:18px;box-shadow:0 10px 30px -18px rgba(109,76,47,.45);backdrop-filter:blur(14px);';
    $muted = 'color:#8a7a66';
    $ink = 'color:#3f3128';
    $barTrack = 'height:8px;border-radius:99px;background:rgba(109,76,47,.10);overflow:hidden';
    $barFill = 'height:100%;border-radius:99px;background:linear-gradient(90deg,#b8893b,#6d4c2f)';
    $maxMonth = max(1, (float) $months->max('value'));
    $maxMonthCount = max(1, (int) $months->max('count'));
    $maxStatus = max(1, (int) $statusRows->max('count'));
    $maxProduct = max(1, (float) $topProducts->max('value'));
    $maxCustomer = max(1, (float) $topCustomers->max('value'));
    $hasLists = $recentQuotations->isNotEmpty() || $expiring->isNotEmpty() || $draftList->isNotEmpty() || $lowStock->isNotEmpty();
    $statusTone = ['accepted' => '#15803d', 'sent' => '#6d4c2f', 'draft' => '#8a7a66', 'rejected' => '#b91c1c'];
@endphp

<div class="px-4 md:px-10 py-6 md:py-8 max-w-[1440px] mx-auto w-full">

    <div class="flex flex-wrap items-end justify-between gap-3 mb-5">
        <div>
            <h1 class="font-headline-md text-headline-md text-primary">{{ __('Dashboard') }}</h1>
            <p class="text-sm mt-1" style="{{ $muted }}">{{ __('What is moving in the business right now.') }}</p>
        </div>
    </div>

    {{-- Quick actions --}}
    <div class="grid grid-cols-3 gap-2 mb-5">
        <a href="{{ route('admin.quotations.create') }}" class="flex flex-col items-center justify-center gap-1 py-3 rounded-2xl text-center" style="background:#6d4c2f;color:#fff;box-shadow:0 10px 24px -16px rgba(109,76,47,.9)">
            <span class="material-symbols-outlined text-lg">add_notes</span>
            <span class="text-[11px] font-semibold leading-tight">{{ __('New quotation') }}</span>
        </a>
        <a href="{{ route('admin.companies.create') }}" class="flex flex-col items-center justify-center gap-1 py-3 rounded-2xl text-center" style="background:rgba(255,255,255,.8);color:#6d4c2f;border:1px solid rgba(109,76,47,.18)">
            <span class="material-symbols-outlined text-lg">domain_add</span>
            <span class="text-[11px] font-semibold leading-tight">{{ __('Add customer') }}</span>
        </a>
        <a href="{{ route('admin.products.create') }}" class="flex flex-col items-center justify-center gap-1 py-3 rounded-2xl text-center" style="background:rgba(255,255,255,.8);color:#6d4c2f;border:1px solid rgba(109,76,47,.18)">
            <span class="material-symbols-outlined text-lg">add_box</span>
            <span class="text-[11px] font-semibold leading-tight">{{ __('Add product') }}</span>
        </a>
    </div>

    {{-- Manual backup: the whole database plus the uploaded files, in one ZIP --}}
    <div class="flex flex-wrap items-center justify-between gap-3 p-4 mb-5" style="{{ $card }}">
        <div class="min-w-0">
            <div class="text-sm font-bold" style="{{ $ink }}">{{ __('Backup') }}</div>
            <p class="text-[11px] mt-1" style="{{ $muted }}">{{ __('Download the whole database and the uploaded files in one ZIP. The automatic backup covers the database only; this one is yours to keep.') }}</p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <a href="{{ route('admin.settings.backup.edit') }}" class="text-[11px] font-semibold px-3 py-2 rounded-xl" style="background:rgba(255,255,255,.8);color:#6d4c2f;border:1px solid rgba(109,76,47,.18)">{{ __('Details') }}</a>
            <a href="{{ route('admin.settings.backup.download') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold px-4 py-2 rounded-xl text-white" style="background:#6d4c2f">
                <span class="material-symbols-outlined text-base">download</span>
                {{ __('Download backup') }}
            </a>
        </div>
    </div>

    @if ($figures['quotes'] === 0 && $figures['products'] === 0)
        <div class="p-6 text-center" style="{{ $card }}">
            <div class="font-semibold text-lg" style="color:#4a3220">{{ __('The dashboard fills up with your first quotation') }}</div>
            <p class="text-sm mt-2" style="{{ $muted }}">{{ __('Add a customer and a product, then create a quotation. Every figure and chart here comes from real documents, so nothing is shown until you have some.') }}</p>
        </div>
    @else
        {{-- Figures --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
            <a href="{{ route('admin.quotations.index') }}" class="p-4" style="{{ $card }}">
                <div class="text-[11px] font-semibold" style="{{ $muted }}">{{ __('Quotations') }}</div>
                <div class="text-2xl font-bold mt-1" style="{{ $ink }}">{{ number_format($figures['quotes']) }}</div>
                <div class="text-[11px] mt-1" style="{{ $muted }}">{{ __('Total value') }} {{ $money($figures['quotes_value']) }}</div>
            </a>
            <a href="{{ route('admin.quotations.index', ['status' => 'accepted']) }}" class="p-4" style="{{ $card }}">
                <div class="text-[11px] font-semibold" style="{{ $muted }}">{{ __('Accepted') }}</div>
                <div class="text-2xl font-bold mt-1" style="color:#15803d">{{ number_format($figures['accepted_count']) }}</div>
                <div class="text-[11px] mt-1" style="{{ $muted }}">{{ $money($figures['accepted_value']) }}</div>
            </a>
            <div class="p-4" style="{{ $card }}">
                <div class="text-[11px] font-semibold" style="{{ $muted }}">{{ __('Conversion rate') }}</div>
                @if ($figures['conversion'] === null)
                    <div class="text-2xl font-bold mt-1" style="{{ $muted }}">—</div>
                    <div class="text-[11px] mt-1" style="{{ $muted }}">{{ __('Needs a sent quotation') }}</div>
                @else
                    <div class="text-2xl font-bold mt-1" style="{{ $ink }}">{{ $percent($figures['conversion']) }}</div>
                    <div class="text-[11px] mt-1" style="{{ $muted }}">{{ __('Accepted of what went out') }}</div>
                @endif
            </div>
            <div class="p-4" style="{{ $card }}">
                <div class="text-[11px] font-semibold" style="{{ $muted }}">{{ __('Average quotation value') }}</div>
                @if ($figures['average'] === null)
                    <div class="text-2xl font-bold mt-1" style="{{ $muted }}">—</div>
                    <div class="text-[11px] mt-1" style="{{ $muted }}">{{ __('No quotations yet') }}</div>
                @else
                    <div class="text-lg font-bold mt-1" style="{{ $ink }}">{{ $money($figures['average']) }}</div>
                    <div class="text-[11px] mt-1" style="{{ $muted }}">{{ __('Per quotation') }}</div>
                @endif
            </div>
            <a href="{{ route('admin.companies.index') }}" class="p-4" style="{{ $card }}">
                <div class="text-[11px] font-semibold" style="{{ $muted }}">{{ __('Customers') }}</div>
                <div class="text-2xl font-bold mt-1" style="{{ $ink }}">{{ number_format($figures['customers']) }}</div>
            </a>
            <a href="{{ route('admin.products.index') }}" class="p-4" style="{{ $card }}">
                <div class="text-[11px] font-semibold" style="{{ $muted }}">{{ __('Products') }}</div>
                <div class="text-2xl font-bold mt-1" style="{{ $ink }}">{{ number_format($figures['products']) }}</div>
            </a>
            <a href="{{ route('admin.analytics.index') }}" class="p-4 col-span-2" style="{{ $card }}">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-[11px] font-semibold" style="{{ $muted }}">{{ __('Analytics') }}</div>
                        <div class="text-sm font-semibold mt-1" style="{{ $ink }}">{{ __('Sales by month, category and customer') }}</div>
                    </div>
                    <span class="material-symbols-outlined text-primary">insights</span>
                </div>
            </a>
        </div>

        {{-- Charts --}}
        @if ($hasMonthData || $statusRows->isNotEmpty() || $topProducts->isNotEmpty() || $topCustomers->isNotEmpty())
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-3 mb-4">

                @if ($hasMonthData)
                    <div class="p-4" style="{{ $card }}">
                        <div class="flex items-baseline justify-between mb-3">
                            <h2 class="text-sm font-bold" style="{{ $ink }}">{{ __('Quotations over the last 6 months') }}</h2>
                            <span class="text-[11px]" style="{{ $muted }}">{{ $money($months->sum('value')) }}</span>
                        </div>
                        <div class="space-y-2.5">
                            @foreach ($months as $month)
                                <div>
                                    <div class="flex items-center justify-between text-[11px] mb-1">
                                        <span style="color:#6d4c2f;font-weight:600">{{ $month['short'] }}</span>
                                        <span style="{{ $muted }}">
                                            {{ number_format($month['count']) }} {{ __('quotation') }}
                                            @if ($month['value'] > 0)
                                                · {{ $money($month['value']) }}
                                            @endif
                                        </span>
                                    </div>
                                    <div style="{{ $barTrack }}">
                                        <div style="{{ $barFill }};width:{{ $month['value'] > 0 ? max(3, round(($month['value'] / $maxMonth) * 100)) : 0 }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($statusRows->isNotEmpty())
                    <div class="p-4" style="{{ $card }}">
                        <h2 class="text-sm font-bold mb-3" style="{{ $ink }}">{{ __('Where the quotations stand') }}</h2>
                        <div class="space-y-2.5">
                            @foreach ($statusRows as $row)
                                <div>
                                    <div class="flex items-center justify-between text-[11px] mb-1">
                                        <span style="color:{{ $statusTone[$row['status']] ?? '#6d4c2f' }};font-weight:600">{{ $row['label'] }}</span>
                                        <span style="{{ $muted }}">{{ number_format($row['count']) }} · {{ $money($row['value']) }}</span>
                                    </div>
                                    <div style="{{ $barTrack }}">
                                        <div style="height:100%;border-radius:99px;background:{{ $statusTone[$row['status']] ?? '#6d4c2f' }};width:{{ max(3, round(($row['count'] / $maxStatus) * 100)) }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($topProducts->isNotEmpty())
                    <div class="p-4" style="{{ $card }}">
                        <h2 class="text-sm font-bold mb-3" style="{{ $ink }}">{{ __('Best-selling products by value') }}</h2>
                        <div class="space-y-2.5">
                            @foreach ($topProducts as $product)
                                <div>
                                    <div class="flex items-center justify-between text-[11px] mb-1 gap-2">
                                        <span class="truncate" style="{{ $ink }};font-weight:600">{{ $product->name }}</span>
                                        <span class="shrink-0" style="{{ $muted }}">{{ $money($product->value) }}</span>
                                    </div>
                                    <div style="{{ $barTrack }}">
                                        <div style="{{ $barFill }};width:{{ max(3, round(((float) $product->value / $maxProduct) * 100)) }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($topCustomers->isNotEmpty())
                    <div class="p-4" style="{{ $card }}">
                        <h2 class="text-sm font-bold mb-3" style="{{ $ink }}">{{ __('Top customers by value') }}</h2>
                        <div class="space-y-2.5">
                            @foreach ($topCustomers as $customer)
                                <div>
                                    <div class="flex items-center justify-between text-[11px] mb-1 gap-2">
                                        <span class="truncate" style="{{ $ink }};font-weight:600">{{ $customer['name'] }}</span>
                                        <span class="shrink-0" style="{{ $muted }}">{{ $money($customer['value']) }}</span>
                                    </div>
                                    <div style="{{ $barTrack }}">
                                        <div style="{{ $barFill }};width:{{ max(3, round(($customer['value'] / $maxCustomer) * 100)) }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @endif

        {{-- Lists a seller acts on --}}
        @if ($hasLists)
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-3">

                @if ($expiring->isNotEmpty())
                    <div class="p-4" style="{{ $card }}">
                        <div class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5 mb-3">
                            <h2 class="text-sm font-bold" style="{{ $ink }}">{{ __('Expiring soon') }}</h2>
                            <span class="text-[11px] whitespace-nowrap" style="{{ $muted }}">· {{ __('within 7 days') }}</span>
                        </div>
                        <div class="space-y-2">
                            @foreach ($expiring as $q)
                                <a href="{{ route('admin.quotations.show', $q) }}" class="flex items-center justify-between gap-2 rounded-xl px-3 py-2" style="background:rgba(184,137,59,.10);border:1px solid rgba(184,137,59,.25)">
                                    <div class="min-w-0">
                                        <div class="text-xs font-semibold truncate" style="{{ $ink }}">{{ $q->company?->name ?: $q->quotation_number }}</div>
                                        <div class="text-[11px]" style="{{ $muted }}">{{ $q->quotation_number }} · {{ $money($q->total) }}</div>
                                    </div>
                                    <span class="shrink-0 text-[11px] font-bold px-2 py-1 rounded-lg" style="background:#6d4c2f;color:#fff">
                                        {{ $q->days_left === 0 ? __('Today') : $q->days_left . ' ' . __('days left') }}
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($draftList->isNotEmpty())
                    <div class="p-4" style="{{ $card }}">
                        <div class="flex items-center justify-between mb-3">
                            <h2 class="text-sm font-bold" style="{{ $ink }}">{{ __('Drafts not sent yet') }}</h2>
                            <a href="{{ route('admin.quotations.index', ['status' => 'draft']) }}" class="text-[11px] font-semibold" style="color:#6d4c2f">{{ __('All') }}</a>
                        </div>
                        <div class="space-y-2">
                            @foreach ($draftList as $q)
                                <a href="{{ route('admin.quotations.show', $q) }}" class="flex items-center justify-between gap-2 rounded-xl px-3 py-2" style="background:rgba(255,255,255,.7);border:1px solid rgba(109,76,47,.12)">
                                    <div class="min-w-0">
                                        <div class="text-xs font-semibold truncate" style="{{ $ink }}">{{ $q->company?->name ?: $q->quotation_number }}</div>
                                        <div class="text-[11px]" style="{{ $muted }}">{{ $q->quotation_number }} · {{ $q->issue_date?->translatedFormat('j F Y') }}</div>
                                    </div>
                                    <span class="shrink-0 text-[11px]" style="{{ $muted }}">{{ $money($q->total) }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($lowStock->isNotEmpty())
                    <div class="p-4" style="{{ $card }}">
                        <div class="flex items-center justify-between mb-3">
                            <h2 class="text-sm font-bold" style="{{ $ink }}">{{ __('Products running low') }}</h2>
                            <a href="{{ route('admin.products.index') }}" class="text-[11px] font-semibold" style="color:#6d4c2f">{{ __('All') }}</a>
                        </div>
                        <div class="space-y-2">
                            @foreach ($lowStock as $product)
                                <a href="{{ route('admin.products.show', $product) }}" class="flex items-center justify-between gap-2 rounded-xl px-3 py-2" style="background:rgba(255,255,255,.7);border:1px solid rgba(109,76,47,.12)">
                                    <div class="min-w-0">
                                        <div class="text-xs font-semibold truncate" style="{{ $ink }}">{{ $product->name }}</div>
                                        <div class="text-[11px]" style="{{ $muted }}">{{ $product->sku }}</div>
                                    </div>
                                    <span class="shrink-0 text-[11px] font-bold px-2 py-1 rounded-lg" style="background:{{ $product->stock_quantity > 0 ? 'rgba(184,137,59,.18)' : 'rgba(185,28,28,.12)' }};color:{{ $product->stock_quantity > 0 ? '#6d4c2f' : '#b91c1c' }}">
                                        {{ $product->stock_quantity > 0 ? $product->stock_quantity . ' ' . __('left') : __('Out of stock') }}
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($recentQuotations->isNotEmpty())
                    <div class="p-4" style="{{ $card }}">
                        <div class="flex items-center justify-between mb-3">
                            <h2 class="text-sm font-bold" style="{{ $ink }}">{{ __('Latest quotations') }}</h2>
                            <a href="{{ route('admin.quotations.index') }}" class="text-[11px] font-semibold" style="color:#6d4c2f">{{ __('All') }}</a>
                        </div>
                        <div class="space-y-2">
                            @foreach ($recentQuotations as $q)
                                <a href="{{ route('admin.quotations.show', $q) }}" class="flex items-center justify-between gap-2 rounded-xl px-3 py-2" style="background:rgba(255,255,255,.7);border:1px solid rgba(109,76,47,.12)">
                                    <div class="min-w-0">
                                        <div class="text-xs font-semibold truncate" style="{{ $ink }}">{{ $q->company?->name ?: $q->quotation_number }}</div>
                                        <div class="text-[11px]" style="{{ $muted }}">{{ $q->quotation_number }} · {{ $q->issue_date?->translatedFormat('j F Y') }}</div>
                                    </div>
                                    <div class="shrink-0 text-end">
                                        <div class="text-[11px] font-semibold" style="{{ $ink }}">{{ $money($q->total) }}</div>
                                        <div class="text-[10px]" style="color:{{ $statusTone[$q->status] ?? '#8a7a66' }}">{{ __(ucfirst($q->status)) }}</div>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @endif
    @endif
</div>
@endsection
