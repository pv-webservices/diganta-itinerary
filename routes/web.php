<?php

use App\Http\Controllers\QuotePrintController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

// Print view of an itinerary: staff press "Download PDF" and Chrome saves it.
Route::get('/quotes/{quote}/print', QuotePrintController::class)
    ->middleware('auth')
    ->name('quotes.print');
