<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json(['application' => 'Le Gourmet API', 'status' => 'ok']));
