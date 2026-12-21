<?php

use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\DirectoryController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PolicyController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/pengumuman', [AnnouncementController::class, 'index'])->name('announcements.index');
Route::get('/pengumuman/{id}-{slug}', [AnnouncementController::class, 'show'])
    ->whereNumber('id')->name('announcements.show');
Route::get('/hr-policy', [PolicyController::class, 'index'])->name('policies.index');
Route::view('/direktori', 'directory')->name('directory.index');
Route::get('/direktori/cari', DirectoryController::class)->middleware('throttle:30,1')->name('directory.search');
Route::get('/berkas/dokumen/{version}', [FileController::class, 'document'])->name('files.document');
Route::get('/berkas/lampiran/{attachment}', [FileController::class, 'attachment'])->name('files.attachment');
