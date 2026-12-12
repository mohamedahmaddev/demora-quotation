@php
    $cur = \App\Models\Setting::value('currency', 'ج.م');
    $isAr = app()->getLocale() === 'ar';
@endphp
<header class="glass sticky top-0 z-30 flex items-center justify-between gap-2 px-3 md:px-10 h-16 rounded-none border-t-0 border-x-0">
    <div class="flex items-center gap-2 min-w-0 flex-1">
        <button class="md:hidden p-2 -ms-1 text-primary rounded-lg hover:bg-white/60 shrink-0" aria-label="Menu"
            onclick="document.body.classList.add('nav-open');document.getElementById('nav-backdrop').classList.remove('hidden')">
            <span class="material-symbols-outlined">menu</span>
        </button>
        <button id="nav-collapse" type="button" aria-controls="sidebar" aria-expanded="true"
            aria-label="{{ __('Show or hide the sidebar') }}" title="{{ __('Show or hide the sidebar') }}"
            class="hidden md:inline-flex items-center justify-center p-2 -ms-1 rounded-lg text-primary hover:bg-white/60 shrink-0">
            <span class="material-symbols-outlined nav-icon-open">menu_open</span>
            <span class="material-symbols-outlined nav-icon-collapsed">menu</span>
        </button>
        <div class="hidden md:block font-semibold text-primary truncate min-w-0 text-sm md:text-base">@yield('title')</div>
    </div>
    <div class="flex items-center gap-1.5 shrink-0">
        <a href="{{ route('locale.switch', $isAr ? 'en' : 'ar') }}"
           class="text-[11px] md:text-xs font-bold px-2.5 py-1.5 rounded-lg text-primary hover:bg-white/60 whitespace-nowrap">{{ $isAr ? 'EN' : 'عربي' }}</a>
        <span class="hidden md:inline-block text-[11px] md:text-xs font-bold px-2.5 py-1.5 rounded-lg text-primary whitespace-nowrap" style="background:rgba(109,76,47,.10)">{{ $cur }}</span>
        <a href="{{ route('admin.quotations.create') }}" aria-label="{{ __('New Quotation') }}" title="{{ __('New Quotation') }}"
            class="bg-primary-container text-white text-sm font-semibold p-2 md:px-4 md:py-2 rounded-xl hover:bg-primary transition-colors shadow-sm flex items-center gap-1.5 whitespace-nowrap">
            <span class="material-symbols-outlined text-base">add</span>
            <span class="hidden lg:inline">{{ __('New Quotation') }}</span>
        </a>
    </div>
</header>
