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
                            <span class="tich-payslip__label">{{ $field['label'] }}</span>
                            <strong>{{ $field['value'] }}</strong>
                        @endif
                    </td>
                @endforeach
            </tr>
        @endforeach
    </table>
@endif