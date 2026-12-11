@extends('landlord.layout')

@section('title', $tenant->name)

@section('content')
<div style="margin-bottom:14px">
    <a href="{{ route('landlord.tenants') }}">&larr; {{ __('Retour à la liste') }}</a>
    <h1 style="margin-top:10px">{{ $tenant->name }} <span class="badge {{ $tenant->status }}">{{ $tenant->status }}</span></h1>
    <p class="muted" style="margin:0">{{ $tenant->company_name ?: $tenant->id }}</p>
</div>

<div class="ll-grid" style="grid-template-columns:repeat(2,minmax(0,1fr))">
    <div class="ll-card">
        <h2>{{ __('Identité') }}</h2>
        <dl class="kv">
            <dt>{{ __('Identifiant') }}</dt><dd>{{ $tenant->id }}</dd>
            <dt>{{ __('Domaines') }}</dt><dd>{{ $tenant->domains->pluck('domain')->implode(', ') ?: '—' }}</dd>
            <dt>{{ __('Base de données') }}</dt><dd style="font-family:monospace">{{ $tenant->database }}</dd>
            <dt>{{ __('Offre') }}</dt><dd>{{ $tenant->plan?->name ?? '—' }}</dd>
            <dt>{{ __('E-mail') }}</dt><dd>{{ $tenant->email ?: '—' }}</dd>
            <dt>{{ __('Téléphone') }}</dt><dd>{{ $tenant->phone ?: '—' }}</dd>
            <dt>{{ __('Créé le') }}</dt><dd>{{ $tenant->created_at?->format('d/m/Y H:i') }}</dd>
            <dt>{{ __('Essai jusqu\'au') }}</dt><dd>{{ $tenant->trial_ends_at?->format('d/m/Y') ?? '—' }}</dd>
        </dl>
    </div>

    <div class="ll-card">
        <h2>{{ __('Actions') }}</h2>
        <div class="actions">
            @if(in_array($tenant->status, ['pending', 'provisioning'], true))
            <form method="POST" action="{{ route('landlord.tenants.provision', $tenant) }}">@csrf
                <button type="submit" class="btn btn-primary">{{ __('Provisionner la base') }}</button>
            </form>
            @endif
            @if($tenant->status !== 'suspended')
            <form method="POST" action="{{ route('landlord.tenants.suspend', $tenant) }}">@csrf
                <button type="submit" class="btn btn-danger">{{ __('Suspendre') }}</button>
            </form>
            @endif
            @if($tenant->status !== 'active')
            <form method="POST" action="{{ route('landlord.tenants.activate', $tenant) }}">@csrf
                <button type="submit" class="btn btn-gold">{{ __('Réactiver') }}</button>
            </form>
            @endif
        </div>
        <p class="muted" style="margin-top:14px;font-size:12px">
            {{ __('La provision de la base et les migrations se font en ligne de commande (tenancy:provision, tenancy:activate).') }}
        </p>
    </div>
</div>

<div class="ll-card">
    <h2>{{ __('Abonnements') }}</h2>
    @if($tenant->subscriptions->isEmpty())
        <div class="empty">{{ __('Aucun abonnement.') }}</div>
    @else
    <table>
        <thead><tr><th>#</th><th>{{ __('Offre') }}</th><th>{{ __('Statut') }}</th><th>{{ __('Cycle') }}</th><th>{{ __('Début') }}</th><th>{{ __('Fin') }}</th></tr></thead>
        <tbody>
        @foreach($tenant->subscriptions as $subscription)
            <tr>
                <td>{{ $subscription->id }}</td>
                <td>{{ $subscription->plan?->name ?? $subscription->plan_id }}</td>
                <td>{{ $subscription->status }}</td>
                <td>{{ $subscription->billing_cycle }}</td>
                <td>{{ $subscription->starts_at?->format('d/m/Y') ?? '—' }}</td>
                <td>{{ $subscription->ends_at?->format('d/m/Y') ?? '—' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @endif
</div>

<div class="ll-card">
    <h2>{{ __('Factures d\'abonnement') }}</h2>
    <div class="actions" style="margin-bottom:12px">
        <form method="POST" action="{{ route('landlord.tenants.invoices.generate', $tenant) }}">@csrf
            <button type="submit" class="btn btn-gold">{{ __('Générer la facture du mois') }}</button>
        </form>
    </div>
    @if($tenant->invoices->isEmpty())
        <div class="empty">{{ __('Aucune facture.') }}</div>
    @else
    <table>
        <thead><tr><th>{{ __('Numéro') }}</th><th>{{ __('Statut') }}</th><th>{{ __('Montant TTC') }}</th><th>{{ __('Échéance') }}</th><th>{{ __('Payée le') }}</th></tr></thead>
        <tbody>
        @foreach($tenant->invoices->sortByDesc('id') as $invoice)
            <tr>
                <td style="font-family:monospace">{{ $invoice->number }}</td>
                <td><span class="badge {{ $invoice->status === 'paid' ? 'active' : ($invoice->status === 'overdue' ? 'suspended' : 'pending') }}">{{ $invoice->status }}</span></td>
                <td>{{ number_format((float) $invoice->total, 0, ',', ' ') }} {{ $invoice->currency }}</td>
                <td>{{ $invoice->due_at?->format('d/m/Y') ?? '—' }}</td>
                <td>{{ $invoice->paid_at?->format('d/m/Y') ?? '—' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @endif
</div>

<div class="ll-card">
    <h2>{{ __('Provisioning') }}</h2>
    @if($tenant->provisioningRuns->isEmpty())
        <div class="empty">{{ __('Aucun run de provisioning.') }}</div>
    @else
    <table>
        <thead><tr><th>#</th><th>{{ __('Étape') }}</th><th>{{ __('Statut') }}</th><th>{{ __('Début') }}</th><th>{{ __('Fin') }}</th><th>{{ __('Erreur') }}</th></tr></thead>
        <tbody>
        @foreach($tenant->provisioningRuns->sortByDesc('id') as $run)
            <tr>
                <td>{{ $run->id }}</td>
                <td>{{ $run->step }}</td>
                <td><span class="badge {{ $run->status === 'succeeded' ? 'active' : ($run->status === 'failed' ? 'suspended' : 'pending') }}">{{ $run->status }}</span></td>
                <td>{{ $run->started_at?->format('d/m/Y H:i') ?? '—' }}</td>
                <td>{{ $run->finished_at?->format('d/m/Y H:i') ?? '—' }}</td>
                <td style="max-width:320px;font-size:12px;color:var(--bad)">{{ $run->error ? \Illuminate\Support\Str::limit($run->error, 160) : '' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @endif
</div>
@endsection
