<!DOCTYPE html>

<html class="light" lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>DEMORA Quotations - @yield('title') </title>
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
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500&family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css" />

    <link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect" />

    <link rel="icon" type="image/png" href="{{ asset('icons/web-icon.png') }}">

    @include('admin.layouts.style')
    
    @include('admin.layouts.scripts')
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body class="text-on-background min-h-screen antialiased selection:bg-amber-100">
    {{-- The sidebar can be folded away to give the screen its full width; the
         choice is remembered so it does not spring back on the next page. --}}
    <script>
        try { if (localStorage.getItem('demora-nav') === 'collapsed') document.body.classList.add('nav-collapsed'); } catch (e) {}
    </script>
    @include('admin.layouts.aside')
    <div id="nav-backdrop" class="fixed inset-0 z-30 bg-black/30 backdrop-blur-sm hidden md:hidden" onclick="document.body.classList.remove('nav-open');this.classList.add('hidden')"></div>

    {{-- The sidebar sits on the inline start: right in Arabic, left in English. --}}
    <main class="{{ app()->getLocale() === 'ar' ? 'md:me-64' : 'md:ms-64' }} flex flex-col min-h-screen min-w-0">
        @include('admin.layouts.header')

        @yield('content')
        @yield('scripts')
    </main>

    <script>
        document.getElementById('nav-collapse')?.addEventListener('click', function () {
            const collapsed = document.body.classList.toggle('nav-collapsed');
            try { localStorage.setItem('demora-nav', collapsed ? 'collapsed' : 'open'); } catch (e) {}
            this.setAttribute('aria-expanded', String(!collapsed));
        });
    </script>
</body>

</html>
