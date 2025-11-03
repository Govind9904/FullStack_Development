<?php

use App\Http\Controllers\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/


Route::post('/register', [AuthController::class, 'register']);
Route::post('/login',[AuthController::class,'login']);

// Show User
Route::get('/users',[AuthController::class,'show']);
// Add User
Route::post('/create',[AuthController::class,'create']);

// Delete
Route::delete('/delete/{id}',[AuthController::class,'delete']);

// Edit
Route::get('/edit/{id}',[AuthController::class,'edit']);

// Upate
Route::patch('/update/{id}',[AuthController::class,'update']);

//Video Upload

Route::post('/upload',[AuthController::class,'Upload']);

// Get All Cropped Videos
Route::get('/cropped-videos', [AuthController::class, 'allCroppedVideos']);

// Fetch Video

Route::get('fetch/video',[AuthController::class,'fetchVideo']);

Route::post('/crop-video', [AuthController::class, 'crop']);

// Merge Videos

Route::get('/merged', [AuthController::class, 'getMergedVideos']);
Route::post('/merge-videos', [AuthController::class, 'mergeVideos']);
