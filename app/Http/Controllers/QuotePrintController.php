<?php

namespace App\Http\Controllers;

use App\Filament\Resources\Quotes\QuoteResource;
use App\Models\Quote;
use App\Services\BookingData;

class QuotePrintController extends Controller
{
    public function __invoke(Quote $quote, BookingData $data)
    {
        return view('itinerary.print', [
            'b' => $data->for($quote),
            'editUrl' => QuoteResource::getUrl('edit', ['record' => $quote]),
        ]);
    }
}
