@php
    /** @var list<string>|null $existingPaths */
    $existingPaths = $existingPaths ?? [];
    $existingPaths = is_array($existingPaths) ? array_values(array_filter($existingPaths)) : [];
    $files = app(\App\Services\StoredFileService::class);
@endphp

<div class="uf-field" style="grid-column: 1 / -1;">
    <label for="procurement_item_images">Photos</label>
    <input
        type="file"
        id="procurement_item_images"
        name="images[]"
        accept="image/jpeg,image/png,image/gif,image/webp"
        multiple
    >
    <span class="uf-hint">Optional. Up to {{ \App\Services\Procurement\ProcurementItemImageService::MAX_IMAGES }} images (JPEG, PNG, GIF, WebP). Max 5 MB each.</span>

    @if ($existingPaths !== [])
        <div class="tich-mt-4">
            <p class="tich-caption" style="margin-bottom:0.5rem;">Current photos — tick to remove when saving</p>
            <div class="tich-flex tich-flex--wrap" style="gap:0.75rem;">
                @foreach ($existingPaths as $path)
                    @php $url = $files->url($path); @endphp
                    @if ($url)
                        <label class="tich-card" style="padding:0.5rem; max-width:8rem; cursor:pointer;">
                            <input type="checkbox" name="remove_image_paths[]" value="{{ $path }}" style="margin-bottom:0.35rem;">
                            <img src="{{ $url }}" alt="" style="width:100%; height:5rem; object-fit:cover; border-radius:0.25rem; display:block;">
                        </label>
                    @endif
                @endforeach
            </div>
        </div>
    @endif
</div>