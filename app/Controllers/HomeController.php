<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;

final class HomeController
{
    public function index(): string
    {
        // Полная главная (10 блоков) — шаг 2
        return View::page('pages/home', [], [
            'title' => '',
            'path'  => '/',
        ]);
    }
}
