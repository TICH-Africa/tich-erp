<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $documentTitle ?? 'Official document' }} - {{ $institution['short_name'] ?? 'TICH' }}</title>
    @if (empty($forPdf))
        <x-asset.stylesheet path="css/tich-print-documents.css" />
        @if (config('security.block_inspect_ui', false))
            <x-asset.script path="js/tich-ui-protection.js" />
        @endif
    @else
        @if (empty($idCardLayout))
            @include('partials.print.document-styles-inline')
        @endif
        @if (!empty($idCardLayout))
            <style>
                html, body { width: 85.6mm; height: 53.98mm; margin: 0; padding: 0; background: #fff; color: #10243a; font-family: Arial, sans-serif; }
                .tich-doc-actions { display: none; }
                .tich-exam-card { width: 85.6mm; height: 53.98mm; overflow: hidden; border: 0.45mm solid #173b62; background: #fff; font-family: Arial, sans-serif; }
                .tich-exam-card__head { width: 100%; height: 15mm; border-collapse: collapse; background: #173b62; color: #fff; }
                .tich-exam-card__head td { padding: 1.5mm; vertical-align: middle; }
                .tich-exam-card__logo-cell { width: 19mm; text-align: center; }
                .tich-exam-card__logo { display: block; width: 14mm; height: 11mm; margin: 0 auto; padding: 0.5mm; object-fit: contain; background: #fff; }
                .tich-exam-card__brand { color: #fff; font-size: 6.2pt; font-weight: bold; line-height: 1.1; text-transform: uppercase; }
                .tich-exam-card__title { margin-top: 1mm; color: #fff; font-size: 9pt; font-weight: bold; letter-spacing: 0.35pt; line-height: 1.1; }
                .tich-exam-card__term { margin-top: 0.7mm; color: #dce8f2; font-size: 6pt; }
                .tich-exam-card__official { width: 15mm; color: #dce8f2; font-size: 5pt; font-weight: bold; letter-spacing: 0.5pt; text-align: right; }
                .tich-exam-card__content { width: 100%; border-collapse: collapse; }
                .tich-exam-card__content > tbody > tr > td { vertical-align: top; }
                .tich-exam-card__identity { width: 64mm; padding: 2.2mm 2.5mm 1mm 3mm; }
                .tich-exam-card__label { display: block; margin: 0 0 0.45mm; color: #718196; font-size: 5pt; font-weight: bold; letter-spacing: 0.35pt; text-transform: uppercase; }
                .tich-exam-card__name { display: block; margin: 0 0 1.4mm; color: #132d49; font-size: 9pt; font-weight: bold; line-height: 1.05; }
                .tich-exam-card__fields { width: 100%; border-collapse: collapse; }
                .tich-exam-card__fields td { padding: 0 1.3mm 1mm 0; vertical-align: top; }
                .tich-exam-card__value { display: block; color: #20394f; font-size: 6.1pt; font-weight: bold; line-height: 1.05; }
                .tich-exam-card__verify { width: 19mm; padding: 2mm 1mm 1mm; border-left: 0.25mm solid #d9e2ec; text-align: center; }
                .tich-exam-card__qr-label { display: block; margin-top: 0.5mm; color: #173b62; font-size: 4.8pt; font-weight: bold; letter-spacing: 0.25pt; }
                .tich-exam-card__footer { margin-top: 1.4mm; padding-top: 0.9mm; border-top: 0.25mm solid #d9e2ec; color: #4d6278; font-size: 5pt; line-height: 1.1; }
            </style>
        @endif
    @endif
</head>
<body @class(array_filter([
    'tich-doc--landscape' => ($paperOrientation ?? 'portrait') === 'landscape',
    $bodyClass ?? null,
]))>
    @if (empty($forPdf) && empty($hideActions))
        @include('partials.print.document-actions')
    @endif

    @if (!empty($idCardLayout))
        <article class="tich-exam-card">
            <table class="tich-exam-card__head"><tr>
                <td class="tich-exam-card__logo-cell">
                    @if (!empty($institution['logo_src']))
                        <img src="{{ $institution['logo_src'] }}" class="tich-exam-card__logo" alt="{{ $institution['short_name'] ?? 'School logo' }}">
                    @else
                        <strong>{{ $institution['brand_initial'] ?? 'T' }}</strong>
                    @endif
                </td>
                <td>
                    <div class="tich-exam-card__brand">{{ $institution['name'] ?? 'TICH in Africa' }}</div>
                    <div class="tich-exam-card__title">EXAMINATION CARD</div>
                    <div class="tich-exam-card__term">{{ $semester->semester_label }} · {{ $semester->academicYear->year_label ?? '' }}</div>
                </td>
                <td class="tich-exam-card__official">OFFICIAL<br>STUDENT COPY</td>
            </tr></table>
            @yield('document-content')
        </article>
    @else
    <article class="tich-doc-sheet">
        @include('partials.print.document-letterhead')

        <div class="tich-doc-title-block">
            <h1>{{ $documentTitle ?? 'Official document' }}</h1>
            @if (empty($compactPayslip) && ! empty($documentSubtitle))
                <p>{{ $documentSubtitle }}</p>
            @endif
            @if (! empty($documentRef))
                <p class="tich-doc-title-block__ref">
                    @if (! empty($compactPayslip))
                        Ref: {{ $documentRef }} · {{ ($generatedAt ?? now())->format('d M Y') }}
                    @else
                        Document ref: {{ $documentRef }} · Generated {{ ($generatedAt ?? now())->format('d F Y') }}
                    @endif
                </p>
            @endif
        </div>

        @if (! empty($metaRows))
            @include('partials.print.document-meta', ['rows' => $metaRows])
        @endif

        @yield('document-content')

        @include('partials.print.document-footer')
    </article>
    @endif
</body>
</html>
