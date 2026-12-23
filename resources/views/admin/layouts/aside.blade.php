@php
    $item = fn ($pattern) => request()->routeIs($pattern)
        ? 'flex items-center gap-3 px-4 py-3 rounded-xl bg-white/70 text-primary font-semibold shadow-sm border border-white/80'
        : 'flex items-center gap-3 px-4 py-3 rounded-xl text-slate-600 hover:bg-white/50 hover:text-primary font-medium transition-colors';
    $links = [
        ['admin.dashboard', 'admin.dashboard', 'dashboard', __('Dashboard')],
        ['admin.analytics.*', 'admin.analytics.index', 'insights', __('Analytics')],
        ['admin.quotations.*', 'admin.quotations.index', 'request_quote', __('Quotations')],
        ['admin.products.*', 'admin.products.index', 'chair', __('Products')],
        ['admin.categories.*', 'admin.categories.index', 'category', __('Categories')],
        ['admin.companies.*', 'admin.companies.index', 'business', __('Companies')],
        ['admin.settings.profile.*', 'admin.settings.profile.edit', 'account_circle', __('Profile & Logo')],
        ['admin.settings.site.*', 'admin.settings.site.edit', 'tune', __('Site settings')],
        ['admin.settings.backup.*', 'admin.settings.backup.edit', 'backup', __('Backup')],
        ['admin.settings.terms.*', 'admin.settings.terms.edit', 'gavel', __('Terms & Conditions')],
    ];
@endphp
<aside id="sidebar" class="glass fixed left-0 top-0 h-screen w-64 z-40 flex flex-col rounded-none md:rounded-r-3xl border-l-0">
    <div class="px-6 py-6 flex items-center gap-3 border-b border-amber-900/10">
        <img src="{{ \App\Models\Setting::value('company_logo') ?: asset('images/demora-logo.png') }}" alt="DEMORA" class="h-10 w-auto max-w-[72px] object-contain" onerror="this.style.display='none'">
        <div>
            <div class="text-lg font-bold text-primary leading-tight tracking-wide">DEMORA</div>
            <div class="text-[11px] uppercase tracking-widest text-secondary font-semibold">Office Furniture</div>
        </div>
        <button class="md:hidden ml-auto p-1 text-slate-500" onclick="document.body.classList.remove('nav-open');document.getElementById('nav-backdrop').classList.add('hidden')">
            <span class="material-symbols-outlined">close</span>
        </button>
    </div>
    <nav class="flex-1 overflow-y-auto px-3 py-5 space-y-1.5">
        @foreach ($links as [$pattern, $route, $icon, $label])
            <a class="{{ $item($pattern) }}" href="{{ route($route) }}">
                <span class="material-symbols-outlined">{{ $icon }}</span>
                <span class="text-sm">{{ $label }}</span>
            </a>
        @endforeach
    </nav>
    <div class="px-4 py-4 border-t border-amber-900/10 flex items-center gap-3">
        <a href="{{ route('admin.settings.profile.edit') }}" class="w-9 h-9 rounded-full overflow-hidden bg-primary-container text-white flex items-center justify-center font-bold text-sm shrink-0">
            @if (auth()->user()->avatar)
                <img src="{{ auth()->user()->avatar }}" alt="" class="w-full h-full object-cover">
            @else
                {{ strtoupper(mb_substr(auth()->user()->name ?? 'D', 0, 1)) }}
            @endif
        </a>
        <div class="min-w-0 flex-1">
            <div class="text-sm font-semibold text-slate-800 truncate">{{ auth()->user()->name ?? '' }}</div>
            <div class="text-xs text-slate-500 truncate">{{ auth()->user()->email ?? '' }}</div>
        </div>
        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit" title="Sign out" class="p-2 rounded-lg text-slate-500 hover:bg-white/60 hover:text-primary">
                <span class="material-symbols-outlined">logout</span>
            </button>
        </form>
    </div>
</aside>
