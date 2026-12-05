<div class="tich-payslip__payee-photo" aria-hidden="true"@if (! empty($payeePhotoBoxStyle)) style="{{ $payeePhotoBoxStyle }}"@endif>
    @if ($payeePhotoSrc)
        <img
            src="{{ $payeePhotoSrc }}"
            alt=""
            @if (! empty($payeePhotoImgStyle))
                style="{{ $payeePhotoImgStyle }}"
            @endif
        >
    @else
        <span
            class="tich-payslip__payee-photo-placeholder"
            @if (! empty($payeePhotoPlaceholderStyle))
                style="{{ $payeePhotoPlaceholderStyle }}"
            @endif
        >{{ $payeeStaff?->initials() ?: '—' }}</span>
    @endif
</div>