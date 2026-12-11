@extends('landlord.layout')

@section('title', __('Tenants'))

@section('content')
<div style="display:flex;justify-content:space-between;align-items:flex-end;gap:12px;flex-wrap:wrap;margin-bottom:14px">
    <div>
        <h1>{{ __('Entreprises hébergées') }}</h1>
        <p class="muted" style="margin:0">{{ __('Registre des tenants, abonnements et états.') }}</p>
    </div>
    <div class="actions">
        <a href="{{ route('landlord.tenants') }}" class="btn btn-outline">{{ __('Actualiser') }}</a>
    </div>
</div>

<div class="ll-grid">
    <div class="ll-stat"><div class="n">{{ $stats['total'] }}</div><div class="l">{{ __('Tenants') }}</div></div>
    <div class="ll-stat"><div class="n">{{ $stats['active'] }}</div><div class="l">{{ __('Actifs') }}</div></div>
    <div class="ll-stat"><div class="n">{{ $stats['pending'] }}</div><div class="l">{{ __('En attente') }}</div></div>
    <div class="ll-stat"><div class="n">{{ $stats['suspended'] }}</div><div class="l">{{ __('Suspendus') }}</div></div>
</div>

<div class="ll-card">
    @if($tenants->isEmpty())
        <div class="empty">{{ __('Aucun tenant enregistré. Créez-en un avec : php artisan tenancy:create') }}</div>
    @else
    <table>
        <thead>
            <tr>
                <th>{{ __('Tenant') }}</th>
                <th>{{ __('Domaine') }}</th>
                <th>{{ __('Base') }}</th>
                <th>{{ __('Offre') }}</th>
                <th>{{ __('Statut') }}</th>
                <th>{{ __('Essai') }}</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        @foreach($tenants as $tenant)
            <tr>
                <td><strong>{{ $tenant->name }}</strong><div class="muted" style="font-size:12px">{{ $tenant->id }}</div></td>
                <td>{{ $tenant->domains->pluck('domain')->implode(', ') ?: '—' }}</td>
                <td style="font-family:monospace;font-size:12px">{{ $tenant->database }}</td>
                <td>{{ $tenant->plan?->name ?? $tenant->plan?->code ?? '—' }}</td>
                <td><span class="badge {{ $tenant->status }}">{{ $tenant->status }}</span></td>
                <td>{{ $tenant->trial_ends_at?->format('d/m/Y') ?? '—' }}</td>
                <td><a href="{{ route('landlord.tenants.show', $tenant) }}" class="btn btn-outline">{{ __('Détail') }}</a></td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @endif
</div>
@endsection
