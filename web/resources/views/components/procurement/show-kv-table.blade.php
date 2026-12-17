@props(['title'])

<article {{ $attributes->merge(['class' => 'tich-card tich-table-panel']) }}>
    <h2 class="tich-h3" style="margin-top:0;">{{ $title }}</h2>
    <div class="tich-table-wrap tich-mt-4">
        <table class="tich-admin-table">
            <thead>
                <tr>
                    <th scope="col">Field</th>
                    <th scope="col">Value</th>
                </tr>
            </thead>
            <tbody>
                {{ $slot }}
            </tbody>
        </table>
    </div>
</article>