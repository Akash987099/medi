<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\GalleryController;
use App\Http\Controllers\API\AboutController;
use App\Http\Controllers\API\ServicesController;
use App\Http\Controllers\API\VideoController;
use App\Http\Controllers\API\BlogController;
use App\Http\Controllers\API\SliderController;
use App\Http\Controllers\API\SettingController;
use App\Http\Controllers\API\ReviewController;
use App\Http\Controllers\API\SocialController;
use App\Http\Controllers\API\ContactController;
use App\Http\Controllers\CommonController;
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

Route::middleware('api.token')->get('/user', function (Request $request) {
    return $request->user();
});

Route::get('list/{category_url}', [CommonController::class, 'categoryData']);

Route::prefix('common')->controller(CommonController::class)->group(function () {
    Route::get('definitions', 'definitions');
    Route::get('categories', 'categories');
    Route::get('doctors', 'doctors');
    Route::get('hospitals', 'hospitals');
    Route::get('services', 'services');
});


Route::middleware('check.api')->group(function () {
    Route::post('contact', [ContactController::class, 'store']);
    Route::get('galleries', [GalleryController::class, 'galleries']);
    Route::get('about-us', [AboutController::class, 'AboutUs']);
    Route::get('services', [ServicesController::class, 'services']);
    Route::get('service/{slug}', [ServicesController::class, 'serviceDetails']);
    Route::get('videos', [VideoController::class, 'videos']);
    Route::get('blogs', [BlogController::class, 'blogs']);
    Route::get('blog/{slug}', [BlogController::class, 'blogDetails']);
    Route::get('sliders', [SliderController::class, 'sliders']);
    Route::get('setting', [SettingController::class, 'setting']);
    Route::get('reviews', [ReviewController::class, 'reviews']);
    Route::get('socials', [SocialController::class, 'socials']);
});
