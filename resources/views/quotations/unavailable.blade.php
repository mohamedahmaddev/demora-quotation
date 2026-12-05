<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $state === 'expired' ? 'انتهت صلاحية عرض السعر' : 'عرض السعر غير متاح' }}</title>
    <style>
        body { margin:0; min-height:100vh; display:flex; align-items:center; justify-content:center; background:linear-gradient(160deg,#f6efe4,#e9dcc6); font-family:Tahoma,Arial,sans-serif; color:#3f3128; }
        .card { width:min(92vw,440px); background:rgba(255,255,255,.78); border:1px solid rgba(255,255,255,.9); border-radius:22px; box-shadow:0 18px 50px -24px rgba(109,76,47,.55); padding:28px 24px; text-align:center; }
        .brand { color:#6d4c2f; font-weight:700; font-size:15px; margin-bottom:14px; }
        h1 { font-size:21px; margin:0 0 8px; color:#4a3220; }
        p { font-size:14px; line-height:1.8; margin:0 0 14px; color:#6b5a48; }
        dl { margin:0 0 16px; padding:12px 14px; border-radius:14px; background:rgba(184,137,59,.10); text-align:start; font-size:13px; }
        dl div { display:flex; justify-content:space-between; gap:10px; padding:4px 0; }
        dt { color:#8a7a66; } dd { margin:0; font-weight:600; }
        a.btn { display:inline-block; margin:3px; padding:10px 16px; border-radius:12px; background:#6d4c2f; color:#fff; text-decoration:none; font-size:13px; font-weight:600; }
        a.alt { background:#fff; color:#6d4c2f; border:1px solid #dccbb3; }
    </style>
</head>
<body>
    <div class="card">
        <div class="brand">{{ $companyName }}</div>
        @if ($state === 'expired')
            <h1>انتهت صلاحية عرض السعر</h1>
            <p>هذا العرض لم يعد ساريًا. تواصل معنا لتجديده أو للحصول على عرض محدّث.</p>
        @else
            <h1>عرض السعر غير متاح</h1>
            <p>هذا العرض غير متاح للعرض عبر الرابط حاليًا. تواصل معنا للمزيد من التفاصيل.</p>
        @endif
        <dl>
            <div><dt>رقم العرض</dt><dd dir="ltr">{{ $number }}</dd></div>
            @if ($company)<div><dt>الشركة</dt><dd>{{ $company }}</dd></div>@endif
            @if ($issued)<div><dt>تاريخ الإصدار</dt><dd>{{ $issued }}</dd></div>@endif
        </dl>
        @foreach (preg_split('/\s*[-,،\/|]\s*/u', (string) $phone, -1, PREG_SPLIT_NO_EMPTY) as $number)<a class="btn" href="tel:{{ preg_replace('/[^0-9+]/', '', $number) }}">اتصل: <span dir="ltr">{{ trim($number) }}</span></a>@endforeach
        @if ($email)<a class="btn alt" href="mailto:{{ $email }}"><span dir="ltr">{{ $email }}</span></a>@endif
    </div>
</body>
</html>
