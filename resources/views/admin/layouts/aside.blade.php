@php
    $groups = [
        ['label' => __('Overview'), 'links' => [
            ['admin.dashboard', 'admin.dashboard', 'dashboard', __('Dashboard')],
            ['admin.analytics.*', 'admin.analytics.index', 'insights', __('Analytics')],
        ]],
        ['label' => __('Catalog'), 'links' => [
            ['admin.quotations.*', 'admin.quotations.index', 'request_quote', __('Quotations')],
            ['admin.products.*', 'admin.products.index', 'chair', __('Products')],
            ['admin.categories.*', 'admin.categories.index', 'category', __('Categories')],
            ['admin.companies.*', 'admin.companies.index', 'business', __('Companies')],
        ]],
        ['label' => __('Settings'), 'links' => [
            ['admin.settings.profile.*', 'admin.settings.profile.edit', 'account_circle', __('Profile & Logo')],
            ['admin.settings.site.*', 'admin.settings.site.edit', 'tune', __('Site settings')],
            ['admin.settings.backup.*', 'admin.settings.backup.edit', 'backup', __('Backup')],
            ['admin.settings.terms.*', 'admin.settings.terms.edit', 'gavel', __('Terms & Conditions')],
        ]],
    ];
@endphp
<aside id="sidebar" class="glass fixed left-0 top-0 h-screen w-64 z-40 flex flex-col rounded-none md:rounded-r-3xl border-l-0">
    <div class="px-4 pt-4 pb-3 flex items-center gap-3">
        <span class="grid place-items-center w-11 h-11 rounded-xl bg-white/80 border border-amber-900/10 shrink-0">
            <img src="{{ \App\Models\Setting::value('company_logo') ?: asset('images/demora-logo.png') }}" alt="DEMORA" class="h-8 w-auto max-w-[44px] object-contain" onerror="this.style.display='none'">
        </span>
        <div class="min-w-0">
            <div class="text-base font-bold text-primary leading-tight tracking-wide">DEMORA</div>
            <div class="text-[10px] uppercase tracking-[.18em] text-secondary font-semibold">Office Furniture</div>
        </div>
        <button class="md:hidden ms-auto p-1.5 rounded-lg text-slate-500 hover:bg-white/70" onclick="document.body.classList.remove('nav-open');document.getElementById('nav-backdrop').classList.add('hidden')">
            <span class="material-symbols-outlined">close</span>
        </button>
    </div>

    <nav class="flex-1 overflow-y-auto px-2.5 pb-4">
        @foreach ($groups as $group)
            <div class="px-2.5 {{ $loop->first ? 'pt-0.5' : 'pt-3.5' }} pb-1.5 text-[10px] font-bold uppercase tracking-[.14em] text-slate-400">{{ $group['label'] }}</div>
            <div class="space-y-0.5">
                @foreach ($group['links'] as [$pattern, $route, $icon, $label])
                    @php $isActive = request()->routeIs($pattern); @endphp
                    <a href="{{ route($route) }}"
                       class="group flex items-center gap-3 rounded-xl px-2.5 py-1.5 text-[13px] transition-colors {{ $isActive ? 'bg-primary text-white font-semibold shadow-[0_8px_18px_-10px_rgba(74,50,32,.9)]' : 'text-slate-600 font-medium hover:bg-white/70 hover:text-primary' }}">
                        <span class="grid place-items-center w-7 h-7 rounded-lg shrink-0 transition-colors {{ $isActive ? 'bg-white/15 text-white' : 'bg-amber-900/5 text-slate-500 group-hover:bg-amber-900/10 group-hover:text-primary' }}">
                            <span class="material-symbols-outlined text-[18px]">{{ $icon }}</span>
                        </span>
                        <span class="truncate">{{ $label }}</span>
                    </a>
                @endforeach
            </div>
        @endforeach
    </nav>

    <div class="mx-3 mb-3 rounded-xl bg-white/60 border border-white/80 px-3 py-2.5 flex items-center gap-3">
        <a href="{{ route('admin.settings.profile.edit') }}" class="w-9 h-9 rounded-full overflow-hidden bg-primary-container text-white flex items-center justify-center font-bold text-sm shrink-0">
            @if (auth()->user()->avatar)
                <img src="{{ auth()->user()->avatar }}" alt="" class="w-full h-full object-cover">
            @else
                {{ strtoupper(mb_substr(auth()->user()->name ?? 'D', 0, 1)) }}
            @endif
        </a>
        <div class="min-w-0 flex-1">
            <div class="text-[13px] font-semibold text-slate-800 truncate leading-tight">{{ auth()->user()->name ?? '' }}</div>
            <div class="text-[11px] text-slate-500 truncate">{{ auth()->user()->email ?? '' }}</div>
        </div>
        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit" title="{{ __('Sign out') }}" class="p-1.5 rounded-lg text-slate-500 hover:bg-white hover:text-primary transition-colors">
                <span class="material-symbols-outlined text-[18px]">logout</span>
            </button>
        </form>
    </div>
</aside>
