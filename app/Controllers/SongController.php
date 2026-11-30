<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;

final class SongController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();

        $this->view('songs/index', [
            'title' => 'Cancionero - Inicio',
            'user'  => Auth::user(),
        ]);
    }
}
