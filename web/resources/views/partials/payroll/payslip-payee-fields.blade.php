@if (empty($forPdf))
    <div class="tich-payslip__payee-fields">
        @foreach ($payeeFields as $field)
            <div>
                <span class="tich-payslip__label">{{ $field['label'] }}</span>
                <strong>{{ $field['value'] }}</strong>
            </div>
        @endforeach
    </div>
@else
    <table class="tich-payslip__payee-fields-table" width="100%" cellspacing="0" cellpadding="0">
        @foreach ($payeeFieldRows as $row)
            <tr>
                @foreach ($row as $field)
                    <td width="33%" style="width:33.33%;vertical-align:top;padding:2pt 10pt 7pt 0;">
                        @if ($field !== null)
                            <span class="tich-payslip__label" style="display:block;font-family:system-ui,sans-serif;font-size:9.82pt;text-transform:uppercase;letter-spacing:0.05em;color:#6b7280;margin-bottom:2.76pt;line-height:1.2;">{{ $field['label'] }}</span>
                            <strong style="display:block;font-size:12.63pt;line-height:1.35;font-weight:bold;color:#1e3a5f;">{{ $field['value'] }}</strong>
                        @endif
                    </td>
                @endforeach
            </tr>
        @endforeach
    </table>
@endif