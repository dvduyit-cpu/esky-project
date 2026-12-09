<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PortalController as P;
Route::get('/',[P::class,'home'])->name('home');
Route::get('/khoa-hoc',[P::class,'courses']);
Route::get('/khoa-hoc/{id}',[P::class,'course']);
Route::get('/tin-tuc',[P::class,'news']);
Route::get('/tin-tuc/{id}',[P::class,'post']);
Route::get('/lich-thi',[P::class,'exams']);
Route::get('/dang-ky',[P::class,'register']);
Route::post('/dang-ky',[P::class,'saveRegistration'])->middleware('throttle:10,1');
Route::get('/lien-he',[P::class,'contact']);
Route::get('/nop-ho-so',[P::class,'apply']);
Route::post('/nop-ho-so',[P::class,'saveApplication'])->middleware('throttle:5,1');
Route::get('/tra-cuu-ho-so',[P::class,'lookup']);
Route::post('/tra-cuu-ho-so',[P::class,'findApplication'])->middleware('throttle:5,1');
Route::get('/login',[P::class,'login'])->name('login');
Route::post('/login',[P::class,'authenticate'])->middleware('throttle:5,1');
Route::post('/logout',[P::class,'logout'])->middleware('auth');
Route::middleware('auth')->prefix('admin')->group(function(){
 Route::get('/',[P::class,'admin']);
 Route::get('/file/{id}',[P::class,'download']);
 Route::get('/export/{id}',[P::class,'export']);
 Route::get('/export-list',[P::class,'exportList']);
 Route::get('/{type}',[P::class,'manage']);
 Route::post('/{type}',[P::class,'saveAdmin']);
 Route::post('/{type}/{id}',[P::class,'updateAdmin']);
});
