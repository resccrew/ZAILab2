<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PageController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\TimetableController;
//( NivoSlider)
Route::get('/', [PageController::class, 'home'])->name('home');

// (Lightbox + post)
Route::get('/gallery', [GalleryController::class, 'index'])->name('gallery');
Route::post('/gallery/upload', [GalleryController::class, 'upload'])->name('gallery.upload');

//(CKEditor)
Route::get('/editor', [PageController::class, 'editor'])->name('editor');
Route::post('/editor/save', [PageController::class, 'saveEditor'])->name('editor.save');

//(Form + Map)
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::post('/contact/send', [PageController::class, 'sendMail'])->name('contact.send');

//(Timetable)
Route::get('/timetable', [TimetableController::class, 'index'])->name('timetable');

//(Quick access)
Route::get('/show/login', [PageController::class, 'showLogin'])->name('show.login');
Route::get('/show/email-event', [PageController::class, 'showEmailEvent'])->name('show.email.event');
Route::get('/show/email-access', [PageController::class, 'showEmailAccess'])->name('show.email.access');
Route::get('/show/directory', [PageController::class, 'showDirectory'])->name('show.directory');
