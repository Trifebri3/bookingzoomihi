<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'app' => config('app.name'),
        'sso_portal' => config('services.in_portal.url'),
    ]);
});

Route::middleware('auth')->get('/me', function (Request $request) {
    return response()->json([
        'user' => $request->user(),
        'portal' => $request->session()->get('in_portal_user', []),
    ]);
});
