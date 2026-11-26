<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/**
 * /sitemap.xml lists every public page, so search engines find all ~2,000
 * college, degree and career pages instead of only the ones linked from
 * the homepage. /robots.txt points them at it and keeps them out of
 * account pages. Both use APP_URL, so they always name the main domain.
 */
class SitemapController extends Controller
{
    /** Pages without a database row behind them. */
    private const STATIC = ['/', '/map', '/degrees', '/careers', '/credits', '/privacy', '/terms'];

    public function sitemap(): Response
    {
        $base = rtrim(config('app.url'), '/');
        $urls = array_map(fn ($path) => ['loc' => $base.($path === '/' ? '/' : $path), 'lastmod' => null], self::STATIC);

        foreach (['colleges', 'degrees', 'careers'] as $table) {
            foreach (DB::table($table)->orderBy('id')->get(['id', 'updated_at']) as $row) {
                $urls[] = [
                    'loc' => "{$base}/{$table}/".rawurlencode($row->id),
                    'lastmod' => $row->updated_at ? substr($row->updated_at, 0, 10) : null,
                ];
            }
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as $u) {
            $xml .= '  <url><loc>'.e($u['loc']).'</loc>'.($u['lastmod'] ? "<lastmod>{$u['lastmod']}</lastmod>" : '')."</url>\n";
        }
        $xml .= "</urlset>\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8', 'Cache-Control' => 'public, max-age=3600']);
    }

    public function robots(): Response
    {
        $base = rtrim(config('app.url'), '/');
        $private = ['/admin', '/settings', '/plan', '/saved', '/search', '/login', '/register', '/forgot-password', '/reset-password', '/unsubscribe'];

        $body = "User-agent: *\n".implode("\n", array_map(fn ($p) => "Disallow: {$p}", $private))."\n\nSitemap: {$base}/sitemap.xml\n";

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
