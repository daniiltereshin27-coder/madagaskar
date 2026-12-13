<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\DB;

/** /sitemap.xml (разделы, страницы, арендаторы, действующие акции и мероприятия) и /robots.txt. */
final class SitemapController
{
    public function index(): string
    {
        $urls = ['/', '/promotions/', '/events/', '/tenant/', '/advertising/', '/contacts/', '/privacy/'];
        foreach (DB::all('SELECT code FROM sections ORDER BY sort') as $s) {
            $urls[] = '/' . $s['code'] . '/';
        }
        foreach (DB::all('SELECT t.slug, s.code FROM tenants t JOIN sections s ON s.id = t.section_id WHERE t.active = 1 ORDER BY s.sort, t.title') as $t) {
            $urls[] = '/' . $t['code'] . '/' . $t['slug'] . '/';
        }
        foreach (DB::all('SELECT slug FROM promotions WHERE active = 1 AND date_to >= ? ORDER BY date_to', [date('Y-m-d')]) as $p) {
            $urls[] = '/promotions/' . $p['slug'] . '/';
        }
        foreach (DB::all('SELECT slug FROM events WHERE active = 1 ORDER BY id DESC') as $ev) {
            $urls[] = '/events/' . $ev['slug'] . '/';
        }
        header('Content-Type: application/xml; charset=utf-8');
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach (array_unique($urls) as $u) {
            $xml .= '  <url><loc>' . htmlspecialchars(base_url($u), ENT_XML1) . '</loc></url>' . "\n";
        }
        return $xml . '</urlset>' . "\n";
    }

    public function robots(): string
    {
        header('Content-Type: text/plain; charset=utf-8');
        $host = (string) parse_url(base_url('/'), PHP_URL_HOST);
        if (Config::get('noindex')) {
            // Сайт закрыт от индексации (config.php → noindex): до запуска
            return "User-agent: *\nDisallow: /\n";
        }
        return "User-agent: *\nDisallow: /admin/\nDisallow: /forms/\nDisallow: /search/\nDisallow: /dev/\n\nHost: " . $host . "\nSitemap: " . base_url('/sitemap.xml') . "\n";
    }
}
