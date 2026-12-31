<?php

namespace App\Http\Controllers\Publik;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $urls = [
            ['loc' => url('/'), 'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => url('/cek-formasi'), 'priority' => '0.95', 'changefreq' => 'daily'],
            ['loc' => url('/kalkulator-skd-skb'), 'priority' => '0.90', 'changefreq' => 'weekly'],
            ['loc' => url('/cpns'), 'priority' => '0.90', 'changefreq' => 'weekly'],
            ['loc' => url('/bumn'), 'priority' => '0.80', 'changefreq' => 'weekly'],
            ['loc' => url('/pppk'), 'priority' => '0.80', 'changefreq' => 'weekly'],
            ['loc' => url('/kedinasan'), 'priority' => '0.80', 'changefreq' => 'weekly'],
            ['loc' => url('/utbk'), 'priority' => '0.80', 'changefreq' => 'weekly'],
            ['loc' => url('/materi'), 'priority' => '0.85', 'changefreq' => 'weekly'],
            ['loc' => url('/alumni'), 'priority' => '0.70', 'changefreq' => 'weekly'],
            ['loc' => url('/aksi-nyata'), 'priority' => '0.70', 'changefreq' => 'monthly'],
            ['loc' => url('/produk'), 'priority' => '0.80', 'changefreq' => 'weekly'],
            ['loc' => url('/kebijakan-privasi'), 'priority' => '0.30', 'changefreq' => 'yearly'],
            ['loc' => url('/syarat-ketentuan'), 'priority' => '0.30', 'changefreq' => 'yearly'],
        ];

        $lastmod = now()->toDateString();
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as $u) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>'.e($u['loc'])."</loc>\n";
            $xml .= "    <lastmod>{$lastmod}</lastmod>\n";
            $xml .= "    <changefreq>{$u['changefreq']}</changefreq>\n";
            $xml .= "    <priority>{$u['priority']}</priority>\n";
            $xml .= "  </url>\n";
        }
        $xml .= '</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $sitemapUrl = url('/sitemap.xml');
        $content = implode("\n", [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin/',
            'Disallow: /dashboard',
            'Disallow: /ujian/',
            'Disallow: /akun/',
            'Disallow: /pembayaran/',
            '',
            "Sitemap: {$sitemapUrl}",
        ]);

        return response($content, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
