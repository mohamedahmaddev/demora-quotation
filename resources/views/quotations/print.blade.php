@php
    $public = $public ?? false;
    $fmt = function ($n) {
        $n = (float) $n;
        return fmod($n, 1.0) == 0.0 ? number_format($n, 0) : number_format($n, 2);
    };
    $customLogo = \App\Models\Setting::value('company_logo');

    $logoSrc = $customLogo ?: ($pdf ? public_path('images/demora-logo.png') : asset('images/demora-logo.png'));
    $logoOnPhoto = $customLogo ?: ($pdf ? public_path('images/demora-logo-transparent.png') : asset('images/demora-logo-transparent.png'));
    $itemImage = function ($path) use ($pdf) {
        if (!$path) return null;
        if ($pdf) {
            // Local file only: a missing file must never trigger a remote fetch inside mPDF.
            $file = storage_path('app/public/'.$path);
            return is_file($file) ? $file : null;
        }
        return asset('storage/'.$path);
    };
    $siteSettings = \App\Http\Controllers\Admin\SettingController::all();
    $coverStyle = in_array(($siteSettings['quotation_cover'] ?? 'frost'), ['frost', 'scrim', 'none'], true) ? $siteSettings['quotation_cover'] : 'frost';
    $coverFile = ['frost' => 'images/quotation-cover-frost.jpg', 'scrim' => 'images/quotation-cover-scrim.jpg', 'none' => 'images/quotation-cover.jpg'][$coverStyle];
    $coverSrc = $pdf ? public_path($coverFile) : asset($coverFile);
    $coverText = $coverStyle === 'scrim' ? '#ffffff' : '#6d4c2f';
    $coverSub = $coverStyle === 'scrim' ? '#f3e9d8' : '#8a7a63';
    $design = request('design') ?: \App\Http\Controllers\Admin\SettingController::design();
    if (! array_key_exists($design, \App\Http\Controllers\Admin\SettingController::DESIGNS)) { $design = 'classic'; }
    $currency = $siteSettings['currency'];
    $brown = '#6d4c2f';
    $brownDark = '#5a3d24';
    $gold = '#c49a5c';
    $cream = '#f8f3ea';
@endphp
<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
    <meta charset="utf-8">
    @unless($pdf)<meta name="viewport" content="width=820">@endunless
    <title>عرض سعر {{ $quotation->quotation_number }}</title>
    @unless($pdf)
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    @endunless
    <style>
        body {
            font-family: 'Cairo', 'dejavu sans', sans-serif;
            color: #3a2c1c;
            margin: 0;
            background: #ffffff;
            font-size: 14px;
            text-align: right;
        }
        @media print {
            .no-print { display: none; }
            body { margin: 0; }
        }
        .banner {
            background-color: {{ $brown }};
            color: #ffffff;
            font-size: 24px;
            font-weight: 800;
            text-align: center;
            padding: 10px 34px;
            border-radius: 22px;
            letter-spacing: 2px;
        }
        .info-box {
            background-color: {{ $cream }};
            border: 1px solid #e6d9c3;
            border-radius: 8px;
            padding: 14px 18px;
            line-height: 2;
        }
        table.items { border-collapse: collapse; }
        table.items th {
            background-color: {{ $brown }};
            color: #ffffff;
            font-weight: 700;
            padding: 10px 8px;
            border: 1px solid #d9c9ae;
            font-size: 14px;
        }
        table.items td {
            border: 1px solid #d9c9ae;
            padding: 12px 8px;
            vertical-align: middle;
            background-color: #ffffff;
        }
        table.totals { border-collapse: collapse; }
        table.totals td {
            border: 1px solid #d9c9ae;
            padding: 9px 12px;
            font-size: 14px;
        }
        .totals-label { background-color: {{ $cream }}; font-weight: 700; }
        .totals-value { background-color: {{ $brown }}; color: #ffffff; font-weight: 800; text-align: center; }
        .terms-box {
            border: 1px solid #e6d9c3;
            border-radius: 8px;
            padding: 0;
        }
        .terms-head {
            background-color: {{ $brown }};
            color: #ffffff;
            font-weight: 700;
            text-align: center;
            padding: 8px 6px;
            line-height: 1.8;
        }
        .term-line {
            margin-bottom: 6px;
            text-align: right;
            line-height: 2;
        }
        .watermark {
            display: none;
        }
        .footer-band {
            background-color: {{ $cream }};
            border-top: 3px solid {{ $gold }};
            padding: 12px 14px;
            text-align: center;
            color: {{ $brownDark }};
            font-weight: 700;
            font-size: 14px;
        }
        table.matrix-items { border-collapse: collapse; }
        table.matrix-items th {
            background-color: #f8f3ea;
            color: #4a3220;
            font-weight: 800;
            border: 1px solid #b6a68c;
            text-align: center;
        }
        table.matrix-items td { border: 1px solid #b6a68c; vertical-align: top; }
    @unless ($pdf)
    /* Preview chrome: one clean bar on top, the sheet below it as paper. */
    .qv-bar { position: sticky; top: 0; z-index: 40; background: #ffffff; border-bottom: 1px solid #ece1cd; box-shadow: 0 8px 26px -22px rgba(74,50,32,.7); font-family: 'Cairo', sans-serif; }
    .qv-top { display: flex; align-items: center; gap: 14px; padding: 10px 18px; max-width: 1120px; margin: 0 auto; }
    .qv-back { width: 36px; height: 36px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; border: 1px solid #e8dcc6; color: #6d4c2f; background: #fff; flex: 0 0 auto; }
    .qv-back:hover { background: #f7f1e7; }
    .qv-back svg, .qv-btn svg { width: 17px; height: 17px; fill: none; stroke: currentColor; stroke-width: 1.9; stroke-linecap: round; stroke-linejoin: round; }
    .qv-title { display: flex; flex-direction: column; gap: 1px; min-width: 0; }
    .qv-kicker { font-size: 11px; font-weight: 700; color: #a18b6d; }
    .qv-number { font-size: 14px; font-weight: 800; color: #4a3220; }
    .qv-actions { display: flex; align-items: center; gap: 8px; margin-inline-start: auto; }
    .qv-btn { height: 36px; padding: 0 14px; border-radius: 10px; border: 1px solid #e8dcc6; background: #fff; color: #5a3d24; font-family: inherit; font-size: 13px; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 7px; cursor: pointer; }
    .qv-btn:hover { background: #f9f4ec; border-color: #d9c9ae; }
    .qv-btn-primary { background: #431601; border-color: #431601; color: #f3e6d2; }
    .qv-btn-primary:hover { background: #5a2109; border-color: #5a2109; }
    .qv-designs { display: flex; align-items: center; gap: 12px; padding: 0 18px 12px; max-width: 1120px; margin: 0 auto; }
    .qv-label { font-size: 12px; font-weight: 800; color: #6d4c2f; flex: 0 0 auto; }
    .qv-select { position: relative; min-width: 280px; max-width: 420px; flex: 0 1 360px; }
    .qv-select select { width: 100%; height: 36px; padding: 0 34px 0 12px; border-radius: 10px; border: 1px solid #e8dcc6; background: #fff; color: #431601; font-family: inherit; font-size: 13px; font-weight: 700; cursor: pointer; appearance: none; -webkit-appearance: none; }
    .qv-select select:hover { border-color: #b8893b; }
    .qv-select select:focus { outline: 2px solid rgba(67,22,1,.15); border-color: #b8893b; }
    .qv-select svg { position: absolute; inset-inline-end: 11px; top: 50%; transform: translateY(-50%); width: 15px; height: 15px; fill: none; stroke: #8a7a63; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; pointer-events: none; }
    .qv-designs.is-loading { opacity: .55; pointer-events: none; }
    .qv-hint { font-size: 11px; color: #a18b6d; flex: 0 0 auto; }
    #quotation-sheet { max-width: 900px; margin: 22px auto 60px; background: #fff; border-radius: 16px; box-shadow: 0 24px 60px -34px rgba(74,50,32,.55); overflow: hidden; }
    @media (max-width: 760px) {
        .qv-top { flex-wrap: wrap; }
        .qv-actions { margin-inline-start: 0; width: 100%; flex-wrap: wrap; }
        .qv-designs { flex-wrap: wrap; }
        .qv-hint { display: none; }
    }
    @endunless
    @media print {
        .qv-bar { display: none !important; }
        #quotation-sheet { max-width: none; margin: 0; box-shadow: none; border-radius: 0; }
    }
    </style>
    @if ($pdf)
        @includeIf('quotations.partials.design-'.$design)
    @endif
</head>
<body>
@if ($quotation->is_demo)
<div style="background:#fde68a;color:#7c2d12;border-bottom:2px solid #d97706;padding:8px 14px;text-align:center;font-weight:800;font-size:13px;">
    بيانات تجريبية — عرض سعر للعرض فقط، وليس عرضًا حقيقيًا · Demo data: sample quotation, not a real offer
</div>
@endif
@unless($pdf)
@if ($public)
<div class="no-print qv-bar" dir="rtl">
    <div class="qv-top">
        <div class="qv-title">
            <span class="qv-kicker">عرض سعر</span>
            <span class="qv-number" dir="ltr">{{ $quotation->quotation_number }}</span>
        </div>
        <div class="qv-actions">
            <button type="button" class="qv-btn qv-btn-primary" onclick="window.print()">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 8V3h10v5M7 17H5a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-2M7 14h10v7H7z"/></svg>
                طباعة
            </button>
            <a class="qv-btn" href="{{ route('quotations.public.pdf', $quotation->public_token) }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m0 0 4-4m-4 4-4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
                PDF
            </a>
            <a class="qv-btn" href="{{ route('quotations.public.word', $quotation->public_token) }}">Word</a>
            <a class="qv-btn" href="{{ route('quotations.public.powerpoint', $quotation->public_token) }}">PowerPoint</a>
        </div>
    </div>
</div>
@else
<div class="no-print qv-bar" dir="rtl">
    <div class="qv-top">
        <a class="qv-back" href="{{ route('admin.quotations.show', $quotation) }}" title="رجوع للعرض">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 6l-6 6 6 6"/></svg>
        </a>
        <div class="qv-title">
            <span class="qv-kicker">معاينة عرض السعر</span>
            <span class="qv-number" dir="ltr">{{ $quotation->quotation_number }}</span>
        </div>
        <div class="qv-actions">
            <button type="button" class="qv-btn qv-btn-primary" onclick="window.print()">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 8V3h10v5M7 17H5a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-2M7 14h10v7H7z"/></svg>
                طباعة
            </button>
            <a class="qv-btn" data-export href="{{ route('admin.quotations.pdf', $quotation) }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m0 0 4-4m-4 4-4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
                PDF
            </a>
            <a class="qv-btn" data-export href="{{ route('admin.quotations.word', $quotation) }}">Word</a>
            <a class="qv-btn" data-export href="{{ route('admin.quotations.powerpoint', $quotation) }}">PowerPoint</a>
        </div>
    </div>
    <div class="qv-designs">
        <label class="qv-label" for="design-select">التصميم</label>
        <div class="qv-select">
            <select id="design-select">
                @foreach(\App\Http\Controllers\Admin\SettingController::DESIGNS as $key => $label)
                    <option value="{{ $key }}" @selected($design === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
        </div>
        <span class="qv-hint">يتغيّر من غير إعادة تحميل</span>
    </div>
</div>
@endif
@endunless

<div id="design-style">@unless ($pdf)@includeIf('quotations.partials.design-'.$design)@endunless</div>
<div id="quotation-sheet">
@php $customBody = in_array($design, ['premium', 'editorial', 'invoice', 'legacy'], true); @endphp
@if ($customBody)
    @include('quotations.partials.body-'.$design)
@endif
@unless ($customBody)
@if ($design === 'matrix')
{{-- Cover page, laid out like Mohamed's own quotations --}}
<table width="100%" cellpadding="0" cellspacing="0" style="page-break-after:always;">
    <tr>
        <td align="center" valign="middle"
            style="height:258mm;background-image:url('{{ $coverSrc }}');background-image-resize:5;background-repeat:no-repeat;background-position:center center;">
            <table cellpadding="0" cellspacing="0">
                <tr>
                    <td align="center" style="padding:24px 34px;">
                        <img src="{{ $logoOnPhoto }}" style="width:250px;" alt="DEMORA Office Furniture">
                        <div style="font-size:38px;font-weight:800;color:{{ $coverText }};margin-top:12px;">عرض سعر</div>
                        <div style="font-size:19px;letter-spacing:8px;color:{{ $coverSub }};margin-top:6px;">QUOTATION</div>
                        <div style="height:3px;width:130px;background-color:{{ $gold }};margin:12px auto 0 auto;"></div>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
    <tr>
        <td style="background-color:{{ $brown }};color:#ffffff;text-align:center;padding:13px;font-weight:800;font-size:16px;">
            سرعة في التوريد &nbsp;|&nbsp; خبرة في التنفيذ
        </td>
    </tr>
</table>

{{-- Quotation content page --}}
<div dir="ltr" style="font-size:30px;font-weight:800;color:{{ $brown }};border-bottom:3px solid {{ $gold }};padding-bottom:6px;margin-bottom:16px;text-align:left;">Quotation</div>

<table width="100%" cellpadding="4" cellspacing="0" style="margin-bottom:12px;">
    <tr>
        <td style="font-weight:700;color:{{ $brownDark }};width:48%;">Company Name: <span style="font-weight:800;">{{ $quotation->company->name }}</span></td>
        <td style="font-weight:700;color:{{ $brownDark }};">Authorized Person's Name: <span style="font-weight:800;">{{ $quotation->company->contact_name ?: '—' }}</span></td>
    </tr>
    <tr>
        <td style="font-weight:700;color:{{ $brownDark }};">Quotation No.: <span dir="ltr">{{ $quotation->quotation_number }}</span></td>
        <td style="font-weight:700;color:{{ $brownDark }};">Date: <span dir="ltr">{{ $quotation->issue_date->format('d / m / Y') }}</span> &nbsp;&nbsp; Valid: {{ $quotation->validity_days }} days</td>
    </tr>
</table>

<table class="matrix-items" dir="ltr" width="100%" cellpadding="6" cellspacing="0">
    <thead>
        <tr>
            <th width="8%">Item no.</th>
            <th width="24%">Picture</th>
            <th width="36%">Description</th>
            <th width="11%">Quantity</th>
            <th width="11%">Price per item</th>
            <th width="10%">Total price</th>
        </tr>
    </thead>
    <tbody>
        @foreach($quotation->items as $i => $item)
        <tr>
            <td align="center" style="font-weight:700;">{{ $i + 1 }}</td>
            <td align="center">
                @if($itemImage($item->displayImagePath()))
                    <img src="{{ $itemImage($item->displayImagePath()) }}" style="max-width:130px;max-height:110px;"@unless($pdf) onerror="this.style.visibility='hidden'"@endunless>
                @else
                    <span style="color:#b6a68c;">—</span>
                @endif
            </td>
            <td style="text-align:right;">
                <div style="font-weight:800;color:{{ $brownDark }};">{{ $item->product_name }}</div>
                @if($item->description)
                    <div style="color:#4a3220;margin-top:2px;line-height:1.7;">{!! nl2br(e($item->description)) !!}</div>
                @endif
                @if($item->specification)
                    <div style="color:#4a3220;margin-top:2px;line-height:1.7;">{!! nl2br(e($item->specification)) !!}</div>
                @endif
            </td>
            <td align="center" style="font-weight:700;">{{ $item->quantity }}</td>
            <td align="center">{{ $fmt($item->unit_price) }}</td>
            <td align="center" style="font-weight:800;">{{ $fmt($item->line_total) }}</td>
        </tr>
        @endforeach
    </tbody>
</table>
@else
{{-- Top gold/brown strip --}}
<table class="top-strip" width="100%" cellpadding="0" cellspacing="0">
    <tr>
        <td style="height:8px;background-color:{{ $gold }};" width="15%"></td>
        <td style="height:8px;background-color:{{ $brown }};"></td>
        <td style="height:8px;background-color:{{ $gold }};" width="15%"></td>
    </tr>
</table>

{{-- Logo --}}
<table width="100%" cellpadding="0" cellspacing="0" style="background-color:{{ $cream }};">
    <tr>
        <td align="center" style="padding:20px 0 16px 0;">
            <img src="{{ $logoSrc }}" style="width:330px;" alt="DEMORA Office Furniture">
        </td>
    </tr>
</table>

{{-- QUOTATION banner --}}
<table width="100%" cellpadding="0" cellspacing="0" style="margin-top:6px;">
    <tr>
        <td width="28%"></td>
        <td align="center"><div class="banner">عرض سعر / QUOTATION</div></td>
        <td width="28%"></td>
    </tr>
</table>

{{-- Customer + quotation meta --}}
<table width="100%" cellpadding="6" cellspacing="0" style="margin-top:12px;">
    <tr>
        <td width="52%" style="padding:0 0 0 6px;">
            <table class="info-box" width="100%" cellpadding="10" cellspacing="0"
                   style="background-color:{{ $cream }};border:1px solid #e6d9c3;border-radius:8px;">
                <tr>
                    <td>
                        <div style="font-weight:800;font-size:14px;color:{{ $brownDark }};">السيد / شركة : {{ $quotation->company->name }}</div>
                        <div style="font-weight:700;margin-top:6px;">تحية طيبة وبعد ،،،</div>
                        <div style="margin-top:4px;">يسعدنا أن نقدم لسيادتكم عرض السعر التالي على منتجاتنا المتميزة</div>
                    </td>
                </tr>
            </table>
        </td>
        <td width="48%" style="padding:0 6px 0 0;">
            <table class="info-box" width="100%" cellpadding="10" cellspacing="0"
                   style="background-color:{{ $cream }};border:1px solid #e6d9c3;border-radius:8px;">
                <tr><td>
                <table width="100%" cellpadding="2" cellspacing="0">
                    <tr>
                        <td style="font-weight:700;color:{{ $brownDark }};">رقم العرض:</td>
                        <td style="font-weight:800;" dir="ltr">{{ $quotation->quotation_number }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight:700;color:{{ $brownDark }};">تاريخ العرض:</td>
                        <td style="font-weight:800;" dir="ltr">{{ $quotation->issue_date->format('d / m / Y') }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight:700;color:{{ $brownDark }};">صلاحية العرض:</td>
                        <td style="font-weight:800;">{{ $quotation->validity_days }} يوم من تاريخ الإصدار</td>
                    </tr>
                    @if ($quotation->project_name)
                    <tr>
                        <td style="font-weight:700;color:{{ $brownDark }};">المشروع:</td>
                        <td style="font-weight:800;">{{ $quotation->project_name }}</td>
                    </tr>
                    @endif
                    @if ($quotation->contact_person || $quotation->contact_phone)
                    <tr>
                        <td style="font-weight:700;color:{{ $brownDark }};">مسؤول التواصل:</td>
                        <td style="font-weight:800;">{{ $quotation->contact_person }}@if ($quotation->contact_phone) &nbsp;<span dir="ltr">{{ $quotation->contact_phone }}</span>@endif</td>
                    </tr>
                    @endif
                    @if ($quotation->delivery_lead_time)
                    <tr>
                        <td style="font-weight:700;color:{{ $brownDark }};">مدة التوريد:</td>
                        <td style="font-weight:800;">{{ $quotation->delivery_lead_time }}</td>
                    </tr>
                    @endif
                    @if ($quotation->payment_terms)
                    <tr>
                        <td style="font-weight:700;color:{{ $brownDark }};">شروط السداد:</td>
                        <td style="font-weight:800;">{{ $quotation->payment_terms }}</td>
                    </tr>
                    @endif
                </table>
                </td></tr>
            </table>
        </td>
    </tr>
</table>

{{-- Items --}}
<table class="items" width="100%" style="margin-top:16px;">
    <thead>
        <tr>
            <th width="5%">م</th>
            <th width="14%">صورة المنتج</th>
            <th width="37%">اسم المنتج و التفاصيل</th>
            <th width="9%">الكمية</th>
            <th width="16%">سعر الوحدة<br>({{ $currency }})</th>
            <th width="19%">الإجمالي<br>({{ $currency }})</th>
        </tr>
    </thead>
    <tbody>
        @foreach($quotation->items as $i => $item)
        <tr>
            <td align="center" style="font-weight:700;">{{ $i + 1 }}</td>
            <td align="center">
                @if($itemImage($item->displayImagePath()))
                    <img src="{{ $itemImage($item->displayImagePath()) }}" style="max-width:95px;max-height:80px;"@unless($pdf) onerror="this.style.visibility='hidden'"@endunless>
                @else
                    <span style="color:#b6a68c;">—</span>
                @endif
            </td>
            <td>
                <div style="font-weight:800;color:{{ $brownDark }};">{{ $item->product_name }}</div>
                @if($item->description)
                    <div style="color:#6b5a44;margin-top:2px;text-align:right;line-height:1.6;">{!! nl2br(e($item->description)) !!}</div>
                @endif
                @if($item->specification)
                    <div style="color:#6b5a44;margin-top:2px;text-align:right;line-height:1.6;">{!! nl2br(e($item->specification)) !!}</div>
                @endif
            </td>
            <td align="center" style="font-weight:700;">{{ $item->quantity }}</td>
            <td align="center" style="font-weight:700;">{{ $fmt($item->unit_price) }}</td>
            <td align="center" style="font-weight:800;">{{ $fmt($item->line_total) }}</td>
        </tr>
        @endforeach
    </tbody>
</table>

@endif

{{-- Totals + terms --}}
<table width="100%" cellpadding="8" cellspacing="0" style="margin-top:18px;">
    <tr>
        <td width="42%" valign="top">
            <table class="totals" width="100%">
                <tr>
                    <td class="totals-label">إجمالي قيمة المنتجات</td>
                    <td class="totals-value">{{ $fmt($quotation->subtotal) }}</td>
                </tr>
                <tr>
                    <td class="totals-label">خصم خاص</td>
                    <td class="totals-value" style="background-color:#8a6a45;">{{ $fmt($quotation->discount) }}</td>
                </tr>
                @if((float) $quotation->vat_rate > 0)
                <tr>
                    <td class="totals-label">ضريبة القيمة المضافة ({{ $fmt($quotation->vat_rate) }}%)</td>
                    <td class="totals-value" style="background-color:#8a6a45;">{{ $fmt($quotation->vat_amount) }}</td>
                </tr>
                @endif
                <tr>
                    <td class="totals-label" style="font-size:14px;">الإجمالي النهائي</td>
                    <td class="totals-value" style="font-size:14px;background-color:{{ $brownDark }};">{{ $fmt($quotation->total) }}</td>
                </tr>
            </table>
        </td>
        <td width="58%" valign="top">
            <div class="terms-box">
                <table width="100%" cellpadding="0" cellspacing="0">
                    <tr>
                        <td class="terms-head">الشروط والأحكام</td>
                    </tr>
                    <tr>
                        <td style="padding:10px 14px;">
                            @foreach($terms as $t => $term)
                                <div class="term-line">&bull; {{ $term }}</div>
                            @endforeach
                        </td>
                    </tr>
                </table>
            </div>
        </td>
    </tr>
</table>

{{-- Advantages of dealing with the company --}}
@php
    $advantages = collect(preg_split('/\r\n|\r|\n/', (string) ($siteSettings['quotation_advantages'] ?? '')))
        ->map(fn ($line) => trim((string) $line))->filter()->values();
@endphp
@if ($advantages->isNotEmpty())
<table width="100%" cellpadding="0" cellspacing="0" style="margin-top:18px;page-break-inside:avoid;">
    <tr>
        <td style="background-color:{{ $brown }};color:#ffffff;font-weight:800;padding:8px 12px;font-size:14px;">
            مميزات التعامل مع شركة ديمورا للأثاث
        </td>
    </tr>
    <tr>
        <td style="border:1px solid #e6d9c3;background-color:{{ $cream }};padding:10px 14px;line-height:1.9;">
            @foreach($advantages as $advantage)
                <div>- {{ $advantage }}</div>
            @endforeach
        </td>
    </tr>
</table>
@endif
@if (!empty($siteSettings['quotation_closing']))
    <div style="margin-top:14px;text-align:center;font-weight:800;color:{{ $brownDark }};font-size:15px;">{{ $siteSettings['quotation_closing'] }}</div>
@endif

{{-- Closing --}}

<table width="100%" cellpadding="0" cellspacing="0" style="margin-top:30px;">
    <tr>
        <td width="45%">
            <div style="font-weight:800;font-size:16px;color:{{ $brownDark }};">مع خالص التقدير والاحترام ،،،</div>
            <div style="font-weight:700;margin-top:8px;">إدارة {{ $siteSettings['company_name_ar'] }}</div>
            <div style="margin-top:40px;border-bottom:1px solid #b6a68c;width:60%;"></div>
            <div style="color:#8a7a63;margin-top:4px;">التوقيع</div>
        </td>
        <td width="55%" align="center">&nbsp;</td>
    </tr>
</table>

{{-- Footer --}}
<table width="100%" cellpadding="0" cellspacing="0" style="margin-top:26px;">
    <tr>
        <td class="footer-band">
            <span dir="ltr">{{ $siteSettings['company_phone'] }} &nbsp;|&nbsp; {{ $siteSettings['company_email'] }}</span> &nbsp;|&nbsp; {{ $siteSettings['company_address'] }}
        </td>
    </tr>
    <tr>
        <td style="background-color:{{ $brown }};color:#ffffff;text-align:center;padding:5px;font-weight:700;">
            مكتبك يعمل من اليوم الأول
        </td>
    </tr>
</table>

@endunless
</div>
@unless ($pdf)
@unless ($public)
@include('quotations.partials.design-switcher', ['quotation' => $quotation, 'design' => $design])
@endunless
@endunless
</body>
</html>
