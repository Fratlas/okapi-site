@extends('layouts.app')

@section('title', 'Modifier le taux de change')

@section('content')
<div class="container mx-auto px-4 py-8">
    <h1 class="text-3xl font-bold mb-6">Modifier le taux de change</h1>

    @if ($errors->any())
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('exchange-rates.dates.update', $exchangeRateDate) }}" class="bg-white p-6 rounded shadow max-w-2xl">
        @csrf
        @method('PUT')

        <div class="mb-4">
            <label class="block text-sm font-medium mb-2">Date</label>
            <input type="date" name="date" value="{{ old('date', $exchangeRateDate->date->format('Y-m-d')) }}" required class="w-full border rounded px-3 py-2">
            @error('date')
                <span class="text-red-600 text-sm">{{ $message }}</span>
            @enderror
        </div>

        <div class="mb-4">
            <label class="block text-sm font-medium mb-2">Devise</label>
            <select name="currency" required class="w-full border rounded px-3 py-2">
                <option value="">-- Sélectionner --</option>
                @foreach ($currencies as $currency)
                    <option value="{{ $currency }}" {{ old('currency', $exchangeRateDate->currency) === $currency ? 'selected' : '' }}>
                        {{ $currency }}
                    </option>
                @endforeach
            </select>
            @error('currency')
                <span class="text-red-600 text-sm">{{ $message }}</span>
            @enderror
        </div>

        <div class="mb-4">
            <label class="block text-sm font-medium mb-2">Taux vers CDF</label>
            <input type="number" name="rate_to_cdf" value="{{ old('rate_to_cdf', $exchangeRateDate->rate_to_cdf) }}" step="0.0001" required class="w-full border rounded px-3 py-2">
            <p class="text-sm text-gray-600 mt-1">Exemple: 1 USD = 2778 CDF</p>
            @error('rate_to_cdf')
                <span class="text-red-600 text-sm">{{ $message }}</span>
            @enderror
        </div>

        <div class="mb-4">
            <label class="block text-sm font-medium mb-2">Source (optionnel)</label>
            <input type="text" name="source" value="{{ old('source', $exchangeRateDate->source) }}" placeholder="Ex: API BCE, Manuel, Banque XYZ" class="w-full border rounded px-3 py-2">
            @error('source')
                <span class="text-red-600 text-sm">{{ $message }}</span>
            @enderror
        </div>

        <div class="mb-6">
            <label class="block text-sm font-medium mb-2">Notes (optionnel)</label>
            <textarea name="notes" rows="3" placeholder="Ex: Taux spécial pour contrat..." class="w-full border rounded px-3 py-2">{{ old('notes', $exchangeRateDate->notes) }}</textarea>
            @error('notes')
                <span class="text-red-600 text-sm">{{ $message }}</span>
            @enderror
        </div>

        <div class="flex gap-2">
            <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded">Mettre à jour</button>
            <a href="{{ route('exchange-rates.dates.index') }}" class="bg-gray-600 text-white px-6 py-2 rounded">Annuler</a>
        </div>
    </form>
</div>
@endsection
