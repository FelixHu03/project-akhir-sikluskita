<div class="sk-table-scroll" role="region" aria-label="{{ $label }}" tabindex="0">
    <table>
        <caption class="sr-only">{{ $label }}</caption>
        <thead><tr><th scope="col">Fasilitas</th>@foreach($plans as $plan)<th scope="col">{{ $plan['name'] }}</th>@endforeach</tr></thead>
        <tbody>
            @if (isset($plans[0]['pickup']))
                <tr><th scope="row">Pengambilan sampah per minggu</th>@foreach($plans as $plan)<td>{{ $plan['pickup'] }} kali</td>@endforeach</tr>
            @endif
            @foreach ($features as $key => $label)
                <tr>
                    <th scope="row">{{ $label }}</th>
                    @foreach ($plans as $plan)
                        <td><span aria-hidden="true">{{ in_array($key, $plan['features'], true) ? '✓' : '—' }}</span><span class="sr-only">{{ in_array($key, $plan['features'], true) ? 'Tersedia' : 'Tidak tersedia' }}</span></td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
