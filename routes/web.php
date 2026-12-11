<?php

use Illuminate\Support\Facades\Route;

// クローズドなアプリのため、トップ画面は表示しない（関係者は /admin からログイン）
Route::get('/', function () {
    abort(404);
});
