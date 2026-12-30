@foreach ($stores as $s)
<h3><a href="{{ route('gerai.lihat', $s) }}">HOHO Coffee {{ $s->name }}</a></h3>
<p>{{ $s->address }}. {{ collect($s->weeklyHours())->map(fn ($h) => $h['days'].' '.$h['text'])->implode(', ') }}.@if ($s->phone) WhatsApp {{ App\Support\Phone::display($s->phone) }}.@endif</p>
@endforeach
@unless (config('hoho.prototype'))
@push('kepala')
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@graph' => $stores->map(fn ($s) => array_filter([
    '@type' => 'CafeOrCoffeeShop', '@id' => route('gerai.lihat', $s), 'name' => "HOHO Coffee {$s->name}", 'url' => route('gerai.lihat', $s), 'image' => asset('gambar/bagikan.jpg'),
    'telephone' => $s->phone ? '+'.App\Support\Phone::normalize($s->phone) : null, 'priceRange' => 'Rp', 'servesCuisine' => 'Kopi', 'hasMenu' => route('menu'), 'hasMap' => $s->maps_url,
    'address' => ['@type' => 'PostalAddress', 'streetAddress' => $s->address, 'addressLocality' => 'Surabaya', 'addressRegion' => 'Jawa Timur', 'addressCountry' => 'ID'],
    'geo' => $s->latitude && ! $s->data_note ? ['@type' => 'GeoCoordinates', 'latitude' => $s->latitude, 'longitude' => $s->longitude] : null,
    'openingHoursSpecification' => $s->hours->reject(fn ($h) => $h->is_closed || ! $h->opens_at)->map(fn ($h) => ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => ['', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'][$h->weekday], 'opens' => substr($h->opens_at, 0, 5), 'closes' => substr($h->closes_at, 0, 5)])->values(),
    'potentialAction' => ['@type' => 'OrderAction', 'target' => route('menu')],
]))->values()], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush
@endunless
