<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Str;
use App\Core\View;
use App\Models\Promotion;
use App\Models\Section;

final class PromotionController
{
    public function index(): string
    {
        $available = Promotion::sectionsWithPromos();
        $section = (string) ($_GET['section'] ?? '');
        if ($section !== '' && !in_array($section, $available, true)) {
            $section = '';
        }
        $chips = [];
        foreach (Section::all() as $s) {
            if (in_array($s['code'], $available, true)) {
                $chips[$s['code']] = $s['title'];
            }
        }
        if (in_array('mall', $available, true)) {
            $chips['mall'] = 'ТРЦ';
        }

        return View::page('pages/promotions', [
            'items'   => Promotion::active($section),
            'chips'   => $chips,
            'current' => $section,
        ], [
            'title'       => 'Акции и скидки',
            'h1'          => 'Акции',
            'description' => 'Действующие акции и скидки магазинов, кафе и развлечений ТРЦ «Мадагаскар» в Чебоксарах.',
            'path'        => '/promotions/',
            'robots'      => $_GET ? 'noindex, follow' : '',
            'breadcrumbs' => [['Акции', '/promotions/']],
        ]);
    }

    public function show(array $p): string
    {
        $promo = Promotion::find($p['slug']) ?? abort(404);
        // Акция закончилась — по ТЗ уводим на список (301)
        if (Promotion::isExpired($promo)) {
            redirect('/promotions/', 301);
        }
        $path = Promotion::url($promo);
        return View::page('pages/promotion', [
            'promo'  => $promo,
            'others' => Promotion::others((int) $promo['id']),
        ], [
            'title'       => $promo['seo_title'] ?: $promo['title'] . ($promo['tenant_title'] ? ' — ' . $promo['tenant_title'] : ''),
            'h1'          => $promo['seo_h1'] ?: $promo['title'],
            'description' => $promo['seo_description'] ?: Str::limit(strip_tags((string) $promo['body']), 160),
            'path'        => $path,
            'og_image'    => $promo['image'] ? base_url($promo['image'] . '-1280.webp') : null,
            'og_type'     => 'article',
            'breadcrumbs' => [['Акции', '/promotions/'], [$promo['title'], $path]],
        ]);
    }
}
