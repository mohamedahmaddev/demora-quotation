<header class="glass sticky top-0 z-30 flex items-center justify-between gap-3 px-4 md:px-10 h-16 rounded-none border-t-0 border-x-0">
    <div class="flex items-center gap-3 min-w-0">
        <button class="md:hidden p-2 -ml-2 text-primary rounded-lg hover:bg-white/60" aria-label="Menu"
            onclick="document.body.classList.add('nav-open');document.getElementById('nav-backdrop').classList.remove('hidden')">
            <span class="material-symbols-outlined">menu</span>
        </button>
        <div class="font-semibold text-primary truncate min-w-0">@yield('title')</div>
    </div>
    <div class="flex items-center gap-2">
        <a href="{{ route('locale.switch', 'ar') }}" title="العربية"
           class="text-xs font-bold px-2.5 py-1.5 rounded-lg {{ app()->getLocale() === 'ar' ? 'bg-primary-container text-white' : 'text-primary hover:bg-white/60' }}">ع</a>
        <a href="{{ route('locale.switch', 'en') }}" title="English"
           class="text-xs font-bold px-2.5 py-1.5 rounded-lg {{ app()->getLocale() === 'en' ? 'bg-primary-container text-white' : 'text-primary hover:bg-white/60' }}">EN</a>
        <a href="{{ route('admin.quotations.create') }}"
            class="bg-primary-container text-white text-sm font-semibold px-4 py-2 rounded-xl hover:bg-primary transition-colors shadow-sm flex items-center gap-1.5 whitespace-nowrap">
            <span class="material-symbols-outlined text-base">add</span>
            <span class="hidden sm:inline">{{ __('New Quotation') }}</span>
        </a>
    </div>
</header>
