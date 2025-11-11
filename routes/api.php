<?php

use App\Http\Controllers\FileUploadController;
use Illuminate\Support\Facades\Route;

Route::get('/file-uploads', [FileUploadController::class, 'index']);
Route::post('/file-uploads', [FileUploadController::class, 'store']);
