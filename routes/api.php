<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\CaocamController;

//CAOCAM-AIと連携するためのAPI
Route::post('/caocam-sync', [CaocamController::class, 'sync'])->middleware(['Ip.check']);