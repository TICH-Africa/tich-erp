@extends('layouts.procurement')

@section('title', 'Add receipt')

@section('procurement-content')
    <x-page-toolbar title="Add receipt" meta="Upload a document or capture the receipt with your camera">
        <x-slot:actions>
            <a href="{{ route('procurement.receipts.index') }}" class="tich-btn tich-btn-ghost">Back</a>
        </x-slot:actions>
    </x-page-toolbar>

    <style>
        #receipt-pick-capture {
            display: none;
        }

        @media (max-width: 767.98px) {
            #receipt-pick-capture {
                display: inline-flex;
            }
        }
    </style>

    @if ($errors->any())
        <div class="tich-alert tich-alert--error tich-mt-4">
            <ul style="margin:0; padding-left:1.25rem;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="uf-form">
        <form method="POST" action="{{ route('procurement.receipts.store') }}" enctype="multipart/form-data" data-uf="ready" id="procurement-receipt-form">
            @csrf

            <div class="uf-form-section">
                <div class="uf-section-head">Receipt file</div>
                <div class="uf-section-body">
                    <input
                        type="file"
                        id="receipt_files"
                        name="files[]"
                        accept="image/jpeg,image/png,image/gif,image/webp,application/pdf"
                        multiple
                        style="position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0;"
                    >
                    <input type="hidden" name="capture_method" id="capture_method" value="{{ old('capture_method', 'upload') }}">
                    <div class="uf-field" style="grid-column: 1 / -1;">
                        <p class="tich-caption" style="margin-top:0;" id="receipt-file-hint">Attach at least one image or PDF (max {{ \App\Services\Procurement\ProcurementReceiptService::MAX_FILES }} files, 10 MB each).</p>
                        <div class="tich-flex tich-flex--wrap tich-flex--gap tich-mt-4">
                            <button type="button" class="tich-btn tich-btn-secondary" id="receipt-pick-upload">Upload document</button>
                            <button type="button" class="tich-btn tich-btn-secondary" id="receipt-pick-capture">Capture receipt</button>
                        </div>
                        <ul id="receipt-files-chosen" class="tich-caption tich-mt-4" style="margin-bottom:0; padding-left:1.25rem;"></ul>
                    </div>
                    <input
                        type="file"
                        id="receipt_capture_fallback"
                        accept="image/*"
                        capture="environment"
                        style="position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0;"
                    >
                </div>
            </div>

            <div
                id="receipt-camera-modal"
                class="tich-modal"
                aria-hidden="true"
                role="dialog"
                aria-modal="true"
                aria-labelledby="receipt-camera-modal-title"
            >
                <div class="tich-modal__backdrop" id="receipt-camera-modal-backdrop"></div>
                <div class="tich-modal__dialog">
                    <header class="tich-modal__header">
                        <h2 class="tich-h3" id="receipt-camera-modal-title" style="margin:0;">Capture receipt</h2>
                        <button type="button" class="tich-modal__close" id="receipt-camera-modal-close" aria-label="Close">&times;</button>
                    </header>
                    <div class="tich-modal__body">
                        <p class="tich-caption" style="margin-top:0;">Position the receipt in view, then take the photo.</p>
                        <video id="receipt-camera-video" playsinline autoplay muted style="display:block;width:100%;max-height:55vh;background:#0f172a;border-radius:var(--radius-md, 0.5rem);"></video>
                        <canvas id="receipt-camera-canvas" hidden></canvas>
                        <p id="receipt-camera-error" class="tich-text tich-text--danger" hidden></p>
                    </div>
                    <div class="tich-modal__footer">
                        <button type="button" class="tich-btn tich-btn-secondary" id="receipt-camera-cancel">Cancel</button>
                        <button type="button" class="tich-btn tich-btn-primary" id="receipt-camera-snap">Take photo</button>
                    </div>
                </div>
            </div>

            <div class="uf-form-section">
                <div class="uf-section-head">Details</div>
                <div class="uf-section-body">
                    <div class="uf-form-grid-2">
                        <div class="uf-field">
                            <label for="vendor_name">Vendor / shop name</label>
                            <input type="text" id="vendor_name" name="vendor_name" value="{{ old('vendor_name') }}">
                        </div>
                        <div class="uf-field">
                            <label for="supplier_id">Linked supplier</label>
                            <select id="supplier_id" name="supplier_id">
                                <option value="">None</option>
                                @foreach($suppliers as $supplier)
                                    <option value="{{ $supplier->id }}" @selected((string) old('supplier_id') === (string) $supplier->id)>{{ $supplier->supplier_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="uf-field">
                            <label for="receipt_date">Receipt date</label>
                            <input type="date" id="receipt_date" name="receipt_date" value="{{ old('receipt_date') }}">
                        </div>
                        <div class="uf-field">
                            <label for="amount">Amount</label>
                            <input type="number" id="amount" name="amount" step="0.01" min="0" value="{{ old('amount') }}">
                        </div>
                        <div class="uf-field">
                            <label for="currency">Currency</label>
                            <input type="text" id="currency" name="currency" maxlength="3" value="{{ old('currency', 'KES') }}">
                        </div>
                        <div class="uf-field">
                            <label for="payment_method">Payment method</label>
                            <select id="payment_method" name="payment_method">
                                <option value="">—</option>
                                @foreach($paymentMethods as $value => $label)
                                    <option value="{{ $value }}" @selected(old('payment_method') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="uf-field" style="grid-column: 1 / -1;">
                        <label for="notes">Notes</label>
                        <textarea id="notes" name="notes" rows="2">{{ old('notes') }}</textarea>
                    </div>
                    <div class="uf-form-actions">
                        <button type="submit" class="uf-btn uf-btn-primary">Save receipt</button>
                        <a href="{{ route('procurement.receipts.index') }}" class="uf-btn uf-btn-secondary">Cancel</a>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            var maxFiles = {{ \App\Services\Procurement\ProcurementReceiptService::MAX_FILES }};
            var input = document.getElementById('receipt_files');
            var uploadInput = input;
            var fallbackCapture = document.getElementById('receipt_capture_fallback');
            var method = document.getElementById('capture_method');
            var list = document.getElementById('receipt-files-chosen');
            var form = document.getElementById('procurement-receipt-form');
            var modal = document.getElementById('receipt-camera-modal');
            var video = document.getElementById('receipt-camera-video');
            var canvas = document.getElementById('receipt-camera-canvas');
            var cameraError = document.getElementById('receipt-camera-error');
            var stream = null;

            if (!uploadInput || !method || !list || !form) {
                return;
            }

            function isMobileReceiptView() {
                return window.matchMedia('(max-width: 767.98px)').matches;
            }

            var hint = document.getElementById('receipt-file-hint');
            if (hint) {
                hint.textContent = isMobileReceiptView()
                    ? 'Upload a file or capture with your phone camera (max ' + maxFiles + ' files, 10 MB each).'
                    : 'Upload at least one image or PDF (max ' + maxFiles + ' files, 10 MB each).';
            }

            function renderFileList() {
                list.innerHTML = '';
                var files = uploadInput.files;
                if (!files) {
                    return;
                }
                for (var i = 0; i < files.length; i++) {
                    var li = document.createElement('li');
                    li.textContent = files[i].name;
                    list.appendChild(li);
                }
            }

            function atFileLimit() {
                return uploadInput.files && uploadInput.files.length >= maxFiles;
            }

            /** Keep existing attachments and append more (camera / extra picks). */
            function appendFiles(fileList) {
                if (!fileList || fileList.length === 0) {
                    return;
                }
                if (typeof DataTransfer === 'undefined') {
                    alert('Your browser could not attach the files. Try uploading again.');
                    return;
                }
                var dt = new DataTransfer();
                var existing = uploadInput.files;
                if (existing) {
                    for (var i = 0; i < existing.length; i++) {
                        dt.items.add(existing[i]);
                    }
                }
                for (var j = 0; j < fileList.length; j++) {
                    if (dt.files.length >= maxFiles) {
                        alert('You can attach up to ' + maxFiles + ' files per receipt.');
                        break;
                    }
                    dt.items.add(fileList[j]);
                }
                uploadInput.files = dt.files;
                renderFileList();
            }

            function stopCamera() {
                if (stream) {
                    stream.getTracks().forEach(function (track) { track.stop(); });
                    stream = null;
                }
                if (video) {
                    video.srcObject = null;
                }
            }

            function closeCameraModal() {
                stopCamera();
                if (modal) {
                    modal.classList.remove('is-open');
                    modal.setAttribute('aria-hidden', 'true');
                }
                if (cameraError) {
                    cameraError.hidden = true;
                    cameraError.textContent = '';
                }
            }

            function openCameraModal() {
                if (atFileLimit()) {
                    alert('You can attach up to ' + maxFiles + ' files per receipt.');
                    return;
                }
                if (cameraError) {
                    cameraError.hidden = true;
                    cameraError.textContent = '';
                }
                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    if (fallbackCapture) {
                        fallbackCapture.click();
                    }
                    return;
                }

                var constraints = { video: { facingMode: { ideal: 'environment' } }, audio: false };
                navigator.mediaDevices.getUserMedia(constraints).catch(function () {
                    return navigator.mediaDevices.getUserMedia({ video: true, audio: false });
                }).then(function (mediaStream) {
                    stream = mediaStream;
                    video.srcObject = mediaStream;
                    modal.classList.add('is-open');
                    modal.setAttribute('aria-hidden', 'false');
                }).catch(function () {
                    if (fallbackCapture) {
                        fallbackCapture.click();
                        return;
                    }
                    if (cameraError) {
                        cameraError.hidden = false;
                        cameraError.textContent = 'Could not open the camera. Allow camera access or use Upload document.';
                    }
                });
            }

            document.getElementById('receipt-pick-upload').addEventListener('click', function () {
                method.value = 'upload';
                uploadInput.value = '';
                uploadInput.click();
            });

            document.getElementById('receipt-pick-capture').addEventListener('click', function () {
                if (!isMobileReceiptView()) {
                    return;
                }
                method.value = 'capture';
                openCameraModal();
            });

            uploadInput.addEventListener('change', function () {
                method.value = 'upload';
                renderFileList();
            });

            if (fallbackCapture) {
                fallbackCapture.addEventListener('change', function () {
                    method.value = 'capture';
                    appendFiles(fallbackCapture.files);
                    fallbackCapture.value = '';
                });
            }

            document.getElementById('receipt-camera-snap').addEventListener('click', function () {
                if (!video.videoWidth) {
                    return;
                }
                canvas.width = video.videoWidth;
                canvas.height = video.videoHeight;
                var ctx = canvas.getContext('2d');
                ctx.drawImage(video, 0, 0);
                canvas.toBlob(function (blob) {
                    if (!blob) {
                        return;
                    }
                    var name = 'receipt-' + new Date().toISOString().replace(/[:.]/g, '-').slice(0, 19) + '.jpg';
                    appendFiles([new File([blob], name, { type: 'image/jpeg' })]);
                    closeCameraModal();
                }, 'image/jpeg', 0.9);
            });

            document.getElementById('receipt-camera-cancel').addEventListener('click', closeCameraModal);
            document.getElementById('receipt-camera-modal-close').addEventListener('click', closeCameraModal);
            document.getElementById('receipt-camera-modal-backdrop').addEventListener('click', closeCameraModal);

            form.addEventListener('submit', function (e) {
                if (!uploadInput.files || uploadInput.files.length === 0) {
                    e.preventDefault();
                    alert('Attach at least one receipt image or PDF.');
                }
            });
        })();
    </script>
@endpush