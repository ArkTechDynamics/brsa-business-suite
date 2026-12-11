@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-user-search"></i> {{ $lead->code }} · {{ $lead->name }}</h4>
            <div class="text-muted">
                {{ $lead->company_name ?: __('Sans société') }}
                · <span class="badge bg-{{ $lead->statusColor() }}">{{ $lead->statusLabel() }}</span>
                · {{ $lead->owner?->name }}
            </div>
        </div>
        <div class="d-flex gap-2">
            @can('crm-lead-edit')
            <a href="{{ route('crm.leads.edit', $lead) }}" class="btn btn-outline-secondary"><i class="ti ti-edit"></i> {{ __('Modifier') }}</a>
            @endcan
            @can('crm-lead-delete')
            <form action="{{ route('crm.leads.destroy', $lead) }}" method="POST" onsubmit="return confirm('{{ __('Supprimer ce prospect ?') }}')">
                @csrf @method('DELETE')
                <button class="btn btn-outline-danger"><i class="ti ti-trash"></i> {{ __('Supprimer') }}</button>
            </form>
            @endcan
            <a href="{{ route('crm.leads.index') }}" class="btn btn-light">{{ __('Retour à la liste') }}</a>
        </div>
    </div>

    @if(session('message'))
        <div class="alert alert-success">{{ session('message') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Informations du prospect') }}</strong></div>
                <div class="card-body row g-2 small">
                    <div class="col-md-4"><span class="text-muted">{{ __('Contact') }}</span><div class="fw-semibold">{{ $lead->contact_name ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Email') }}</span><div class="fw-semibold">{{ $lead->email ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Téléphone') }}</span><div class="fw-semibold">{{ $lead->phone ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('WhatsApp') }}</span><div class="fw-semibold">{{ $lead->whatsapp ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Source') }}</span><div class="fw-semibold">{{ $lead->source?->name ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Score') }}</span><div class="fw-semibold">{{ $lead->score ?? '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Prochaine activité') }}</span><div class="fw-semibold">{{ $lead->next_activity_at?->format('d/m/Y H:i') ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Dernier contact') }}</span><div class="fw-semibold">{{ $lead->last_contacted_at?->format('d/m/Y H:i') ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Créé le') }}</span><div class="fw-semibold">{{ $lead->created_at?->format('d/m/Y H:i') }}</div></div>
                    @if($lead->notes)
                        <div class="col-12"><span class="text-muted">{{ __('Notes') }}</span><div>{{ $lead->notes }}</div></div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Conversion') }}</strong></div>
                <div class="card-body">
                    @if($lead->isConverted())
                        <p class="mb-2">{{ __('Prospect converti le') }} {{ $lead->converted_at?->format('d/m/Y H:i') }}
                            @if($lead->convertedBy) {{ __('par') }} {{ $lead->convertedBy->name }} @endif
                        </p>
                        @if($lead->customer)
                            <div class="d-flex justify-content-between py-1">
                                <span class="text-muted">{{ __('Client') }}</span>
                                <span class="fw-semibold">{{ $lead->customer->company_name ?: $lead->customer->name }}</span>
                            </div>
                        @endif
                    @else
                        @can('crm-lead-convert')
                        <form action="{{ route('crm.leads.convert', $lead) }}" method="POST">
                            @csrf
                            <div class="form-check mb-2">
                                <input type="checkbox" name="create_opportunity" value="1" id="create-opportunity" class="form-check-input" checked>
                                <label class="form-check-label" for="create-opportunity">{{ __('Créer une opportunité') }}</label>
                            </div>
                            <div class="form-group">
                                <input type="text" name="opportunity_name" class="form-control form-control-sm" placeholder="{{ __('Nom de l\'opportunité') }}" value="{{ $lead->name }}">
                            </div>
                            <div class="form-group">
                                <input type="number" step="0.01" min="0" name="amount" class="form-control form-control-sm" placeholder="{{ __('Montant estimé (XOF)') }}">
                            </div>
                            <button class="btn btn-success w-100"><i class="ti ti-arrow-right"></i> {{ __('Convertir en client') }}</button>
                        </form>
                        <p class="small text-muted mt-2 mb-0">{{ __('Un client existant est rattaché automatiquement si son email ou téléphone correspond.') }}</p>
                        @endcan
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Contacts') }}</strong></div>
                <div class="card-body">
                    <ul class="list-unstyled mb-3">
                        @forelse($lead->contacts as $contact)
                            <li class="border-bottom py-2 d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="fw-semibold">
                                        {{ $contact->name }}
                                        @if($contact->is_primary)<span class="badge bg-info">{{ __('Principal') }}</span>@endif
                                    </div>
                                    <div class="small text-muted">{{ $contact->job_title ?: '—' }} · {{ $contact->phone ?: $contact->email ?: '—' }}</div>
                                </div>
                                @can('crm-lead-edit')
                                <form action="{{ route('crm.leads.contacts.destroy', [$lead, $contact]) }}" method="POST" onsubmit="return confirm('{{ __('Supprimer ce contact ?') }}')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger"><i class="ti ti-trash"></i></button>
                                </form>
                                @endcan
                            </li>
                        @empty
                            <li class="text-muted text-center py-2">{{ __('Aucun contact.') }}</li>
                        @endforelse
                    </ul>

                    @can('crm-lead-edit')
                    <form action="{{ route('crm.leads.contacts.store', $lead) }}" method="POST" class="row g-2">
                        @csrf
                        <div class="col-12"><input type="text" name="name" required class="form-control form-control-sm" placeholder="{{ __('Nom du contact') }}"></div>
                        <div class="col-12"><input type="text" name="job_title" class="form-control form-control-sm" placeholder="{{ __('Fonction') }}"></div>
                        <div class="col-6"><input type="email" name="email" class="form-control form-control-sm" placeholder="{{ __('Email') }}"></div>
                        <div class="col-6"><input type="text" name="phone" class="form-control form-control-sm" placeholder="{{ __('Téléphone') }}"></div>
                        <div class="col-8">
                            <div class="form-check">
                                <input type="checkbox" name="is_primary" value="1" id="contact-primary" class="form-check-input">
                                <label class="form-check-label small" for="contact-primary">{{ __('Contact principal') }}</label>
                            </div>
                        </div>
                        <div class="col-4"><button class="btn btn-sm btn-info w-100"><i class="ti ti-plus"></i></button></div>
                    </form>
                    @endcan
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            @include('crm::backend.partials.activity-panel', [
                'activities' => $lead->activities,
                'activityTypes' => $activityTypes,
                'users' => $users,
                'activityableType' => 'lead',
                'activityableId' => $lead->id,
            ])
        </div>

        <div class="col-12">
            <div class="card">
                <div class="card-header"><strong>{{ __('Opportunités liées') }}</strong></div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm mb-0 align-middle">
                            <thead><tr>
                                <th>{{ __('Code') }}</th><th>{{ __('Nom') }}</th><th>{{ __('Étape') }}</th>
                                <th>{{ __('Montant') }}</th><th>{{ __('Statut') }}</th><th></th>
                            </tr></thead>
                            <tbody>
                            @forelse($lead->opportunities as $opportunity)
                                <tr>
                                    <td class="fw-semibold">{{ $opportunity->code }}</td>
                                    <td>{{ $opportunity->name }}</td>
                                    <td>{{ $opportunity->stage?->name ?: '—' }}</td>
                                    <td>{{ number_format((float) $opportunity->amount_xof, 0, ',', ' ') }} FCFA</td>
                                    <td><span class="badge bg-{{ $opportunity->statusColor() }}">{{ $opportunity->statusLabel() }}</span></td>
                                    <td class="text-end">
                                        <a href="{{ route('crm.opportunities.show', $opportunity) }}" class="btn btn-sm btn-outline-primary"><i class="ti ti-eye"></i></a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-3">{{ __('Aucune opportunité liée.') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
