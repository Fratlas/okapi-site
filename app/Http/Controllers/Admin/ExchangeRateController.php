<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ExchangeRate;
use Illuminate\Http\Request;

class ExchangeRateController extends Controller
{
    /**
     * Afficher et gérer les taux de change (base CDF).
     */
    public function index()
    {
        $rates = ExchangeRate::orderBy('currency')->get();
        return view('admin.exchange-rates.index', compact('rates'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'rates' => 'required|array',
            'rates.*.currency' => 'required|string|max:5',
            'rates.*.rate_to_cdf' => 'required|numeric|min:0.0001',
        ]);

        foreach ($validated['rates'] as $r) {
            ExchangeRate::updateOrCreate(
                ['currency' => $r['currency']],
                ['rate_to_cdf' => $r['rate_to_cdf']]
            );
        }

        ExchangeRate::clearCache();

        return redirect()->route('admin.exchange-rates.index')
            ->with('success', 'Taux de change mis à jour. Tous les montants sont exprimés par rapport au CDF (1 CDF = 1).');
    }
}
