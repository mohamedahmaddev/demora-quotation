@php
    $coverLandscape = public_path('images/quotation-cover.jpg');
    $items = $quotation->items;
    $advText = trim((string) ($siteSettings['quotation_advantages'] ?? ''));
    $advLines = $advText === '' ? [] : array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $advText))));
    $closingLine = trim((string) ($siteSettings['quotation_closing'] ?? ''));
    $whiteLogo = is_file(public_path('images/demora-logo-cream.png')) ? public_path('images/demora-logo-cream.png') : $logoOnPhoto;
    $cur = $siteSettings['currency'] ?? 'ج.م';
    $money = fn ($n) => number_format((float) $n, 0);
    $ink = '#241a13';
@endphp
<table width="186mm" cellpadding="0" cellspacing="0" style="width:186mm;">
    <tr><td width="186mm" style="padding:0;"><img src="{{ $coverLandscape }}" style="width:186mm;height:104mm;"></td></tr>
    <tr>
        <td style="background-color:{{ $ink }};padding:9mm 10mm;">
            <img src="{{ $whiteLogo }}" style="width:56mm;">
            <div style="font-size:44px;font-weight:800;color:#ffffff;line-height:1.35;margin-top:5mm;">عرض سعر</div>
            <div style="height:6mm;line-height:6mm;">&nbsp;</div>
            <div style="font-size:12px;letter-spacing:8px;color:#b8893b;line-height:1.4;direction:ltr;">QUOTATION</div>
        </td>
    </tr>
    <tr>
        <td style="background-color:#f6f1e8;padding:8mm 10mm;">
            <table width="100%" cellpadding="0" cellspacing="0" style="width:100%;">
                <tr>
                    <td valign="bottom">
                        <div style="font-size:9px;letter-spacing:2px;color:#b8893b;">CUSTOMER</div>
                        <div style="font-size:24px;font-weight:800;color:{{ $ink }};line-height:1.2;">{{ $quotation->company->name }}</div>
                        @if ($quotation->project_name)<div style="font-size:11px;color:#6b5b4a;margin-top:1mm;">{{ $quotation->project_name }}</div>@endif
                    </td>
                    <td valign="bottom" style="text-align:left;">
                        <div style="font-size:9px;letter-spacing:2px;color:#b8893b;">QUOTATION NO.</div>
                        <div style="font-size:18px;font-weight:800;color:{{ $ink }};" dir="ltr">{{ $quotation->quotation_number }}</div>
                        <div style="font-size:10px;color:#6b5b4a;" dir="ltr">{{ $quotation->issue_date->format('d / m / Y') }}</div>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
    <tr>
        <td style="padding:7mm 10mm 0 10mm;">
            <table width="100%" cellpadding="0" cellspacing="0" style="width:100%;">
                <tr>
                    <td width="25%" style="border-top:2px solid {{ $ink }};padding-top:3mm;">
                        <div style="font-size:8px;letter-spacing:2px;color:#b8893b;">VALIDITY</div>
                        <div style="font-size:12px;font-weight:700;color:{{ $ink }};">{{ $quotation->validity_days }} يوم</div>
                    </td>
                    <td width="25%" style="border-top:2px solid {{ $ink }};padding-top:3mm;">
                        <div style="font-size:8px;letter-spacing:2px;color:#b8893b;">CONTACT</div>
                        <div style="font-size:12px;font-weight:700;color:{{ $ink }};">{{ $quotation->contact_person ?: '—' }}</div>
                    </td>
                    <td width="25%" style="border-top:2px solid {{ $ink }};padding-top:3mm;">
                        <div style="font-size:8px;letter-spacing:2px;color:#b8893b;">DELIVERY</div>
                        <div style="font-size:12px;font-weight:700;color:{{ $ink }};">{{ $quotation->delivery_lead_time ?: '—' }}</div>
                    </td>
                    <td width="25%" style="border-top:2px solid {{ $ink }};padding-top:3mm;">
                        <div style="font-size:8px;letter-spacing:2px;color:#b8893b;">PAYMENT</div>
                        <div style="font-size:12px;font-weight:700;color:{{ $ink }};">{{ $quotation->payment_terms ?: '—' }}</div>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>


{{-- Products as cards --}}
@foreach ($items as $i => $item)
    @php $img = $itemImage($item->image_path); @endphp
    <table width="186mm" cellpadding="0" cellspacing="0" style="width:186mm;margin-bottom:4mm;border:1px solid #e8dcc6;">
        <tr>
            <td width="34mm" style="padding:3mm;vertical-align:top;background-color:#faf7f1;">
                @if ($img)<img src="{{ $img }}" style="width:28mm;height:auto;">@else<div style="width:28mm;height:22mm;background-color:#f0e9dd;"></div>@endif
            </td>
            <td style="padding:3mm 4mm;vertical-align:top;">
                <div style="font-size:9px;letter-spacing:2px;color:#b8893b;">ITEM {{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</div>
                <div style="font-size:15px;font-weight:800;color:{{ $ink }};line-height:1.3;margin-top:1mm;">{{ $item->product_name }}</div>
                @if ($item->specification)<div style="font-size:10px;color:#6b5b4a;margin-top:1mm;">{{ $item->specification }}</div>@endif
            </td>
            <td width="40mm" style="padding:3mm;vertical-align:top;text-align:center;">
                <div style="background-color:{{ $ink }};color:#f3e7d2;font-size:13px;font-weight:800;padding:3mm 2mm;">
                    {{ $money($item->unit_price) }}
                    <div style="font-size:8px;font-weight:400;color:#c9b48d;margin-top:1mm;">{{ $cur }} · {{ $item->quantity }} ×</div>
                </div>
                <div style="font-size:11px;font-weight:700;color:{{ $ink }};margin-top:2mm;">{{ $money($item->quantity * $item->unit_price) }}</div>
            </td>
        </tr>
    </table>
@endforeach

<table width="186mm" cellpadding="0" cellspacing="0" style="width:186mm;margin-top:4mm;">
    <tr><td style="background-color:{{ $ink }};padding:6mm 8mm;">
        <table width="100%" cellpadding="0" cellspacing="0" style="width:100%;">
            <tr>
                <td style="color:#d8c7ad;font-size:10px;">الإجمالي قبل الخصم<div style="color:#ffffff;font-size:14px;font-weight:700;margin-top:1mm;">{{ $money($quotation->subtotal) }}</div></td>
                <td style="color:#d8c7ad;font-size:10px;">الخصم<div style="color:#ffffff;font-size:14px;font-weight:700;margin-top:1mm;">{{ $money($quotation->discount) }}</div></td>
                @if((float) $quotation->vat_rate > 0)
                <td style="color:#d8c7ad;font-size:10px;">الضريبة {{ rtrim(rtrim(number_format((float) $quotation->vat_rate, 2), '0'), '.') }}%<div style="color:#ffffff;font-size:14px;font-weight:700;margin-top:1mm;">{{ $money($quotation->vat_amount) }}</div></td>
                @else
                <td></td>
                @endif
                <td style="text-align:left;color:#b8893b;font-size:10px;letter-spacing:1px;">TOTAL<div style="color:#ffffff;font-size:20px;font-weight:800;margin-top:1mm;">{{ $money($quotation->total) }} <span style="font-size:11px;">{{ $cur }}</span></div></td>
            </tr>
        </table>
    </td></tr>
</table>

@if ($advLines)
<table width="186mm" cellpadding="0" cellspacing="0" style="width:186mm;margin-top:6mm;"><tr><td>
    <div style="font-size:9px;letter-spacing:3px;color:#b8893b;margin-bottom:2mm;">WHY DEMORA &nbsp;·&nbsp; مميزات التعامل</div>
    @foreach ($advLines as $line)
        <div style="font-size:11px;color:#3a2c1c;border-bottom:1px solid #efe6d8;padding:2mm 0;">{{ $line }}</div>
    @endforeach
</td></tr></table>
@endif
@if ($closingLine)<div style="font-size:12px;font-weight:700;color:{{ $ink }};margin-top:5mm;">{{ $closingLine }}</div>@endif
<div style="margin-top:6mm;font-size:9px;letter-spacing:1px;color:#8a7a63;border-top:2px solid {{ $ink }};padding-top:2mm;">
    {{ $siteSettings['company_name'] ?? '' }} &nbsp;|&nbsp; {{ $siteSettings['company_phone'] ?? '' }} &nbsp;|&nbsp; {{ $siteSettings['company_email'] ?? '' }}
</div>
