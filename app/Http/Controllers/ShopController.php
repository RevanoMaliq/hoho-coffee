<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\GroupOrder;
use App\Models\Product;
use App\Models\Store;
use App\Services\Catalog;
use App\Support\Artwork;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

/**
 * Halaman pembeli. Tampilannya digambar aplikasi di resources/app, sedangkan server menanam datanya
 * dan mengirim judul, ringkasan, serta teks yang bisa dibaca mesin pencari di setiap alamat.
 */
class ShopController extends Controller
{
    public function __construct(private readonly Catalog $catalog) {}

    public function home(): View
    {
        $stores = $this->activeStores();
        $shown = $stores->firstWhere('slug', 'tunjungan') ?? $stores->first();

        return $this->page('beranda', null, 'Kopi, matcha, dan camilan di '.terbilang($stores->count()).' gerai HOHO Coffee di Surabaya: '.berderet($stores->pluck('name')).'. Pesan dari ponsel, lalu ambil tanpa antre, minum di meja, atau minta diantar.', [
            'stores' => $stores, 'shown' => $shown, 'status' => $shown?->statusNow(),
            // Gambar muka diunduh sejak awal, sesuai cahaya di gerai pada jam ini.
            'cover' => $shown ? 'gerai-'.Artwork::shopPhase($shown) : null,
        ]);
    }

    public function order(): View
    {
        $stores = $this->activeStores();

        return $this->page('pesan', 'Pesan', 'Pesan HOHO Coffee dari ponsel di '.berderet($stores->pluck('name')).' Surabaya. Pilih racikannya, bayar QRIS, ambil tanpa antre.', [
            'stores' => $stores,
            'products' => Product::query()->active()->where('is_favorite', true)->get(),
        ]);
    }

    public function menu(): View
    {
        return $this->page('menu', 'Menu dan harga', 'Daftar menu dan harga HOHO Coffee: kopi susu, matcha, cokelat, minuman segar, dan camilan. Pesan langsung dari ponsel.', [
            'categories' => Category::query()->orderBy('sort')->with(['products' => fn ($q) => $q->active()])->get(),
        ]);
    }

    public function product(Product $product): View
    {
        abort_unless($product->is_active, 404);

        return $this->page('produk', $product->name, trim("{$product->description} ".rupiah($product->price).' di HOHO Coffee Surabaya.'), ['product' => $product]);
    }

    public function stores(): View
    {
        return $this->page('gerai', 'Gerai di Surabaya', 'Alamat, jam buka, dan nomor WhatsApp HOHO Coffee di Tunjungan, G-Walk Citraland, dan Supermall PTC.', ['stores' => $this->activeStores()]);
    }

    public function store(Store $store): View
    {
        abort_unless($store->is_active, 404);
        $hours = $store->load('hours')->weeklyHours();

        return $this->page('gerai', "HOHO Coffee {$store->name}", "{$store->address}. Buka ".mb_strtolower(collect($hours)->map(fn (array $h) => "{$h['days']} {$h['text']}")->implode(', ')).'.', ['stores' => collect([$store])]);
    }

    public function notes(): View
    {
        return $this->page('catatan', 'Asal data', 'Sumber menu, harga, dan data gerai di website ini, serta bagian yang masih perlu dipastikan.');
    }

    public function privacy(): View
    {
        return $this->page('privasi', 'Privasi', 'Data apa saja yang disimpan dan dikirim saat memesan.');
    }

    /** Keranjang, pesanan, kartu, dan halaman pribadi lain. */
    public function app(): View
    {
        return $this->page('pribadi', null, 'Pesan HOHO Coffee dari ponsel.', ['private' => true]);
    }

    /** Tautan pesan bareng disebar ke grup WhatsApp, jadi kartunya menyebut siapa yang mengajak dan dari gerai mana. */
    public function group(string $token): View
    {
        $group = GroupOrder::query()->with(['store', 'members'])->firstWhere('token', $token);
        $host = $group?->members->firstWhere('is_host', true)?->name;

        return $this->page('pribadi', $host ? $group->title : null, $host
            ? "{$host} mengajakmu memesan dari HOHO Coffee {$group->store->name}. Pilih minumanmu di sini."
            : 'Pesan HOHO Coffee dari ponsel.', ['private' => true]);
    }

    public function manifest(): JsonResponse
    {
        return response()->json([
            'id' => '/', 'name' => config('hoho.prototype') ? 'HOHO Coffee (prototipe)' : 'HOHO Coffee', 'short_name' => 'HOHO', 'description' => 'Pesan HOHO Coffee dari ponsel.',
            'lang' => 'id', 'start_url' => '/pesan?dari=layar-utama', 'scope' => '/', 'display' => 'standalone', 'orientation' => 'portrait',
            'background_color' => '#788c6d', 'theme_color' => '#788c6d', 'categories' => ['food', 'shopping'],
            'icons' => [
                ['src' => '/ikon/192.png', 'sizes' => '192x192', 'type' => 'image/png'],
                ['src' => '/ikon/512.png', 'sizes' => '512x512', 'type' => 'image/png'],
                ['src' => '/ikon/penuh-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
            'shortcuts' => [
                ['name' => 'Pesan sekarang', 'url' => '/menu', 'icons' => [['src' => '/ikon/192.png', 'sizes' => '192x192']]],
                ['name' => 'Pesanan saya', 'url' => '/pesanan', 'icons' => [['src' => '/ikon/192.png', 'sizes' => '192x192']]],
                ['name' => 'Kartu setia', 'url' => '/kartu', 'icons' => [['src' => '/ikon/192.png', 'sizes' => '192x192']]],
            ],
        ], headers: ['Content-Type' => 'application/manifest+json', 'Cache-Control' => 'public, max-age=3600'], options: JSON_UNESCAPED_SLASHES);
    }

    public function sitemap(): Response
    {
        $urls = collect(['beranda', 'pesan', 'menu', 'gerai', 'privasi'])->map(fn (string $name) => ['loc' => route($name)])
            ->concat(Store::query()->active()->get()->map(fn (Store $s) => ['loc' => route('gerai.lihat', $s), 'lastmod' => $s->updated_at?->toDateString()]))
            ->concat(Product::query()->active()->get()->map(fn (Product $p) => ['loc' => route('menu.lihat', $p), 'lastmod' => $p->updated_at?->toDateString()]));

        return response()->view('sitemap', ['urls' => $urls])->header('Content-Type', 'application/xml');
    }

    public function robots(): Response
    {
        $lines = config('hoho.prototype')
            ? ['User-agent: *', 'Disallow: /']
            : ['User-agent: *', 'Disallow: /kelola', 'Disallow: /api/', 'Disallow: /keranjang', 'Disallow: /pesanan', 'Disallow: /bareng/', 'Disallow: /m/', '', 'Sitemap: '.route('sitemap')];

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain');
    }

    /** @param array<string, mixed> $data */
    private function page(string $view, ?string $title, string $description, array $data = []): View
    {
        return view("toko.{$view}", [
            'title' => $title, 'description' => $description, 'private' => false,
            'catalog' => $this->catalog->json(),
            ...$data,
        ]);
    }

    /** @return Collection<int, Store> */
    private function activeStores(): Collection
    {
        return Store::query()->active()->with('hours')->get();
    }
}
