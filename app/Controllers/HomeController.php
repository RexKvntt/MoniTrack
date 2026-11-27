<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\Dashboard;
use DateTimeImmutable;
use DateTimeZone;

final class HomeController
{
    public function index(): void
    {
        if (!Auth::check()) {
            View::render('landing/index');
            return;
        }

        View::render('home/index', [
            'user' => Auth::user(),
            'dashboard' => Dashboard::dataForUser(
                Auth::user()['user_id'],
                new DateTimeImmutable('today', new DateTimeZone('Asia/Manila'))
            ),
            'message' => flash('success'),
        ]);
    }
}
