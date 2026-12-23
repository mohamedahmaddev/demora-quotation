@extends('admin.layouts.app')

@section('title', 'النسخ الاحتياطي')

@section('content')
@php
    $card = 'background:rgba(255,255,255,.72);border:1px solid rgba(255,255,255,.9);box-shadow:0 12px 34px rgba(74,50,32,.10);backdrop-filter:blur(14px);';
    $muted = 'color:#7d6a55';
    $ink = 'color:#4a3220';
    $mb = fn ($bytes) => $bytes >= 1048576
        ? number_format($bytes / 1048576, 1).' ميجا'
        : number_format(max(0.1, $bytes / 1024), 0).' كيلو';
@endphp
<div class="px-4 sm:px-6 md:px-10 py-6 md:py-8 max-w-4xl" dir="rtl">
    <h1 class="text-xl md:text-2xl font-bold mb-1" style="{{ $ink }}">النسخ الاحتياطي</h1>
    <p class="text-sm mb-5" style="{{ $muted }}">نسخة كاملة من الموقع تنزلها على جهازك بضغطة واحدة: قاعدة البيانات والصور والملفات المرفوعة مع بعض.</p>

    <section class="rounded-2xl p-5 sm:p-6 mb-5" style="{{ $card }}">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="min-w-0">
                <div class="font-bold text-lg" style="{{ $ink }}">نسخة احتياطية كاملة</div>
                <p class="text-sm mt-1" style="{{ $muted }}">
                    قاعدة البيانات: {{ number_format($summary['tables']) }} جدول، {{ number_format($summary['rows']) }} صف &middot;
                    الملفات المرفوعة: {{ number_format($summary['files']) }} ملف ({{ $mb($summary['bytes']) }})
                </p>
            </div>
            <a href="{{ route('admin.settings.backup.download') }}"
               class="inline-flex items-center gap-2 text-sm font-bold px-5 py-3 rounded-xl text-white shrink-0"
               style="background:#6d4c2f;box-shadow:0 10px 24px -14px rgba(109,76,47,.9)">
                <span class="material-symbols-outlined text-lg">download</span>
                نزّل نسخة احتياطية الآن
            </a>
        </div>
        <p class="text-xs mt-4" style="{{ $muted }}">
            الملف بينزل على جهازك على طول ومش بيتحفظ على السيرفر، عشان مياكلش مساحة الاستضافة. احفظه في مكان آمن عندك.
        </p>
    </section>

    <div class="grid gap-4 sm:grid-cols-2">
        <section class="rounded-2xl p-5" style="{{ $card }}">
            <div class="font-bold mb-2" style="{{ $ink }}">إيه اللي جوه الملف</div>
            <ul class="text-sm space-y-1.5" style="{{ $muted }}">
                <li><span class="font-semibold" style="{{ $ink }}">database.sql</span> — كل الداتا: الشركات، المنتجات، عروض الأسعار، الإعدادات.</li>
                <li><span class="font-semibold" style="{{ $ink }}">files/public/</span> — صور المنتجات والأقسام وشعارات الشركات والشعار.</li>
                <li><span class="font-semibold" style="{{ $ink }}">manifest.json</span> — تاريخ النسخة وأرقامها.</li>
                <li><span class="font-semibold" style="{{ $ink }}">README-restore.txt</span> — خطوات الاستعادة.</li>
            </ul>
        </section>

        <section class="rounded-2xl p-5" style="{{ $card }}">
            <div class="font-bold mb-2" style="{{ $ink }}">والنسخة التلقائية؟</div>
            <p class="text-sm" style="{{ $muted }}">
                قاعدة البيانات على Neon ليها نسخ تلقائي من مزوّد الخدمة، بس بيغطي الداتا لوحدها من غير الصور والملفات، ومدة الرجوع ليه محدودة.
                الزرار ده بيكمّل عليه: بياخد الداتا والصور مع بعض في ملف واحد بتحتفظ به عندك، وممكن تعمله في أي وقت تحب.
            </p>
        </section>
    </div>

    <section class="rounded-2xl p-5 mt-4" style="{{ $card }}">
        <div class="font-bold mb-2" style="{{ $ink }}">لو احتجت ترجّع النسخة</div>
        <ol class="text-sm space-y-1.5 list-decimal pr-5" style="{{ $muted }}">
            <li>أنشئ قاعدة بيانات جديدة فاضية وحط رابطها في <span dir="ltr">DB_URL</span>.</li>
            <li>نزّل نفس إصدار الكود، وشغّل <span dir="ltr">php artisan migrate --force</span>.</li>
            <li>حمّل الداتا: <span dir="ltr">psql "$DB_URL" -f database.sql</span>.</li>
            <li>انسخ محتويات <span dir="ltr">files/public</span> إلى <span dir="ltr">storage/app/public</span>.</li>
        </ol>
    </section>
</div>
@endsection
