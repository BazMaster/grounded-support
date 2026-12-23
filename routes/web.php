<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

// The Vue app decides which page to show.
Route::get('/{page?}', function () {
    $index = public_path('ui/index.html');
    abort_unless(is_file($index), 503, 'The interface is not built.');

    return response()->file($index, ['Content-Type' => 'text/html; charset=utf-8']);
})->where('page', 'quality');
