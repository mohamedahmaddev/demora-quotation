@php
    $items = $quotation->items;
    $advText = trim((string) ($siteSettings['quotation_advantages'] ?? ''));
    $advLines = $advText === '' ? [] : array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $advText))));
    $closingLine = trim((string) ($siteSettings['quotation_closing'] ?? ''));
    $creamLogo = is_file(public_path('images/demora-logo-cream.png')) ? public_path('images/demora-logo-cream.png') : $logoOnPhoto;
    $cur = $siteSettings['currency'] ?? 'ج.م';
    $money = fn ($n) => number_format((float) $n, 0);
    $ink = '#241a13';
    $goldLine = '#b8893b';
@endphp
{{-- Premium dark cover --}}
<table width="100%" cellpadding="0" cellspacing="0" style="width:100%;page-break-after:always;">
    <tr>
        <td align="center" valign="middle" style="height:272mm;background-color:{{ $ink }};padding:0;">
            <table width="94%" cellpadding="0" cellspacing="0" style="width:94%;border:1px solid {{ $goldLine }};">
              <tr><td align="center" style="padding:16mm 8mm;">
                <img src="{{ $creamLogo }}" style="width:74mm;" alt="DEMORA">
                <div style="height:1px;background-color:{{ $goldLine }};width:60mm;margin:9mm auto 0 auto;"></div>
                <div style="font-size:46px;font-weight:800;color:#f3e7d2;margin-top:9mm;letter-spacing:2px;">عرض سعر</div>
                <div style="font-size:15px;letter-spacing:11px;color:{{ $goldLine }};margin-top:4mm;">QUOTATION</div>
                <div style="height:1px;background-color:{{ $goldLine }};width:60mm;margin:9mm auto 0 auto;"></div>
                <div style="color:#d8c7ad;font-size:12px;margin-top:9mm;">{{ $quotation->quotation_number }} &nbsp;·&nbsp; {{ $quotation->issue_date->format('d / m / Y') }}</div>
              </td></tr>
            </table>
            <div style="color:#a08b6f;font-size:11px;margin-top:10mm;">
                {{ $siteSettings['company_name'] ?? '' }} &nbsp;|&nbsp; {{ $siteSettings['company_phone'] ?? '' }} &nbsp;|&nbsp; {{ $siteSettings['company_email'] ?? '' }}
            </div>
        </td>
    </tr>
</table>

{{-- White inner pages --}}
<table width="100%" cellpadding="0" cellspacing="0" style="width:100%;border-bottom:1px solid {{ $goldLine }};margin-bottom:14px;">
    <tr>
        <td valign="middle" style="width:55%;">
            <img src="{{ $logoOnPhoto }}" style="width:52mm;">
        </td>
        <td valign="middle" style="text-align:left;">
            <div style="font-size:11px;color:#8a7a63;letter-spacing:1px;">{{ $siteSettings['company_name'] ?? '' }}</div>
            <div style="font-size:20px;font-weight:800;color:{{ $ink }};">عرض سعر</div>
            <div style="font-size:11px;color:#8a7a63;" dir="ltr">{{ $quotation->quotation_number }}</div>
        </td>
    </tr>
</table>

<table width="100%" cellpadding="0" cellspacing="0" style="width:100%;margin-bottom:14px;">
    <tr>
        <td width="52%" valign="top" style="padding-left:8px;">
            <div style="font-size:10px;letter-spacing:2px;color:{{ $goldLine }};margin-bottom:3px;">CUSTOMER</div>
            <div style="font-size:16px;font-weight:800;color:{{ $ink }};">{{ $quotation->company->name }}</div>
            @if ($quotation->contact_person)
                <div style="font-size:11px;color:#6b5b4a;margin-top:2px;">{{ $quotation->contact_person }}@if ($quotation->contact_phone) &nbsp;<span dir="ltr">{{ $quotation->contact_phone }}</span>@endif</div>
            @endif
            @if ($quotation->project_name)
                <div style="font-size:11px;color:#6b5b4a;margin-top:2px;">{{ $quotation->project_name }}</div>
            @endif
        </td>
        <td width="48%" valign="top">
            <table width="100%" cellpadding="3" cellspacing="0">
                <tr><td style="font-size:11px;color:#8a7a63;">تاريخ العرض</td><td style="font-size:11px;font-weight:700;color:{{ $ink }};" dir="ltr">{{ $quotation->issue_date->format('d / m / Y') }}</td></tr>
                <tr><td style="font-size:11px;color:#8a7a63;">صلاحية العرض</td><td style="font-size:11px;font-weight:700;color:{{ $ink }};">{{ $quotation->validity_days }} يوم</td></tr>
                @if ($quotation->delivery_lead_time)
                <tr><td style="font-size:11px;color:#8a7a63;">مدة التوريد</td><td style="font-size:11px;font-weight:700;color:{{ $ink }};">{{ $quotation->delivery_lead_time }}</td></tr>
                @endif
                @if ($quotation->payment_terms)
                <tr><td style="font-size:11px;color:#8a7a63;">شروط السداد</td><td style="font-size:11px;font-weight:700;color:{{ $ink }};">{{ $quotation->payment_terms }}</td></tr>
                @endif
            </table>
        </td>
    </tr>
</table>

<table width="100%" cellpadding="0" cellspacing="0" style="width:100%;border-collapse:collapse;margin-bottom:12px;">
    <thead>
        <tr style="background-color:{{ $ink }};color:#f3e7d2;">
            <th style="padding:9px 6px;font-size:11px;font-weight:700;color:#f3e7d2;width:7%;">#</th>
            <th style="padding:9px 6px;font-size:11px;font-weight:700;color:#f3e7d2;width:14%;">صورة</th>
            <th style="padding:9px 6px;font-size:11px;font-weight:700;color:#f3e7d2;text-align:right;">البيان</th>
            <th style="padding:9px 6px;font-size:11px;font-weight:700;color:#f3e7d2;width:9%;">الكمية</th>
            <th style="padding:9px 6px;font-size:11px;font-weight:700;color:#f3e7d2;width:16%;">سعر الوحدة</th>
            <th style="padding:9px 6px;font-size:11px;font-weight:700;color:#f3e7d2;width:16%;">الإجمالي</th>
        </tr>
    </thead>
    <tbody>
    @foreach ($items as $i => $item)
        <tr style="border-bottom:1px solid #efe6d8;">
            <td style="padding:8px 6px;font-size:11px;color:#8a7a63;text-align:center;">{{ $i + 1 }}</td>
            <td style="padding:6px;text-align:center;">
                @php $img = $itemImage($item->image_path); @endphp
                @if ($img)<img src="{{ $img }}" style="width:20mm;height:auto;">@else<span style="color:#cbbda6;font-size:10px;">—</span>@endif
            </td>
            <td style="padding:8px 6px;font-size:12px;color:{{ $ink }};">
                <span style="font-weight:700;">{{ $item->product_name }}</span>
                @if ($item->specification)<div style="font-size:10px;color:#6b5b4a;margin-top:2px;">{{ $item->specification }}</div>@endif
            </td>
            <td style="padding:8px 6px;font-size:11px;text-align:center;">{{ $item->quantity }}</td>
            <td style="padding:8px 6px;font-size:11px;text-align:center;">{{ $money($item->unit_price) }}</td>
            <td style="padding:8px 6px;font-size:11px;text-align:center;font-weight:700;">{{ $money($item->quantity * $item->unit_price) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>

<table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:14px;">
    <tr>
        <td width="55%" valign="top" style="font-size:10px;color:#8a7a63;padding-left:10px;">
            الأسعار لا تشمل ضريبة القيمة المضافة ({{ rtrim(rtrim(number_format((float) $quotation->vat_rate, 2), '0'), '.') }}%).
        </td>
        <td width="45%" valign="top">
            <table width="100%" cellpadding="6" cellspacing="0" style="background-color:#f7efe1;border:1px solid {{ $goldLine }};">
                <tr><td style="font-size:11px;color:#6b5b4a;">الإجمالي قبل الخصم</td><td style="font-size:11px;text-align:left;">{{ $money($quotation->subtotal) }}</td></tr>
                <tr><td style="font-size:11px;color:#6b5b4a;">الخصم</td><td style="font-size:11px;text-align:left;">{{ $money($quotation->discount) }}</td></tr>
                <tr><td style="font-size:11px;color:#6b5b4a;">ضريبة القيمة المضافة</td><td style="font-size:11px;text-align:left;">{{ $money($quotation->vat_amount) }}</td></tr>
                <tr><td style="font-size:13px;font-weight:800;color:{{ $ink }};border-top:1px solid {{ $goldLine }};">الإجمالي النهائي</td><td style="font-size:13px;font-weight:800;color:{{ $ink }};text-align:left;border-top:1px solid {{ $goldLine }};">{{ $money($quotation->total) }} {{ $cur }}</td></tr>
            </table>
        </td>
    </tr>
</table>

@if ($advLines)
<table width="100%" cellpadding="0" cellspacing="0" style="margin-top:8px;border-top:1px solid {{ $goldLine }};padding-top:8px;">
    <tr><td style="padding-top:8px;">
        <div style="font-size:11px;font-weight:800;color:{{ $goldLine }};letter-spacing:2px;margin-bottom:5px;">ADVANTAGES &nbsp;·&nbsp; مميزات التعامل</div>
        @foreach ($advLines as $line)
            <div style="font-size:11px;color:#4a3a2a;margin-bottom:4px;">◆ &nbsp;{{ $line }}</div>
        @endforeach
    </td></tr>
</table>
@endif
@if ($closingLine)
    <div style="font-size:11px;color:{{ $ink }};margin-top:10px;border-top:1px solid #efe6d8;padding-top:8px;">{{ $closingLine }}</div>
@endif
<div style="margin-top:14px;font-size:10px;color:#8a7a63;text-align:center;border-top:1px solid {{ $goldLine }};padding-top:6px;">
    {{ $siteSettings['company_name'] ?? '' }} &nbsp;|&nbsp; {{ $siteSettings['company_phone'] ?? '' }} &nbsp;|&nbsp; {{ $siteSettings['company_email'] ?? '' }}
</div>
