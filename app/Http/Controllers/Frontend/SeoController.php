<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

/**
 * robots.txt dan sitemap.xml dinamis.
 *
 * Di luar production seluruh situs ditutup dari crawler agar local/staging
 * tidak ikut terindeks.
 */
class SeoController extends Controller
{
    public function robots(): Response
    {
        $indexable = app()->isProduction() || config('seo.index_non_production');

        $lines = $indexable
            ? [
                'User-agent: *',
                'Allow: /',
                'Disallow: /admin',
                'Disallow: /api',
                'Disallow: /daftar/berhasil',
                '',
                'Sitemap: ' . route('sitemap'),
            ]
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lines) . "\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(): Response
    {
        $xml = Cache::remember('site:sitemap', 3600, function () {
            $urls = [
                ['loc' => route('home'), 'priority' => '1.0', 'changefreq' => 'weekly'],
                ['loc' => route('signup'), 'priority' => '0.8', 'changefreq' => 'monthly'],
            ];
            $lastmod = now()->toDateString();

            $body = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
                . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
            foreach ($urls as $url) {
                $body .= '  <url><loc>' . e($url['loc']) . '</loc><lastmod>' . $lastmod . '</lastmod>'
                    . '<changefreq>' . $url['changefreq'] . '</changefreq><priority>' . $url['priority'] . "</priority></url>\n";
            }

            return $body . '</urlset>' . "\n";
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
