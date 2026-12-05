@extends('admin.layouts.app')

@section('title', __('Dashboard'))

@section('content')
    <div class="p-6 md:p-10 max-w-[1440px] mx-auto w-full flex flex-col gap-8 flex-grow">
        <div class="border-b border-outline-variant pb-6">
            <h2 class="font-headline-lg text-headline-lg md:font-display-lg md:text-display-lg text-on-surface mb-2 tracking-tight">{{ __("Dashboard") }}</h2>
            <p class="font-body-md text-body-md text-on-surface-variant max-w-2xl">{{ __("Overview of the DEMORA catalog and quotations.") }}</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <a href="{{ route('admin.quotations.index') }}" class="bg-surface-container-lowest p-5 rounded-xl shadow-sm border border-outline-variant hover:border-primary/50 transition-colors">
                <div class="flex items-start justify-between">
                    <div>
                        <span class="font-label-md text-label-md uppercase tracking-wider text-on-surface-variant">{{ __("Quotations") }}</span>
                        <div class="font-headline-lg text-headline-lg font-bold text-on-surface mt-1">{{ $quotationCount }}</div>
                    </div>
                    <div class="p-2.5 rounded bg-surface-container text-primary"><span class="material-symbols-outlined text-xl">request_quote</span></div>
                </div>
            </a>
            <a href="{{ route('admin.products.index') }}" class="bg-surface-container-lowest p-5 rounded-xl shadow-sm border border-outline-variant hover:border-primary/50 transition-colors">
                <div class="flex items-start justify-between">
                    <div>
                        <span class="font-label-md text-label-md uppercase tracking-wider text-on-surface-variant">{{ __("Products") }}</span>
                        <div class="font-headline-lg text-headline-lg font-bold text-on-surface mt-1">{{ $productCount }}</div>
                    </div>
                    <div class="p-2.5 rounded bg-surface-container text-primary"><span class="material-symbols-outlined text-xl">chair</span></div>
                </div>
            </a>
            <a href="{{ route('admin.companies.index') }}" class="bg-surface-container-lowest p-5 rounded-xl shadow-sm border border-outline-variant hover:border-primary/50 transition-colors">
                <div class="flex items-start justify-between">
                    <div>
                        <span class="font-label-md text-label-md uppercase tracking-wider text-on-surface-variant">{{ __("Companies") }}</span>
                        <div class="font-headline-lg text-headline-lg font-bold text-on-surface mt-1">{{ $companyCount }}</div>
                    </div>
                    <div class="p-2.5 rounded bg-surface-container text-primary"><span class="material-symbols-outlined text-xl">business</span></div>
                </div>
            </a>
            <a href="{{ route('admin.categories.index') }}" class="bg-surface-container-lowest p-5 rounded-xl shadow-sm border border-outline-variant hover:border-primary/50 transition-colors">
                <div class="flex items-start justify-between">
                    <div>
                        <span class="font-label-md text-label-md uppercase tracking-wider text-on-surface-variant">{{ __("Categories") }}</span>
                        <div class="font-headline-lg text-headline-lg font-bold text-on-surface mt-1">{{ $categoryCount }}</div>
                    </div>
                    <div class="p-2.5 rounded bg-surface-container text-primary"><span class="material-symbols-outlined text-xl">category</span></div>
                </div>
            </a>
        </div>

        <div class="flex items-center justify-between">
            <h3 class="font-title-lg text-title-lg text-on-surface">{{ __("Recent Quotations") }}</h3>
            <a href="{{ route('admin.quotations.create') }}" class="inline-flex items-center gap-2 rounded-DEFAULT bg-primary-container px-4 py-2 text-sm font-semibold text-on-primary"><span class="material-symbols-outlined text-base">add</span>{{ __("New Quotation") }}</a>
        </div>

        <div class="bg-surface-container-lowest border border-outline-variant rounded-lg overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="border-b border-outline-variant bg-surface-container-low">
                        <th class="py-3 px-4 font-label-md text-label-md uppercase tracking-wider text-on-surface-variant">{{ __("Number") }}</th>
                        <th class="py-3 px-4 font-label-md text-label-md uppercase tracking-wider text-on-surface-variant">{{ __("Company") }}</th>
                        <th class="py-3 px-4 font-label-md text-label-md uppercase tracking-wider text-on-surface-variant">{{ __("Date") }}</th>
                        <th class="py-3 px-4 font-label-md text-label-md uppercase tracking-wider text-on-surface-variant">{{ __("Total") }}</th>
                        <th class="py-3 px-4"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentQuotations as $quotation)
                        <tr class="border-b border-outline-variant/50 hover:bg-surface-container-low/50 transition-colors">
                            <td class="py-3 px-4 font-mono text-sm text-on-surface whitespace-nowrap">{{ $quotation->quotation_number }}</td>
                            <td class="py-3 px-4 text-on-surface">{{ $quotation->company?->name }}</td>
                            <td class="py-3 px-4 text-on-surface-variant whitespace-nowrap"><span class="md:hidden">{{ $quotation->created_at->translatedFormat('d/m/Y') }}</span><span class="hidden md:inline">{{ $quotation->created_at->translatedFormat('j F Y') }}</span></td>
                            <td class="py-3 px-4 text-on-surface">{{ number_format((float) $quotation->total, 2) }} ج.م</td>
                            <td class="py-3 px-4 text-right"><a href="{{ route('admin.quotations.show', $quotation) }}" class="text-primary text-sm font-semibold hover:underline">{{ __("View") }}</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-10 px-4 text-center text-on-surface-variant">No quotations yet. <a href="{{ route('admin.quotations.create') }}" class="text-primary font-semibold">Create the first one</a>.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
