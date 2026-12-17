@php
    /** @var list<string>|null $imagePaths */
    $imagePaths = $imagePaths ?? [];
    $urls = app(\App\Services\Procurement\ProcurementItemImageService::class)->urlList($imagePaths);
@endphp

@if ($urls !== [])
    <article class="tich-card{{ isset($extraClass) ? ' '.$extraClass : '' }}">
        <h2 class="tich-h3" style="margin-top:0;">Photos</h2>
        <div class="tich-flex tich-flex--wrap" style="gap:0.75rem;">
            @foreach ($urls as $url)
                <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="tich-card" style="padding:0; overflow:hidden; max-width:10rem;">
                    <img src="{{ $url }}" alt="" style="width:10rem; height:7rem; object-fit:cover; display:block;">
                </a>
            @endforeach
        </div>
    </article>
@endif