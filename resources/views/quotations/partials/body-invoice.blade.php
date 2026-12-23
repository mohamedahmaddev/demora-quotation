@php
    $items = $quotation->items;
    $advText = trim((string) ($siteSettings['quotation_advantages'] ?? ''));
    $advLines = $advText === '' ? [] : array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $advText))));
    $closingLine = trim((string) ($siteSettings['quotation_closing'] ?? ''));
    $creamLogo = is_file(public_path('images/demora-logo-cream.png')) ? public_path('images/demora-logo-cream.png') : $logoOnPhoto;
    $cur = $siteSettings['currency'] ?? 'ج.م';
    $money = fn ($n) => number_format((float) $n, 0);
    $ink = '#3a2c1c';
@endphp
<table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">
    <tr>
        <td width="46mm" valign="top" style="background-color:{{ $brown }};padding:9mm 6mm;color:#ffffff;">
            <img src="{{ $creamLogo }}" style="width:34mm;">
            <div style="height:1px;background-color:{{ $gold }};margin:7mm 0;"></div>
            <div style="font-size:12px;font-weight:800;line-height:1.5;">{{ $siteSettings['company_name'] ?? '' }}</div>
            @if (!empty($siteSettings['company_name_ar']))
                <div style="font-size:10px;color:#e8dcc6;margin-top:1mm;">{{ $siteSettings['company_name_ar'] }}</div>
            @endif
            <div style="font-size:9px;color:#e8dcc6;line-height:1.9;margin-top:6mm;">
                @if (!empty($siteSettings['company_phone']))<div dir="ltr">{{ $siteSettings['company_phone'] }}</div>@endif
                @if (!empty($siteSettings['company_email']))<div dir="ltr">{{ $siteSettings['company_email'] }}</div>@endif
                @if (!empty($siteSettings['company_address']))<div>{{ $siteSettings['company_address'] }}</div>@endif
            </div>
            <div style="height:1px;background-color:{{ $gold }};margin:7mm 0;"></div>
            <div style="font-size:9px;color:#e8dcc6;">رقم العرض</div>
            <div style="font-size:11px;font-weight:800;" dir="ltr">{{ $quotation->quotation_number }}</div>
            <div style="font-size:9px;color:#e8dcc6;margin-top:3mm;">التاريخ</div>
            <div style="font-size:11px;font-weight:800;" dir="ltr">{{ $quotation->issue_date->format('d / m / Y') }}</div>
            <div style="font-size:9px;color:#e8dcc6;margin-top:3mm;">الصلاحية</div>
            <div style="font-size:11px;font-weight:800;">{{ $quotation->validity_days }} يوم</div>
        </td>
        <td valign="top" style="padding:9mm 8mm;">
            <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:6mm;">
                <tr>
                    <td>
                        <div style="font-size:30px;font-weight:800;color:{{ $brown }};line-height:1;">عرض سعر</div>
                        <div style="font-size:10px;letter-spacing:6px;color:{{ $gold }};margin-top:2mm;">QUOTATION</div>
                    </td>
                    <td style="text-align:left;vertical-align:bottom;">
                        <div style="font-size:9px;color:#8a7a63;">إلى السيد / شركة</div>
                        <div style="font-size:14px;font-weight:800;color:{{ $ink }};">{{ $quotation->company->name }}</div>
                    </td>
                </tr>
            </table>

            <table width="100%" cellpadding="4" cellspacing="0" style="border:1px solid #e0d3bd;background-color:#fbf8f3;margin-bottom:6mm;">
                <tr>
                    <td style="font-size:10px;color:#6b5b4a;">المشروع: <span style="font-weight:700;color:{{ $ink }};">{{ $quotation->project_name ?: '—' }}</span></td>
                    <td style="font-size:10px;color:#6b5b4a;">مسؤول التواصل: <span style="font-weight:700;color:{{ $ink }};">{{ $quotation->contact_person ?: '—' }}</span></td>
                    <td style="font-size:10px;color:#6b5b4a;">مدة التوريد: <span style="font-weight:700;color:{{ $ink }};">{{ $quotation->delivery_lead_time ?: '—' }}</span></td>
                    <td style="font-size:10px;color:#6b5b4a;">السداد: <span style="font-weight:700;color:{{ $ink }};">{{ $quotation->payment_terms ?: '—' }}</span></td>
                </tr>
            </table>

            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin-bottom:5mm;">
                <thead>
                    <tr style="background-color:{{ $brown }};color:#ffffff;">
                        <th style="padding:7px 5px;font-size:10px;width:6%;">#</th>
                        <th style="padding:7px 5px;font-size:10px;width:17%;">صورة</th>
                        <th style="padding:7px 5px;font-size:10px;text-align:right;width:32%;">البيان</th>
                        <th style="padding:7px 5px;font-size:10px;width:8%;">الكمية</th>
                        <th style="padding:7px 5px;font-size:10px;width:15%;">سعر الوحدة</th>
                        <th style="padding:7px 5px;font-size:10px;width:15%;">الإجمالي</th>
                    </tr>
                </thead>
                <tbody>
                @foreach ($items as $i => $item)
                    <tr style="background-color:{{ $i % 2 === 0 ? '#ffffff' : '#f7f1e7' }};border-bottom:1px solid #e8dcc6;">
                        <td style="padding:6px 5px;font-size:10px;text-align:center;color:#8a7a63;">{{ $i + 1 }}</td>
                        <td style="padding:2px;text-align:center;">
                            @php $img = $itemImage($item->image_path); @endphp
                            @if ($img)<img src="{{ $img }}" style="width:24mm;height:auto;">@else<span style="color:#cbbda6;">—</span>@endif
                        </td>
                        <td style="padding:4px 5px;font-size:10px;line-height:1.35;color:{{ $ink }};">
                            <span style="font-weight:700;">{{ $item->product_name }}</span>
                            @if ($item->specification)<div style="font-size:8px;line-height:1.3;color:#6b5b4a;margin-top:1px;">{{ $item->specification }}</div>@endif
                        </td>
                        <td style="padding:6px 5px;font-size:10px;text-align:center;">{{ $item->quantity }}</td>
                        <td style="padding:6px 5px;font-size:10px;text-align:center;">{{ $money($item->unit_price) }}</td>
                        <td style="padding:6px 5px;font-size:10px;text-align:center;font-weight:700;">{{ $money($item->quantity * $item->unit_price) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>

            <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:5mm;">
                <tr>
                    <td width="55%" valign="top" style="font-size:9px;color:#8a7a63;">الأسعار لا تشمل ضريبة القيمة المضافة ({{ rtrim(rtrim(number_format((float) $quotation->vat_rate, 2), '0'), '.') }}%).</td>
                    <td width="45%">
                        <table width="100%" cellpadding="5" cellspacing="0" style="border:1px solid #d9c9ae;">
                            <tr><td style="font-size:10px;color:#6b5b4a;border-bottom:1px solid #efe6d8;">الإجمالي قبل الخصم</td><td style="font-size:10px;text-align:left;border-bottom:1px solid #efe6d8;">{{ $money($quotation->subtotal) }}</td></tr>
                            <tr><td style="font-size:10px;color:#6b5b4a;border-bottom:1px solid #efe6d8;">الخصم</td><td style="font-size:10px;text-align:left;border-bottom:1px solid #efe6d8;">{{ $money($quotation->discount) }}</td></tr>
                            @if((float) $quotation->vat_rate > 0)
                            <tr><td style="font-size:10px;color:#6b5b4a;border-bottom:1px solid #efe6d8;">ضريبة القيمة المضافة</td><td style="font-size:10px;text-align:left;border-bottom:1px solid #efe6d8;">{{ $money($quotation->vat_amount) }}</td></tr>
                            @endif
                            <tr style="background-color:{{ $brown }};color:#ffffff;"><td style="font-size:12px;font-weight:800;">الإجمالي النهائي</td><td style="font-size:12px;font-weight:800;text-align:left;">{{ $money($quotation->total) }} {{ $cur }}</td></tr>
                        </table>
                    </td>
                </tr>
            </table>

            @if ($advLines)
                <div style="border:1px solid #e0d3bd;padding:4mm;margin-bottom:5mm;">
                    <div style="font-size:9px;font-weight:800;color:{{ $brown }};letter-spacing:2px;margin-bottom:2mm;">مميزات التعامل</div>
                    @foreach ($advLines as $line)
                        <div style="font-size:9px;color:#4a3a2a;margin-bottom:2px;">• &nbsp;{{ $line }}</div>
                    @endforeach
                </div>
            @endif

            <table width="100%" cellpadding="0" cellspacing="0" style="margin-top:4mm;">
                <tr>
                    <td width="50%" valign="bottom">
                        @if ($closingLine)<div style="font-size:10px;color:{{ $ink }};">{{ $closingLine }}</div>@endif
                    </td>
                    <td width="50%" style="text-align:center;">
                        <div style="border-top:1px solid #8a7a63;padding-top:2mm;font-size:9px;color:#6b5b4a;">التوقيع والختم</div>
                        <div style="border:1px dashed #cbbda6;width:26mm;height:26mm;margin:10mm auto 0 auto;"></div>
                        <div style="font-size:8px;color:#a08b6f;margin-top:1mm;">ختم الشركة</div>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
