<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\CurrencyService;
use Illuminate\View\View;

/** "Weather & FX" page: current weather and exchange rates for ALL countries. */
class ToolsController extends Controller
{
    public function index(): View
    {
        $countries = collect(config('countries'))
            ->map(fn ($c, $code) => ['code' => $code, 'name' => config('countries_id.'.$code, $c[0]), 'currency' => $c[1], 'currency_name' => $c[2], 'lat' => $c[3], 'lng' => $c[4]])
            ->sortBy('name')->values();

        return view('tools.index', [
            'countries' => $countries,
            'currencies' => CurrencyService::supported(),
        ]);
    }
}
