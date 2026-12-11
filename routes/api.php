<?php

use App\Http\Controllers\Api\FormApiController;
use Illuminate\Support\Facades\Route;

/*
 * 外部フォームからのログ受信（URL: /api/form）
 * GET は旧システム互換のため受け付けるが、保存はしない（ファイルログのみ）
 */
Route::post('form', [FormApiController::class, 'store']);
Route::get('form', [FormApiController::class, 'store']);
