<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Str;
use App\Core\View;
use App\Models\Promotion;
use App\Models\Section;
use App\Models\Tenant;

/** Каталог арендаторов: один шаблон для магазинов, еды, развлечений и услуг. */
final class CatalogController
{
    public function index(array $p): string
    {
        $section = Section::byCode($p['section']) ?? abort(404);
        $this->redirectLegacyQuery();

        $floor = array_key_exists((string) ($_GET['floor'] ?? ''), Section::FLOORS) ? (string) $_GET['floor'] : '';
        $categories = Section::categories((int) $section['id'], $floor);
        $filters = [
            'floor' => $floor,
            'cat'   => in_array($_GET['cat'] ?? '', array_column($categories, 'slug'), true) ? (string) $_GET['cat'] : '',
            'sort'  => array_key_exists((string) ($_GET['sort'] ?? ''), Tenant::SORTS) ? (string) $_GET['sort'] : 'az',
        ];
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $result = Tenant::paginate((int) $section['id'], $filters, $page);
        if ($page > 1 && !$result['items']) {
            abort(404);
        }

        $path = '/' . $section['code'] . '/';
        $title = $section['seo_h1'] ?: $section['title'];
        return View::page('pages/catalog', [
            'section'    => $section,
            'categories' => $categories,
            'filters'    => $filters,
            'items'      => $result['items'],
            'total'      => $result['total'],
            'page'       => $page,
            'path'       => $path,
        ], [
            'title'       => $section['seo_title'] ?: $section['title'],
            'h1'          => $title,
            'description' => $section['seo_description'],
            'path'        => $path,
            // Отфильтрованные варианты — не отдельные страницы: canonical на чистый адрес раздела
            'robots'      => $_GET ? 'noindex, follow' : '',
            'breadcrumbs' => [[$section['title'], $path]],
        ]);
    }

    public function floor(array $p): string
    {
        $floor = $p['floor'];
        $title = Section::floorLabel($floor);
        $path = '/floors/' . $floor . '/';
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $result = Tenant::paginate(null, ['floor' => $floor], $page);
        if ($page > 1 && !$result['items']) {
            abort(404);
        }
        return View::page('pages/floor', $result + compact('floor', 'page', 'path'), [
            'title' => $title,
            'path' => $path,
            'robots' => 'noindex, follow',
            'breadcrumbs' => [[$title, $path]],
        ]);
    }

    public function show(array $p): string
    {
        $tenant = Tenant::find($p['section'], $p['slug']) ?? abort(404);
        $section = Section::byCode($p['section']);
        $path = Tenant::url($tenant);
        $floor = Section::floorLabel((string) $tenant['floor']);

        return View::page('pages/tenant', [
            'tenant'  => $tenant,
            'section' => $section,
            'promos'  => Promotion::byTenant((int) $tenant['id']),
            'similar' => Tenant::similar($tenant, 4, $related),
            'similarRelated' => $related,
        ], [
            'title'       => $tenant['seo_title'] ?: $tenant['title'] . ' — ' . mb_strtolower($section['title']) . ', ' . $floor,
            'h1'          => $tenant['seo_h1'] ?: $tenant['title'],
            'description' => $tenant['seo_description'] ?: Str::limit(
                $tenant['excerpt'] ?: $tenant['title'] . ' в ТРЦ «Мадагаскар» (Чебоксары), ' . $floor . '. ' . strip_tags((string) $tenant['description']),
                160
            ),
            'path'        => $path,
            'og_image'    => $tenant['photo'] ? base_url($tenant['photo'] . '-1280.webp') : null,
            'breadcrumbs' => [[$section['title'], '/' . $section['code'] . '/'], [$tenant['title'], $path]],
        ]);
    }

    /** Старые параметры фильтра Битрикса → новые GET-параметры (301). */
    private function redirectLegacyQuery(): void
    {
        $legacy = array_filter(array_keys($_GET), static fn ($k) => $k === 'set_filter' || $k === 'PAGEN_1' || str_starts_with((string) $k, 'arrFilter'));
        if (!$legacy) {
            return;
        }
        $q = array_diff_key($_GET, array_flip($legacy));
        if (!empty($_GET['PAGEN_1']) && (int) $_GET['PAGEN_1'] > 1) {
            $q['page'] = (int) $_GET['PAGEN_1'];
        }
        redirect(current_path() . ($q ? '?' . http_build_query($q) : ''), 301);
    }
}
