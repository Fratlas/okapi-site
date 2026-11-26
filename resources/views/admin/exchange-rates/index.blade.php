@extends('layouts.app')

@section('title', 'Taux de change')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-currency-exchange"></i> Taux de change</h2>
</div>

<div class="card mb-4">
    <div class="card-body">
        <p class="text-muted mb-0">
            <i class="bi bi-info-circle me-1"></i>
            Les taux sont exprimés <strong>par rapport au CDF</strong> : 1 unité de la devise = X CDF.
            Exemple : si 1 USD = 2778 CDF, entrez 2778 pour USD.
        </p>
    </div>
</div>

<div class="card">
    <div class="card-header">Configurer les taux (base CDF)</div>
    <div class="card-body">
        <form method="POST" action="{{ route('admin.exchange-rates.update') }}">
            @csrf
            <table class="table">
                <thead>
                    <tr>
                        <th>Devise</th>
                        <th>1 unité = X CDF</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rates as $r)
                    <tr>
                        <td><strong>{{ $r->currency }}</strong></td>
                        <td>
                            <input type="hidden" name="rates[{{ $loop->index }}][currency]" value="{{ $r->currency }}">
                            <input type="number" name="rates[{{ $loop->index }}][rate_to_cdf]" 
                                   step="0.0001" min="0.0001" class="form-control" style="max-width: 200px;"
                                   value="{{ old("rates.{$loop->index}.rate_to_cdf", $r->rate_to_cdf) }}" required>
                        </td>
                    </tr>
                    @endforeach
                    @if($rates->isEmpty())
                    <tr>
                        <td colspan="2" class="text-muted">Exécutez la migration pour initialiser les taux.</td>
                    </tr>
                    @endif
                </tbody>
            </table>
            @if($rates->isNotEmpty())
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg"></i> Enregistrer les taux
            </button>
            @endif
        </form>
    </div>
</div>
@endsection
