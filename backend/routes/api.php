<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DishController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ReservationController;
use App\Http\Middleware\EnsureAdminKey;
use Illuminate\Support\Facades\Route;

Route::get('/categories',[CategoryController::class,'index']);
Route::get('/dishes',[DishController::class,'index']);
Route::get('/dishes/{id}',[DishController::class,'show'])->whereNumber('id');
Route::post('/orders',[OrderController::class,'store'])->middleware('throttle:30,1');
Route::post('/reservations',[ReservationController::class,'store'])->middleware('throttle:15,1');

Route::middleware(EnsureAdminKey::class)->prefix('admin')->group(function (): void {
    Route::get('/dashboard',[AdminController::class,'dashboard']);
    Route::get('/orders',[OrderController::class,'index']);
    Route::get('/orders/{id}',[OrderController::class,'show'])->whereNumber('id');
    Route::post('/categories',[CategoryController::class,'store']);
    Route::put('/categories/{id}',[CategoryController::class,'update'])->whereNumber('id');
    Route::delete('/categories/{id}',[CategoryController::class,'destroy'])->whereNumber('id');
    Route::post('/dishes',[DishController::class,'store']);
    Route::put('/dishes/{id}',[DishController::class,'update'])->whereNumber('id');
    Route::delete('/dishes/{id}',[DishController::class,'destroy'])->whereNumber('id');
    Route::put('/orders/{id}/status',[OrderController::class,'updateStatus'])->whereNumber('id');
    Route::delete('/orders/{id}',[OrderController::class,'destroy'])->whereNumber('id');
    Route::get('/reservations',[ReservationController::class,'index']);
    Route::put('/reservations/{id}/status',[ReservationController::class,'updateStatus'])->whereNumber('id');
    Route::delete('/reservations/{id}',[ReservationController::class,'destroy'])->whereNumber('id');
});
