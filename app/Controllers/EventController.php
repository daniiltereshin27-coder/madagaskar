<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Str;
use App\Core\View;
use App\Models\Event;

final class EventController
{
    public function index(): string
    {
        $page = max(1, (int) ($_GET['page'] ?? $_GET['PAGEN_1'] ?? 1));
        $past = Event::past($page);
        if ($page > 1 && !$past['items']) {
            abort(404);
        }
        return View::page('pages/events', [
            'upcoming' => $page === 1 ? Event::upcoming() : [],
            'lottery'  => $page === 1 ? Event::nextLottery() : null,
            'past'     => $past['items'],
            'total'    => $past['total'],
            'page'     => $page,
        ], [
            'title'       => 'Мероприятия в ТРЦ' . ($page > 1 ? ' — страница ' . $page : ''),
            'h1'          => 'Мероприятия в ТРЦ',
            'description' => 'Праздники, шоу, мастер-классы и розыгрыши в ТРЦ «Мадагаскар»: афиша мероприятий для всей семьи.',
            'path'        => '/events/',
            'breadcrumbs' => [['Мероприятия в ТРЦ', '/events/']],
        ]);
    }

    public function show(array $p): string
    {
        $event = Event::find($p['slug']) ?? abort(404);
        $path = Event::url($event);
        return View::page('pages/event', [
            'event'  => $event,
            'isPast' => Event::isPast($event),
            'others' => Event::others((int) $event['id']),
        ], [
            'title'       => $event['seo_title'] ?: $event['title'] . ' — ' . ru_date($event['starts_at'], true),
            'h1'          => $event['seo_h1'] ?: $event['title'],
            'description' => $event['seo_description'] ?: Str::limit($event['excerpt'] ?: strip_tags((string) $event['body']), 160),
            'path'        => $path,
            'og_image'    => $event['image'] ? base_url($event['image'] . '-1280.webp') : null,
            'og_type'     => 'article',
            'breadcrumbs' => [['Мероприятия в ТРЦ', '/events/'], [$event['title'], $path]],
            'schema'      => [[
                '@context'  => 'https://schema.org',
                '@type'     => 'Event',
                'name'      => $event['title'],
                'startDate' => date('c', strtotime($event['starts_at'])),
                'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
                'location'  => ['@type' => 'Place', 'name' => 'ТРЦ «Мадагаскар»', 'address' => setting('address')],
                'image'     => $event['image'] ? base_url($event['image'] . '-1280.webp') : null,
            ]],
        ]);
    }
}
