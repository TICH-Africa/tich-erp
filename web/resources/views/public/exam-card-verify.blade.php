<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Exam card verification · {{ $institution['short_name'] ?? 'TICH' }}</title>
    <style>
        *{box-sizing:border-box}body{margin:0;padding:24px;background:#f1f5f9;color:#172b42;font-family:Arial,sans-serif}
        main{max-width:480px;margin:6vh auto;padding:28px;background:#fff;border:1px solid #d7e0e8;border-top:5px solid {{ $card ? '#16804a' : '#b42318' }};border-radius:12px;box-shadow:0 12px 32px #173b6214}
        .brand{display:flex;align-items:center;gap:14px;padding-bottom:20px;border-bottom:1px solid #e2e8f0}.brand img{max-width:64px;max-height:52px;object-fit:contain}.brand strong{color:#173b62;font-size:14px;text-transform:uppercase}
        .status{margin:24px 0 8px;font-size:22px;font-weight:700;color:{{ $card ? '#16804a' : '#b42318' }}}
        .detail{margin-top:20px;padding:16px;background:#f8fafc;border-radius:8px}.label{display:block;margin-bottom:4px;color:#64748b;font-size:11px;font-weight:700;letter-spacing:.06em;text-transform:uppercase}.value{display:block;margin-bottom:14px;font-size:15px;font-weight:700}.note{color:#64748b;font-size:13px;line-height:1.5}
    </style>
</head>
<body>
<main>
    <div class="brand">
        @if (!empty($institution['logo_src']))<img src="{{ $institution['logo_src'] }}" alt="School logo">@endif
        <strong>{{ $institution['name'] ?? 'TICH in Africa' }}</strong>
    </div>
    @if ($card)
        <div class="status">Valid examination card</div>
        <p class="note">This card number is genuine and has not been voided. Match the student identity below to the printed card.</p>
        <div class="detail">
            <span class="label">Student</span>
            <strong class="value">{{ trim(($card->first_name ?? '').' '.($card->surname ?? '')) ?: $card->registration_number }}</strong>
            <span class="label">Registration number</span>
            <strong class="value">{{ $card->registration_number }}</strong>
            <span class="label">Semester</span>
            <strong class="value">{{ $card->semester_label }}</strong>
            <span class="label">Card number</span>
            <strong class="value">{{ $card->exam_card_number }}</strong>
        </div>
    @else
        <div class="status">Card is invalid or withdrawn</div>
        <p class="note">This card could not be confirmed. Refer the student to the Academic Registry.</p>
    @endif
</main>
</body>
</html>
