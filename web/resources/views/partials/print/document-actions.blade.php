@if (! empty($backUrl) || ! empty($printUrl) || ! empty($pdfUrl) || ! empty($pdfViewUrl) || ! empty($pdfDownloadUrl) || ! empty($excelDownloadUrl))
    <nav class="tich-doc-actions" aria-label="Document actions">
        @if (! empty($backUrl))
            <a href="{{ $backUrl }}">&larr; Back</a>
        @endif
        @if (! empty($printViaPdf) && ! empty($pdfViewUrl))
            <button
                type="button"
                class="primary"
                onclick="(function (url) { var frame = document.getElementById('tich-doc-print-frame'); if (!frame) { frame = document.createElement('iframe'); frame.id = 'tich-doc-print-frame'; frame.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0'; document.body.appendChild(frame); } frame.onload = function () { try { frame.contentWindow.focus(); frame.contentWindow.print(); } catch (e) {} }; frame.src = url; })('{{ $pdfViewUrl }}')"
            >Print</button>
        @else
            <button type="button" class="primary" onclick="window.print()">Print</button>
        @endif
        @if (! empty($pdfViewUrl))
            <a href="{{ $pdfViewUrl }}" target="_blank" rel="noopener">View PDF</a>
        @endif
        @if (! empty($pdfDownloadUrl))
            <a href="{{ $pdfDownloadUrl }}" class="primary">Download PDF</a>
        @elseif (! empty($pdfUrl))
            <a href="{{ $pdfUrl }}" class="primary">Download</a>
        @endif
        @if (! empty($excelDownloadUrl))
            <a href="{{ $excelDownloadUrl }}">Download Excel</a>
        @endif
    </nav>
@endif
