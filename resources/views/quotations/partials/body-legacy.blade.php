@php
    $items = $quotation->items;
    $cur = $siteSettings['currency'] ?? 'ج.م';
    $money = fn ($n) => number_format((float) $n, 0);
    $beige = '#E9DCCC';
    $brownInk = '#431601';
    $vatRate = rtrim(rtrim(number_format((float) $quotation->vat_rate, 2), '0'), '.');
    $net = (float) $quotation->subtotal - (float) $quotation->discount;
    $advText = trim((string) ($siteSettings['quotation_advantages'] ?? ''));
    $advLines = $advText === '' ? [] : array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $advText))));
    $closingLine = trim((string) ($siteSettings['quotation_closing'] ?? ''));
    $contact = $quotation->contact_person ?: ($quotation->company->contact_name ?? '');
@endphp
<style>
    /* The client's own sheet: beige paper, brown ink, black body text. */
    @page { background: {{ $beige }}; }
    .legacy-sheet { background-color: {{ $beige }}; }
    .legacy-serif { font-family: dejavuserif, serif; }
    .legacy-table { border-collapse: collapse; width: 100%; }
    .legacy-table th, .legacy-table td { border: 1px solid {{ $brownInk }}; }
</style>

{{-- Cover, the way the old sheet opened --}}
<table width="100%" cellpadding="0" cellspacing="0" style="page-break-after:always;">
    <tr>
        <td align="center" valign="middle"
            style="height:258mm;background-image:url('{{ $coverSrc }}');background-image-resize:5;background-repeat:no-repeat;background-position:center center;">
            <table cellpadding="0" cellspacing="0">
                <tr>
                    <td align="center" style="padding:24px 34px;">
                        <img src="{{ $logoOnPhoto }}" style="width:250px;" alt="DEMORA Office Furniture">
                        <div style="font-size:38px;font-weight:800;color:{{ $brownInk }};margin-top:12px;">عرض سعر</div>
                        <div class="legacy-serif" style="font-size:19px;letter-spacing:8px;color:{{ $brownInk }};margin-top:6px;">QUOTATION</div>
                        <div style="height:3px;width:130px;background-color:{{ $brownInk }};margin:12px auto 0 auto;"></div>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
    <tr>
        <td style="background-color:{{ $brownInk }};color:{{ $beige }};text-align:center;padding:13px;font-weight:800;font-size:16px;">
            سرعة في التوريد &nbsp;|&nbsp; خبرة في التنفيذ
        </td>
    </tr>
</table>

<div class="legacy-sheet" style="padding:2mm 0;">
    <div class="legacy-serif" style="text-align:center;font-size:26px;color:{{ $brownInk }};margin:2mm 0 6mm 0;">
        <span style="border-bottom:2px solid {{ $brownInk }};padding:0 6px 3px 6px;">Quotation</span>
    </div>

    <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:5mm;">
        <tr>
            <td class="legacy-serif" style="font-size:13px;color:#000000;padding:2mm 0;">
                - Company Name: {{ $quotation->company->name }}
            </td>
        </tr>
        <tr>
            <td class="legacy-serif" style="font-size:13px;color:#000000;padding:2mm 0;">
                - Authorized Person's Name: {{ $contact ?: '—' }}
            </td>
        </tr>
        <tr>
            <td class="legacy-serif" style="font-size:10px;color:{{ $brownInk }};padding:1mm 0;">
                No. {{ $quotation->quotation_number }} &nbsp;&nbsp;|&nbsp;&nbsp; {{ $quotation->issue_date->format('d / m / Y') }} &nbsp;&nbsp;|&nbsp;&nbsp; Valid {{ $quotation->validity_days }} days
            </td>
        </tr>
    </table>

    <table class="legacy-table" cellpadding="6" cellspacing="0" dir="ltr">
        <thead>
            <tr style="background-color:{{ $brownInk }};color:{{ $beige }};">
                <th class="legacy-serif" style="width:6%;font-size:10.5px;font-weight:800;text-align:center;color:{{ $beige }};">Item no.</th>
                <th class="legacy-serif" style="width:35%;font-size:10.5px;font-weight:800;text-align:center;color:{{ $beige }};">Picture</th>
                <th class="legacy-serif" style="width:33%;font-size:10.5px;font-weight:800;text-align:center;color:{{ $beige }};">Description</th>
                <th class="legacy-serif" style="width:7%;font-size:10.5px;font-weight:800;text-align:center;color:{{ $beige }};">Quantity</th>
                <th class="legacy-serif" style="width:9%;font-size:10.5px;font-weight:800;text-align:center;color:{{ $beige }};">Price per item</th>
                <th class="legacy-serif" style="width:10%;font-size:10.5px;font-weight:800;text-align:center;color:{{ $beige }};">Total price</th>
            </tr>
        </thead>
        <tbody>
        @foreach ($items as $i => $item)
            <tr style="background-color:{{ $beige }};">
                <td class="legacy-serif" style="font-size:11px;color:#000000;text-align:center;vertical-align:middle;">{{ $i + 1 }}</td>
                <td style="text-align:center;vertical-align:middle;padding:1.2mm;">
                    @php $img = $itemImage($item->image_path); @endphp
                    @if ($img)
                        <img src="{{ $img }}" style="width:42mm;height:auto;">
                    @else
                        <span style="color:{{ $brownInk }};">—</span>
                    @endif
                </td>
                <td dir="rtl" style="font-size:10.5px;color:#000000;text-align:right;vertical-align:middle;line-height:1.5;">
                    <span style="font-weight:700;">{{ $item->product_name }}</span>
                    @if ($item->specification)
                        <div style="font-size:9.5px;line-height:1.45;margin-top:1px;">{{ $item->specification }}</div>
                    @endif
                </td>
                <td class="legacy-serif" style="font-size:11px;color:#000000;text-align:center;vertical-align:middle;">{{ $item->quantity }}</td>
                <td class="legacy-serif" style="font-size:11px;color:#000000;text-align:center;vertical-align:middle;">{{ $money($item->unit_price) }}</td>
                <td class="legacy-serif" style="font-size:11px;color:#000000;text-align:center;vertical-align:middle;font-weight:700;">{{ $money($item->quantity * $item->unit_price) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <div style="margin-top:6mm;">
        <div class="legacy-serif" style="font-size:14px;color:{{ $brownInk }};margin-bottom:2mm;">Total</div>
        <div class="legacy-serif" style="border:1px solid {{ $brownInk }};padding:3mm;font-size:18px;font-weight:800;color:#000000;">{{ $money($net) }}</div>

        <div class="legacy-serif" style="font-size:14px;color:{{ $brownInk }};margin:5mm 0 1.5mm 0;">Total after value added {{ $vatRate }}%</div>
        <div class="legacy-serif" style="border:1px solid {{ $brownInk }};padding:3mm;font-size:18px;font-weight:800;color:#000000;">{{ $money($quotation->total) }} {{ $cur }}</div>
    </div>

    @if ($advLines !== [])
        <div style="margin-top:6mm;">
            <div style="text-align:center;font-size:12px;font-weight:800;color:{{ $brownInk }};margin-bottom:3mm;">
                <span style="border-bottom:1.5px solid {{ $brownInk }};padding:0 4px 2px 4px;">مميزات التعامل مع شركة ديمورا للأثاث</span>
            </div>
            @foreach ($advLines as $line)
                <div style="font-size:9.5px;color:#000000;line-height:1.55;text-align:right;">- &nbsp;{{ $line }}</div>
            @endforeach
        </div>
    @endif

    @if ($closingLine !== '')
        <div class="legacy-serif" style="margin-top:5mm;font-size:11px;color:{{ $brownInk }};font-style:italic;">{{ $closingLine }}</div>
    @endif
</div>
