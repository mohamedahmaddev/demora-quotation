<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>DEMORA Quotations - Sign in</title>
    @php($ogImage = asset('images/og-demora.jpg') . '?v=20261208')
    <meta property="og:type" content="website" />
    <meta property="og:site_name" content="DEMORA Office Furniture" />
    <meta property="og:title" content="DEMORA | نظام عروض الأسعار" />
    <meta property="og:description" content="اختر المنتجات من كتالوج ديمورا، تُحسب الضريبة تلقائياً، واطبع عرض السعر أو أرسله على واتساب." />
    <meta property="og:url" content="{{ url('/') }}" />
    <meta property="og:image" content="{{ $ogImage }}" />
    <meta property="og:image:secure_url" content="{{ $ogImage }}" />
    <meta property="og:image:type" content="image/jpeg" />
    <meta property="og:image:width" content="1200" />
    <meta property="og:image:height" content="630" />
    <meta property="og:image:alt" content="DEMORA Office Furniture - نظام عروض الأسعار" />
    <meta property="og:locale" content="ar_EG" />
    <meta name="twitter:card" content="summary_large_image" />
    <meta name="twitter:title" content="DEMORA | نظام عروض الأسعار" />
    <meta name="twitter:description" content="اختر المنتجات من كتالوج ديمورا، تُحسب الضريبة تلقائياً، واطبع عرض السعر أو أرسله على واتساب." />
    <meta name="twitter:image" content="{{ $ogImage }}" />
    <link rel="icon" type="image/png" href="{{ asset('icons/web-icon.png') }}">
    <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet" />
    <style>
        body { font-family:'Inter','Cairo',sans-serif; min-height:100vh; margin:0; color:#2a1d12; background:#faf6ef;
            background-image: radial-gradient(900px 500px at 10% -5%, rgba(184,137,59,.40), transparent 60%),
                              radial-gradient(800px 600px at 100% 20%, rgba(109,76,47,.30), transparent 60%),
                              radial-gradient(700px 500px at 30% 110%, rgba(232,211,162,.6), transparent 60%);
            background-attachment: fixed; }
        .glass { background: rgba(255,255,255,.55); -webkit-backdrop-filter: blur(20px) saturate(1.3); backdrop-filter: blur(20px) saturate(1.3);
            border:1px solid rgba(255,255,255,.75); box-shadow: 0 20px 60px rgba(74,50,32,.18), inset 0 1px 0 rgba(255,255,255,.7); }
        .material-symbols-outlined { font-variation-settings:'FILL' 0,'wght' 400,'GRAD' 0,'opsz' 24; }
        input:focus { border-color:#b8893b !important; box-shadow:0 0 0 3px rgba(184,137,59,.25) !important; }
    </style>
</head>
<body class="flex items-center justify-center p-4">
    <main class="w-full max-w-md">
        <div class="flex items-center justify-center gap-2 mb-3">
            <a href="{{ route('locale.switch', 'ar') }}" class="text-xs font-bold px-2.5 py-1.5 rounded-lg {{ app()->getLocale() === 'ar' ? 'bg-[#6d4c2f] text-white' : 'text-[#6d4c2f] bg-white/70' }}">ع</a>
            <a href="{{ route('locale.switch', 'en') }}" class="text-xs font-bold px-2.5 py-1.5 rounded-lg {{ app()->getLocale() === 'en' ? 'bg-[#6d4c2f] text-white' : 'text-[#6d4c2f] bg-white/70' }}">EN</a>
        </div>
        <div class="glass rounded-3xl p-6 sm:p-10">
            <div class="text-center mb-8">
                <img src="{{ \App\Models\Setting::value('company_logo') ?: asset('images/demora-logo.png') }}" alt="DEMORA Office Furniture" class="mx-auto h-16 w-auto mb-4 object-contain" onerror="this.style.display='none'">
                <h1 class="text-2xl font-bold tracking-wide" style="color:#4a3220">DEMORA Quotations</h1>
                <p class="mt-1 text-sm" style="color:#6b5a49">{{ __("Sign in to manage products and quotations.") }}</p>
            </div>
            <form method="POST" action="{{ route('login.submit') }}" class="space-y-5">
                @csrf
                <div>
                    <label for="email" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color:#6b5a49">{{ __("Email address") }}</label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-[20px]" style="color:#a8977f">mail</span>
                        <input id="email" name="email" type="email" required autocomplete="username" value="{{ old('email') }}"
                            class="block w-full pl-10 pr-3 py-3 rounded-xl border bg-white/70" style="border-color:#dccbb3" />
                    </div>
                    @error('email')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color:#6b5a49">{{ __("Password") }}</label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-[20px]" style="color:#a8977f">lock</span>
                        <input id="password" name="password" type="password" required autocomplete="current-password"
                            class="block w-full pl-10 pr-11 py-3 rounded-xl border bg-white/70" style="border-color:#dccbb3" />
                        <button type="button" onclick="var i=document.getElementById('password');i.type=i.type==='password'?'text':'password'"
                            class="absolute right-3 top-1/2 -translate-y-1/2" style="color:#a8977f" aria-label="Show password">
                            <span class="material-symbols-outlined text-[20px]">visibility</span>
                        </button>
                    </div>
                </div>
                <label class="flex items-center gap-2 text-sm" style="color:#6b5a49">
                    <input type="checkbox" name="remember" class="rounded" style="color:#6d4c2f"> {{ __("Remember me") }}
                </label>
                <button type="submit" class="w-full py-3 rounded-xl text-white font-semibold tracking-wide shadow-lg active:scale-[.99] transition"
                    style="background:linear-gradient(135deg,#6d4c2f,#4a3220)">{{ __("Sign in") }}</button>
            </form>
            <p class="mt-8 pt-5 text-center text-xs border-t" style="color:#8c7a66;border-color:rgba(184,137,59,.25)">DEMORA Office Furniture &middot; Cairo, Egypt</p>
        </div>
    </main>
</body>
</html>
