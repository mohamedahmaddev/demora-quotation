@extends('admin.layouts.app')

@section('title', 'إعدادات الموقع')

@section('content')
<div class="px-4 sm:px-6 md:px-10 py-6 md:py-8 max-w-4xl" dir="rtl">
    <h1 class="text-xl md:text-2xl font-bold mb-1" style="color:#4a3220">إعدادات الموقع</h1>
    <p class="text-sm mb-5" style="color:#7d6a55">بيانات الشركة التي تظهر على العروض والفواتير، والعملة والضريبة، وتصميم عرض السعر.</p>

    @if(session('success'))
        <div class="mb-5 rounded-xl px-4 py-3 text-sm" style="background:rgba(184,137,59,.14);color:#5a3d24;border:1px solid rgba(184,137,59,.35)">{{ session('success') }}</div>
    @endif

    <form method="POST" action="{{ route('admin.settings.site.update') }}" class="space-y-5">
        @csrf @method('PUT')

        <section class="rounded-2xl p-4 sm:p-6" style="background:rgba(255,255,255,.72);border:1px solid rgba(255,255,255,.9);box-shadow:0 12px 34px rgba(74,50,32,.10);backdrop-filter:blur(14px)">
            <h2 class="font-bold mb-4" style="color:#4a3220">بيانات الشركة</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block text-sm">
                    <span class="block mb-1" style="color:#6b5a49">اسم الشركة (بالإنجليزية)</span>
                    <input name="company_name" value="{{ old('company_name', $settings['company_name']) }}" required
                        class="w-full rounded-xl px-3 py-2.5 border" style="border-color:#dccbb3;background:rgba(255,255,255,.85)">
                    @error('company_name')<span class="text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm">
                    <span class="block mb-1" style="color:#6b5a49">اسم الشركة (بالعربية)</span>
                    <input name="company_name_ar" value="{{ old('company_name_ar', $settings['company_name_ar']) }}"
                        class="w-full rounded-xl px-3 py-2.5 border" style="border-color:#dccbb3;background:rgba(255,255,255,.85)">
                    @error('company_name_ar')<span class="text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm">
                    <span class="block mb-1" style="color:#6b5a49">أرقام الهاتف</span>
                    <input name="company_phone" value="{{ old('company_phone', $settings['company_phone']) }}" dir="ltr"
                        class="w-full rounded-xl px-3 py-2.5 border" style="border-color:#dccbb3;background:rgba(255,255,255,.85)">
                </label>
                <label class="block text-sm">
                    <span class="block mb-1" style="color:#6b5a49">البريد الإلكتروني</span>
                    <input name="company_email" type="email" value="{{ old('company_email', $settings['company_email']) }}" dir="ltr"
                        class="w-full rounded-xl px-3 py-2.5 border" style="border-color:#dccbb3;background:rgba(255,255,255,.85)">
                    @error('company_email')<span class="text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm sm:col-span-2">
                    <span class="block mb-1" style="color:#6b5a49">العنوان</span>
                    <input name="company_address" value="{{ old('company_address', $settings['company_address']) }}"
                        class="w-full rounded-xl px-3 py-2.5 border" style="border-color:#dccbb3;background:rgba(255,255,255,.85)">
                </label>
            </div>
        </section>

        <section class="rounded-2xl p-4 sm:p-6" style="background:rgba(255,255,255,.72);border:1px solid rgba(255,255,255,.9);box-shadow:0 12px 34px rgba(74,50,32,.10);backdrop-filter:blur(14px)">
            <h2 class="font-bold mb-4" style="color:#4a3220">العملة والضريبة والصلاحية</h2>
            <div class="grid gap-4 sm:grid-cols-3">
                <label class="block text-sm">
                    <span class="block mb-1" style="color:#6b5a49">رمز العملة</span>
                    <input name="currency" value="{{ old('currency', $settings['currency']) }}" required
                        class="w-full rounded-xl px-3 py-2.5 border" style="border-color:#dccbb3;background:rgba(255,255,255,.85)">
                    @error('currency')<span class="text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm">
                    <span class="block mb-1" style="color:#6b5a49">نسبة الضريبة %</span>
                    <input name="vat_rate" type="number" step="0.01" min="0" max="100" value="{{ old('vat_rate', $settings['vat_rate']) }}" required
                        class="w-full rounded-xl px-3 py-2.5 border" style="border-color:#dccbb3;background:rgba(255,255,255,.85)">
                    @error('vat_rate')<span class="text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm">
                    <span class="block mb-1" style="color:#6b5a49">صلاحية العرض (أيام)</span>
                    <input name="validity_days" type="number" min="1" max="365" value="{{ old('validity_days', $settings['validity_days']) }}" required
                        class="w-full rounded-xl px-3 py-2.5 border" style="border-color:#dccbb3;background:rgba(255,255,255,.85)">
                    @error('validity_days')<span class="text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
            </div>
        </section>

        <section class="rounded-2xl p-4 sm:p-6" style="background:rgba(255,255,255,.72);border:1px solid rgba(255,255,255,.9);box-shadow:0 12px 34px rgba(74,50,32,.10);backdrop-filter:blur(14px)">
            <h2 class="font-bold mb-1" style="color:#4a3220">تصميم عرض السعر</h2>
            <p class="text-xs mb-4" style="color:#8a7a66">اختر الشكل الذي يظهر به عرض السعر عند الطباعة والتصدير PDF.</p>
            <div class="grid gap-3 sm:grid-cols-3">
                @foreach($designs as $key => $label)
                <label class="cursor-pointer rounded-xl p-3 border-2 transition" style="border-color:{{ old('quotation_design', $settings['quotation_design']) === $key ? '#b8893b' : '#e6d9c3' }};background:rgba(255,255,255,.9)">
                    <input type="radio" name="quotation_design" value="{{ $key }}" class="sr-only" {{ old('quotation_design', $settings['quotation_design']) === $key ? 'checked' : '' }}>
                    <div class="mb-2 rounded-lg overflow-hidden" style="border:1px solid #e6d9c3;height:84px;background:#fff">
                        @if($key === 'classic')
                            <div style="height:6px;background:#c49a5c"></div>
                            <div style="height:6px;background:#6d4c2f"></div>
                            <div style="margin:8px;border-radius:8px;background:#6d4c2f;height:14px"></div>
                            <div style="margin:8px;background:#f8f3ea;height:26px;border:1px solid #e6d9c3"></div>
                        @elseif($key === 'elegant')
                            <div style="height:6px;background:#c49a5c"></div>
                            <div style="margin:8px;border:2px solid #c49a5c;border-radius:6px;height:14px"></div>
                            <div style="margin:8px;background:#f8f3ea;height:26px;border:1px solid #c49a5c"></div>
                        @else
                            <div style="margin:10px 8px 6px;border-bottom:1px solid #d9c9ae;height:12px"></div>
                            <div style="margin:8px;background:#fbfaf7;height:14px;border-bottom:1px solid #efe6d8"></div>
                            <div style="margin:8px;height:24px;border-bottom:1px solid #efe6d8"></div>
                        @endif
                    </div>
                    <span class="text-sm font-semibold" style="color:#4a3220">{{ $label }}</span>
                </label>
                @endforeach
            </div>
        </section>

        <section class="rounded-2xl p-4 sm:p-6" style="background:rgba(255,255,255,.72);border:1px solid rgba(255,255,255,.9);box-shadow:0 12px 34px rgba(74,50,32,.10);backdrop-filter:blur(14px)">
            <h2 class="font-bold mb-1" style="color:#4a3220">الشروط والأحكام</h2>
            <p class="text-xs mb-3" style="color:#8a7a66">سطر لكل شرط. تُطبع في خانة "الشروط والأحكام" بكل عرض سعر.</p>
            <textarea name="terms" rows="8" dir="rtl"
                class="w-full rounded-xl px-3 py-2.5 border text-sm leading-7" style="border-color:#dccbb3;background:rgba(255,255,255,.85)">{{ old('terms', $settings['quotation_terms']) }}</textarea>
            @error('terms')<span class="text-xs text-red-600">{{ $message }}</span>@enderror
        </section>

        <section class="rounded-2xl p-4 sm:p-6" style="background:rgba(255,255,255,.72);border:1px solid rgba(255,255,255,.9);box-shadow:0 12px 34px rgba(74,50,32,.10);backdrop-filter:blur(14px)">
            <h2 class="font-bold mb-1" style="color:#4a3220">مميزات التعامل مع الشركة</h2>
            <p class="text-xs mb-3" style="color:#8a7a66">سطر لكل ميزة. تُطبع في خانة "مميزات التعامل مع شركة ديمورا للأثاث" أسفل كل عرض سعر.</p>
            <textarea name="advantages" rows="7" dir="rtl"
                class="w-full rounded-xl px-3 py-2.5 border text-sm leading-7" style="border-color:#dccbb3;background:rgba(255,255,255,.85)">{{ old('advantages', $settings['quotation_advantages']) }}</textarea>
            @error('advantages')<span class="text-xs text-red-600">{{ $message }}</span>@enderror
            <label class="block text-xs mt-4 mb-1" style="color:#8a7a66">السطر الختامي في نهاية العرض</label>
            <input type="text" name="closing" dir="ltr" value="{{ old('closing', $settings['quotation_closing']) }}"
                class="w-full rounded-xl px-3 py-2 border text-sm" style="border-color:#dccbb3;background:rgba(255,255,255,.85)">
            @error('closing')<span class="text-xs text-red-600">{{ $message }}</span>@enderror
            <label class="block text-xs mt-4 mb-1" style="color:#8a7a66">خلفية غلاف العرض (تصميم الشركة)</label>
            <select name="cover" class="w-full rounded-xl px-3 py-2 border text-sm" style="border-color:#dccbb3;background:rgba(255,255,255,.85)">
                @foreach (['frost' => 'زجاج مصنفر (افتراضي)', 'scrim' => 'تعتيم خفيف خلف النص', 'none' => 'الصورة بدون أي طبقة'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('cover', $settings['quotation_cover']) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </section>

        <div class="flex items-center gap-3">
            <button class="px-6 py-2.5 rounded-xl text-white text-sm font-semibold shadow" style="background:linear-gradient(135deg,#6d4c2f,#4a3220)">حفظ الإعدادات</button>
            <a href="{{ route('admin.settings.profile.edit') }}" class="text-sm" style="color:#6d4c2f">الشعار والصورة الشخصية &larr;</a>
        </div>
    </form>
</div>
@endsection
