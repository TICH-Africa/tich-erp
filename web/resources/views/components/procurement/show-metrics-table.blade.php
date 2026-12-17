@props(['metrics'])

<article {{ $attributes->merge(['class' => 'tich-card tich-table-panel tich-mt-6']) }}>
    <div class="tich-table-wrap">
        <table class="tich-admin-table">
            <thead>
                <tr>
                    @foreach ($metrics as $metric)
                        <th scope="col">{{ $metric['label'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                <tr>
                    @foreach ($metrics as $metric)
                        <td>{{ $metric['value'] }}</td>
                    @endforeach
                </tr>
            </tbody>
        </table>
    </div>
</article>