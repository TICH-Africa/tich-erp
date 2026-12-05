<!-- Inline styles for PDF generation -->
<style>
body { font-family: 'Times New Roman', Times, serif; font-size: 11pt; line-height: 1.5; margin: 0; padding: 0; }
.tich-doc-sheet { max-width: 800px; margin: 0 auto; padding: 15pt; }
.tich-doc-letterhead { text-align: center; border-bottom: 3pt solid #1e40af; padding-bottom: 20pt; margin-bottom: 30pt; }
.tich-doc-letterhead__logo { max-height: 52pt; max-width: 140pt; object-fit: contain; display: block; margin: 0 auto 10pt; }
.tich-doc-letterhead__mark { display: inline-flex; align-items: center; justify-content: center; width: 42pt; height: 42pt; border-radius: 50%; background: #1e40af; color: #fff; font-weight: bold; font-size: 16pt; margin: 0 auto 10pt; }
.tich-doc-letterhead__name { margin: 0; font-size: 20pt; font-weight: bold; color: #1e40af; }
.tich-doc-letterhead__tagline { margin: 4pt 0 0; font-size: 10pt; color: #374151; }
.tich-doc-title-block { text-align: center; margin-bottom: 30pt; }
.tich-doc-title-block h1 { margin: 0 0 8pt; font-size: 24pt; color: #1e40af; font-weight: bold; }
.tich-doc-meta { display: grid; grid-template-columns: 1fr 1fr; gap: 12pt 24pt; margin-bottom: 25pt; font-size: 10pt; border: 1pt solid #cbd5e1; padding: 10pt 14pt; background: #f8fafc; }
.tich-doc-meta dt { font-weight: bold; color: #1e3a5f; margin-bottom: 3pt; font-size: 8pt; text-transform: uppercase; letter-spacing: 0.5pt; }
.tich-doc-meta dd { margin: 0 0 8pt; font-size: 10pt; color: #111827; }
.tich-doc-table { width: 100%; border-collapse: collapse; margin-top: 12pt; }
.tich-doc-table th, .tich-doc-table td { border: 1pt solid #000; padding: 8pt; text-align: left; }
.tich-doc-table th { background: #eef2f7; color: #1e3a5f; font-size: 8pt; text-transform: uppercase; letter-spacing: 0.5pt; font-family: system-ui, sans-serif; }
.tich-doc-table .num { text-align: right; }
.tich-doc-table tfoot td { font-weight: bold; background: #f8fafc; }
.tich-doc-head { width: 100%; border-collapse: collapse; margin-bottom: 14pt; font-size: 10pt; }
.tich-doc-head th, .tich-doc-head td { border: 1pt solid #000; padding: 6pt 8pt; vertical-align: top; text-align: left; }
.tich-doc-head th { width: 20%; background: #f1f5f9; color: #1e3a5f; font-size: 8pt; font-weight: bold; letter-spacing: 0.4pt; text-transform: uppercase; white-space: nowrap; }
.tich-doc-head td { width: 30%; }
.tich-doc-head .num { font-weight: bold; }
.tich-doc-page-break { page-break-before: always; }
.tich-doc-section { margin-top: 12pt; }
.tich-doc-section h2 { margin: 0 0 6pt; font-size: 12pt; color: #1e3a5f; border-bottom: 1pt solid #cbd5e1; padding-bottom: 4pt; }
.tich-doc-session { margin-bottom: 8pt; }
.tich-doc-session strong { display: block; margin-bottom: 4pt; }
.tich-doc-timetable-grid table { width: 100%; border-collapse: collapse; }
.tich-doc-timetable-grid th, .tich-doc-timetable-grid td { border: 1pt solid #000; padding: 6pt; text-align: center; }
.tich-doc-timetable-grid th { background: #f0f4f8; font-weight: bold; }
.tich-doc-timetable-grid__time { width: 80pt; }
.tich-doc-timetable-grid__break td { background: #f3f4f6; }
body.tich-payslip-page { font-size: 7.5pt; line-height: 1.25; }
body.tich-payslip-page .tich-doc-sheet { max-width: none; padding: 0; margin: 0; }
body.tich-payslip-page .tich-doc-letterhead { margin-bottom: 6pt; padding-bottom: 5pt; border-bottom-width: 2pt; }
body.tich-payslip-page .tich-doc-letterhead__logo { max-height: 34pt; max-width: 90pt; }
body.tich-payslip-page .tich-doc-letterhead__name { font-size: 11pt; margin: 0; }
body.tich-payslip-page .tich-doc-letterhead__rule { border: 0; border-top: 0.5pt solid #cbd5e1; margin: 4pt 0 3pt; }
body.tich-payslip-page .tich-doc-letterhead__contact-line { font-size: 7pt; font-weight: normal; color: #374151; line-height: 1.35; margin: 0; }
body.tich-payslip-page .tich-payslip__payee--pdf { border: 0.8pt solid #d1d5db; background: #f8fafc; border-collapse: collapse; margin-bottom: 5pt; }
body.tich-payslip-page .tich-payslip__payee-photo-cell { width: 3cm; max-width: 3cm; }
body.tich-payslip-page .tich-payslip__payee-fields-cell { width: auto; }
body.tich-payslip-page .tich-payslip__payee-photo { width: 3cm; height: 3cm; min-width: 3cm; min-height: 3cm; max-width: 3cm; max-height: 3cm; overflow: hidden; }
body.tich-payslip-page .tich-payslip__payee-photo img { width: 3cm; height: 3cm; min-width: 3cm; min-height: 3cm; max-width: 3cm; max-height: 3cm; object-fit: cover; display: block; border: 0.6pt solid #d1d5db; }
body.tich-payslip-page .tich-payslip__payee-photo-placeholder { width: 3cm; height: 3cm; min-width: 3cm; min-height: 3cm; max-width: 3cm; max-height: 3cm; display: block; border: 0.6pt solid #d1d5db; text-align: center; line-height: 3cm; font-size: 12pt; font-weight: bold; color: #4b5563; background: #e5e7eb; }
body.tich-payslip-page .tich-payslip__payee-photo,
body.tich-payslip-page .tich-payslip__payee-photo img,
body.tich-payslip-page .tich-payslip__payee-photo-placeholder { width: 30mm; height: 30mm; min-width: 30mm; min-height: 30mm; max-width: 30mm; max-height: 30mm; }
body.tich-payslip-page .tich-payslip__payee-fields-cell { vertical-align: top; }
body.tich-payslip-page .tich-payslip__payee-fields-table { width: 100%; border: 0; border-collapse: collapse; table-layout: fixed; min-height: 3cm; }
body.tich-payslip-page .tich-payslip__payee-fields-table td { vertical-align: top; width: 33.33%; }
body.tich-payslip-page .tich-payslip__payee-fields-table .tich-payslip__label { display: block; font-family: system-ui, sans-serif; font-size: 9.82pt; text-transform: uppercase; letter-spacing: 0.05em; color: #6b7280; margin-bottom: 2.76pt; line-height: 1.2; }
body.tich-payslip-page .tich-payslip__payee-fields-table strong { display: block; font-size: 12.63pt; line-height: 1.35; font-weight: bold; color: #1e3a5f; }
body.tich-payslip-page .tich-doc-title-block { margin-bottom: 6pt; }
body.tich-payslip-page .tich-doc-title-block h1 { font-size: 11pt; margin: 0; }
body.tich-payslip-page .tich-doc-title-block__ref { font-size: 8.05pt; margin: 2pt 0 0; color: #6b7280; }
body.tich-payslip-page .tich-doc-footer { margin-top: 4pt; padding-top: 3pt; font-size: 7.48pt; }
body.tich-payslip-page .tich-payslip { font-family: 'Times New Roman', Times, serif; font-size: 8.63pt; line-height: 1.25; display: flex; flex-direction: column; gap: 5pt; }
body.tich-payslip-page .tich-payslip .tich-payslip__label { display: block; font-size: 6.9pt; text-transform: uppercase; letter-spacing: 0.04em; color: #6b7280; margin-bottom: 1pt; }
body.tich-payslip-page .tich-payslip .tich-payslip__grid { display: grid; grid-template-columns: 1fr 1fr; gap: 5pt; }
body.tich-payslip-page .tich-payslip .tich-payslip__panel { border: 0.8pt solid #d1d5db; }
body.tich-payslip-page .tich-payslip .tich-payslip__panel-title,
body.tich-payslip-page .tich-payslip .tich-payslip__detail-title { font-size: 7.48pt; font-weight: bold; margin: 0; padding: 3pt 5pt; color: #fff; background: #1e40af; text-transform: uppercase; letter-spacing: 0.04em; }
body.tich-payslip-page .tich-payslip .tich-payslip__table { width: 100%; border-collapse: collapse; font-size: 8.05pt; }
body.tich-payslip-page .tich-payslip .tich-payslip__table th,
body.tich-payslip-page .tich-payslip .tich-payslip__table td { border-bottom: 0.6pt solid #e5e7eb; padding: 2pt 4pt; text-align: left; vertical-align: top; }
body.tich-payslip-page .tich-payslip .tich-payslip__table th { width: 55%; font-weight: 600; }
body.tich-payslip-page .tich-payslip .tich-payslip__table .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
body.tich-payslip-page .tich-payslip .tich-payslip__table--compact { font-size: 7.48pt; }
body.tich-payslip-page .tich-payslip .tich-payslip__table--compact th,
body.tich-payslip-page .tich-payslip .tich-payslip__table--compact td { padding: 1.5pt 3pt; }
body.tich-payslip-page .tich-payslip .tich-payslip__total-row th,
body.tich-payslip-page .tich-payslip .tich-payslip__total-row td { background: #f9fafb; font-weight: bold; }
body.tich-payslip-page .tich-payslip .tich-payslip__net { display: flex; justify-content: space-between; align-items: center; padding: 4pt 7pt; border: 1.2pt solid #1e40af; background: #eef2f7; font-size: 9.78pt; }
body.tich-payslip-page .tich-payslip .tich-payslip__net strong { font-size: 10.93pt; color: #1e40af; }
body.tich-payslip-page .tich-payslip .tich-payslip__split { display: grid; grid-template-columns: 1.35fr 1fr; gap: 5pt; align-items: start; }
body.tich-payslip-page .tich-payslip .tich-payslip__detail { border: 0.8pt solid #d1d5db; }
body.tich-payslip-page .tich-payslip .tich-payslip__side-stats { display: flex; flex-direction: column; gap: 4pt; }
body.tich-payslip-page .tich-payslip .tich-payslip__footer-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 4pt; }
body.tich-payslip-page .tich-payslip .tich-payslip__stat { border: 0.8pt solid #d1d5db; border-radius: 2pt; padding: 4pt 5pt; }
body.tich-payslip-page .tich-payslip .tich-payslip__stat strong { font-size: 8.63pt; }
body.tich-payslip-page .tich-payslip .tich-payslip__stat-lines { display: flex; flex-direction: column; gap: 2pt; font-size: 7.48pt; font-weight: normal; }
body.tich-payslip-page .tich-payslip .tich-payslip__note { font-size: 6.9pt; color: #6b7280; margin: 0; text-align: center; font-style: italic; }
@media print {
    body.tich-payslip-page, body.tich-payslip-page .tich-doc-sheet, body.tich-payslip-page .tich-payslip {
        page-break-after: avoid;
        page-break-inside: avoid;
    }
}
.tich-doc--transcript .tich-doc-letterhead { border-bottom: 2.5pt solid #1e40af; padding-bottom: 10pt; margin-bottom: 14pt; }
.tich-doc--transcript .tich-doc-letterhead__logo { max-height: 62pt; max-width: 150pt; }
.tich-doc--transcript .tich-doc-letterhead__name { font-size: 16pt; }
.tich-doc--transcript .tich-doc-title-block { margin-bottom: 16pt; padding: 6pt 0; border-top: 0.6pt solid #cbd5e1; border-bottom: 0.6pt solid #cbd5e1; background: #f8fafc; }
.tich-doc--transcript .tich-doc-title-block h1 { font-size: 15pt; letter-spacing: 1.5pt; margin-bottom: 4pt; }
.tich-doc--transcript .tich-doc-title-block p { margin: 2pt 0 0; font-size: 9pt; color: #374151; }
.tich-transcript-panel { margin-top: 10pt; break-inside: avoid; page-break-inside: avoid; }
.tich-transcript-panel__title { margin: 0 0 6pt; padding-bottom: 3pt; border-bottom: 1.5pt solid #1e40af; font-family: system-ui, sans-serif; font-size: 9pt; font-weight: bold; letter-spacing: 1pt; color: #1e40af; }
.tich-transcript-identity { width: 100%; border-collapse: collapse; font-size: 9pt; }
.tich-transcript-identity th { width: 17%; border: 0.6pt solid #94a3b8; background: #f1f5f9; color: #1e3a5f; font-family: system-ui, sans-serif; font-size: 7pt; font-weight: bold; letter-spacing: 0.5pt; padding: 3pt 5pt; text-align: left; vertical-align: top; }
.tich-transcript-identity td { width: 33%; border: 0.6pt solid #94a3b8; padding: 3pt 5pt; vertical-align: top; }
.tich-transcript-identity td.gpa { font-weight: bold; color: #1e40af; }
.tich-transcript-results { font-size: 8.5pt; margin: 0 0 10pt; table-layout: fixed; width: 100%; }
.tich-transcript-results th, .tich-transcript-results td { padding: 3pt 2pt; }
.tich-transcript-results th { font-size: 6.5pt; letter-spacing: 0.2pt; white-space: nowrap; }
.tich-transcript-term { margin: 0 0 0; padding: 3pt 6pt; background: #1e40af; color: #ffffff; font-family: system-ui, sans-serif; font-size: 8pt; font-weight: bold; letter-spacing: 1pt; text-transform: uppercase; }
.tich-transcript-results .col-code { width: 11%; }
.tich-transcript-results .col-unit { width: 30%; }
.tich-transcript-results .col-credits { width: 8%; }
.tich-transcript-results .col-mark { width: 11%; }
.tich-transcript-results .col-grade { width: 8%; }
.tich-transcript-results .grade { text-align: center; font-weight: bold; color: #1e40af; }
.tich-transcript-results tfoot td { background: #eef2f7; white-space: nowrap; }
.tich-transcript-scale { width: 62%; font-size: 8.5pt; }
.tich-transcript-scale th, .tich-transcript-scale td { padding: 3pt 4pt; }
.tich-transcript-scale .col-grade { width: 22%; }
.tich-transcript-scale .grade { text-align: center; font-weight: bold; color: #1e40af; }
.tich-transcript-note { font-size: 7.5pt; color: #4b5563; margin-top: 4pt; }
.tich-transcript-cert { font-size: 8pt; color: #1f2937; border: 0.6pt solid #94a3b8; background: #f8fafc; padding: 6pt 8pt; margin-top: 12pt; }
.tich-doc-uploaded { font-size: 9.5pt; }
.tich-doc-uploaded h2, .tich-doc-uploaded h3, .tich-doc-uploaded h4, .tich-doc-uploaded h5, .tich-doc-uploaded h6 { font-size: 10.5pt; color: #1e3a5f; margin: 8pt 0 4pt; }
.tich-doc-uploaded p { margin: 0 0 5pt; }
.tich-doc-uploaded table { width: 100%; border-collapse: collapse; margin: 0 0 8pt; }
.tich-doc-uploaded th, .tich-doc-uploaded td { border: 0.8pt solid #000; padding: 4pt 5pt; text-align: left; vertical-align: top; font-size: 8.5pt; }
.tich-doc-uploaded th { background: #eef2f7; }
.doc-viewer__doc-scroll { overflow: visible; }
.doc-viewer__swipe-hint { display: none; }
.tich-cat-band { font-size: 8.5pt; color: #1f2937; background: #f8fafc; border: 0.6pt solid #cbd5e1; border-left: 2.5pt solid #1e3a5f; padding: 5pt 7pt; margin: 9pt 0 7pt; }
.tich-cat-band--key { color: #7f1d1d; background: #fef2f2; border-left: 2.5pt solid #b91c1c; font-weight: bold; }
.tich-cat-table { width: 100%; table-layout: fixed; }
.tich-cat-question { margin: 0; font-size: 9.5pt; }
.tich-cat-options { width: 100%; border-collapse: collapse; margin: 3pt 0 0; }
.tich-cat-options td { border: 0; padding: 1pt 4pt 1pt 0; font-size: 8.5pt; vertical-align: top; }
.tich-cat-options .tich-cat-letter { width: 16pt; text-align: right; font-weight: bold; color: #1e3a5f; }
.tich-cat-options .tich-cat-correct { font-weight: bold; color: #166534; }
.tich-cat-choices { font-size: 9pt; color: #374151; margin: 3pt 0 0; }
.tich-cat-lines { width: 100%; border-collapse: collapse; margin: 4pt 0 0; }
.tich-cat-lines td { padding: 0; }
.tich-cat-lines .tich-cat-line { height: 13pt; border: 0; border-bottom: 0.6pt solid #cbd5e1; }
.tich-cat-answer { background: #fcfdff; }
.tich-cat-rule { background: #f8fafc; height: 14pt; }
.tich-cat-key { font-weight: bold; color: #166534; font-size: 8.5pt; }
.tich-cat-signoff { margin-top: 10pt; }
</style>