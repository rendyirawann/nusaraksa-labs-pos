<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

/**
 * Halaman depan produk Nusaraksa Labs POS.
 */
class LandingController extends Controller
{
    /** Lama cache daftar paket di halaman depan (detik). */
    private const PLAN_CACHE_TTL = 600;

    public function index(): View
    {
        $plans = $this->plans();
        $faqs = $this->faqs();

        return view('site.home', [
            'plans' => $plans,
            'faqs' => $faqs,
            'jsonLd' => $this->jsonLd($plans, $faqs),
        ]);
    }

    /**
     * Paket aktif untuk tabel harga, di-cache agar halaman depan tidak selalu query.
     *
     * @return Collection<int, Plan>
     */
    private function plans(): Collection
    {
        return Cache::remember('site:plans', self::PLAN_CACHE_TTL, fn () => Plan::active()->get());
    }

    /**
     * Pertanyaan yang sering diajukan calon pengguna.
     *
     * @return list<array{0:string,1:string}>
     */
    private function faqs(): array
    {
        return [
            ['Apakah perlu membeli perangkat khusus?', 'Tidak. Kasir berjalan di browser HP, tablet, atau laptop, dan ada aplikasi Android. Printer struk thermal 58 mm atau 80 mm bisa dipakai lewat dialog cetak browser.'],
            ['Bagaimana kalau internet putus sebentar?', 'Pesanan yang gagal terkirim bisa dikirim ulang tanpa membuat transaksi dobel, karena setiap pesanan membawa kode unik dari perangkat kasir.'],
            ['Apakah data toko saya terpisah dari toko lain?', 'Ya. Setiap toko hanya bisa membaca datanya sendiri, dan pembatasan itu diterapkan di server untuk web maupun aplikasi.'],
            ['Bisa dipakai untuk lebih dari satu kasir?', 'Bisa. Tambahkan staf dengan peran kasir, admin, atau dapur. Setiap kasir punya shift sendiri sehingga uang di laci bisa dicocokkan per orang.'],
            ['Apa yang terjadi setelah masa coba 14 hari?', 'Pilih paket di menu Langganan dan kirim bukti pembayaran. Data selama masa coba tetap tersimpan.'],
            ['Apakah bisa menghitung pajak dan service charge?', 'Bisa. Atur persentase PB1 dan service charge di profil toko, dan keduanya dihitung otomatis di setiap pesanan.'],
        ];
    }

    /**
     * Data terstruktur SoftwareApplication + FAQPage untuk mesin pencari.
     *
     * @param  Collection<int, Plan>  $plans
     * @param  list<array{0:string,1:string}>  $faqs
     * @return array<string, mixed>
     */
    private function jsonLd(Collection $plans, array $faqs): array
    {
        $priced = $plans->where('is_contact_only', false)->where('price_monthly', '>', 0);

        $app = [
            '@type' => 'SoftwareApplication',
            'name' => config('app.name'),
            'applicationCategory' => 'BusinessApplication',
            'operatingSystem' => 'Web, Android',
            'description' => config('seo.description'),
            'url' => route('home'),
            'publisher' => [
                '@type' => 'Organization',
                'name' => config('seo.organization.name'),
                'url' => config('seo.organization.url'),
            ],
        ];

        if ($priced->isNotEmpty()) {
            $app['offers'] = [
                '@type' => 'AggregateOffer',
                'priceCurrency' => 'IDR',
                'lowPrice' => $priced->min('price_monthly'),
                'highPrice' => $priced->max('price_monthly'),
                'offerCount' => $priced->count(),
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                $app,
                [
                    '@type' => 'FAQPage',
                    'mainEntity' => array_map(fn (array $faq) => [
                        '@type' => 'Question',
                        'name' => $faq[0],
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq[1]],
                    ], $faqs),
                ],
            ],
        ];
    }
}
