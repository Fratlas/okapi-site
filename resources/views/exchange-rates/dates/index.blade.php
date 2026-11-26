@extends('layouts.app')

@section('title', 'Taux de change par date')

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold">Taux de change à dates spécifiques</h1>
        <a href="{{ route('exchange-rates.dates.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded">
            + Ajouter un taux
        </a>
    </div>

    @if ($message = Session::get('success'))
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            {{ $message }}
        </div>
    @endif

    <!-- Filtres -->
    <form method="GET" class="mb-6 bg-gray-50 p-4 rounded">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium mb-1">Devise</label>
                <select name="currency" class="w-full border rounded px-3 py-2">
                    <option value="">Toutes les devises</option>
                    @foreach ($currencies as $currency)
                        <option value="{{ $currency }}" {{ request('currency') === $currency ? 'selected' : '' }}>
                            {{ $currency }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Du</label>
                <input type="date" name="date_from" value="{{ request('date_from') }}" class="w-full border rounded px-3 py-2">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Au</label>
                <input type="date" name="date_to" value="{{ request('date_to') }}" class="w-full border rounded px-3 py-2">
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full bg-gray-600 text-white px-3 py-2 rounded">Filtrer</button>
            </div>
        </div>
    </form>

    <!-- Tableau -->
    <div class="overflow-x-auto bg-white rounded shadow">
        <table class="w-full">
            <thead class="bg-gray-100 border-b">
                <tr>
                    <th class="px-4 py-3 text-left">Date</th>
                    <th class="px-4 py-3 text-left">Devise</th>
                    <th class="px-4 py-3 text-right">Taux vers CDF</th>
                    <th class="px-4 py-3 text-left">Source</th>
                    <th class="px-4 py-3 text-left">Notes</th>
                    <th class="px-4 py-3 text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rates as $rate)
                    <tr class="border-b hover:bg-gray-50">
                        <td class="px-4 py-3">{{ $rate->date->format('d/m/Y') }}</td>
                        <td class="px-4 py-3">
                            <span class="bg-blue-100 text-blue-800 px-2 py-1 rounded text-sm font-medium">
                                {{ $rate->currency }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right font-mono">{{ number_format($rate->rate_to_cdf, 4, ',', ' ') }}</td>
                        <td class="px-4 py-3 text-sm text-gray-600">{{ $rate->source ?? '-' }}</td>
                        <td class="px-4 py-3 text-sm text-gray-600">{{ $rate->notes ? substr($rate->notes, 0, 50) . '...' : '-' }}</td>
                        <td class="px-4 py-3 text-center">
                            <a href="{{ route('exchange-rates.dates.edit', $rate) }}" class="text-blue-600 hover:text-blue-900 mr-3">Modifier</a>
                            <form method="POST" action="{{ route('exchange-rates.dates.destroy', $rate) }}" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-600 hover:text-red-900"
                                    onclick="return confirm('Êtes-vous sûr ?')">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-gray-500">
                            Aucun taux de change enregistré.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="mt-6">
        {{ $rates->links() }}
    </div>
</div>
@endsection
