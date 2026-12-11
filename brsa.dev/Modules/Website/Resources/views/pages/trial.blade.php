@extends('website::layout.app')

@section('title', 'Essai gratuit')
@section('description', 'Créez votre espace BRSA Business Suite : choisissez votre offre, laissez vos coordonnées et notre équipe vous accompagne pour la mise en route.')
@section('body_class', 'page-trial')

@section('content')
    @include('website::partials.page-hero', [
        'eyebrow' => 'Essai gratuit',
        'title' => 'Votre espace, prêt en quelques jours.',
        'lead' => 'Choisissez l\'offre qui correspond à votre activité. Nous préparons votre environnement et vous transmettons vos accès.',
        'crumbs' => [['label' => 'Essai gratuit']],
        'variant' => 'dark',
    ])

    <section class="section section--contact">
        <div class="container contact-layout">
            <div class="contact-form-wrap">
                <h2 class="contact-form-title">Demander mon espace</h2>
                <p class="contact-form-lead">Les champs marqués d'un <span class="req" aria-hidden="true">*</span> sont obligatoires.</p>

                @if (session('trial_success'))
                    <div class="alert alert--success" role="status">
                        @include('website::partials.icon', ['name' => 'check'])
                        <p>{{ session('trial_success') }}</p>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert--error" role="alert">
                        @include('website::partials.icon', ['name' => 'shield'])
                        <div>
                            <p>Le formulaire contient {{ $errors->count() > 1 ? $errors->count() . ' erreurs' : 'une erreur' }} :</p>
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                <form class="contact-form" method="POST" action="{{ route('website.trial.send') }}" novalidate>
                    @csrf

                    <div class="hp-field" aria-hidden="true">
                        <label for="honeypot">Ne pas remplir ce champ</label>
                        <input type="text" id="honeypot" name="honeypot" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="form-row">
                        <div class="form-field">
                            <label for="company">Entreprise <span class="req" aria-hidden="true">*</span></label>
                            <input class="form-input" type="text" id="company" name="company"
                                   value="{{ old('company') }}" autocomplete="organization" required>
                            @error('company')<p class="form-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="form-field">
                            <label for="contact_name">Nom du contact</label>
                            <input class="form-input" type="text" id="contact_name" name="contact_name"
                                   value="{{ old('contact_name') }}" autocomplete="name">
                            @error('contact_name')<p class="form-error">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-field">
                            <label for="email">E-mail professionnel <span class="req" aria-hidden="true">*</span></label>
                            <input class="form-input" type="email" id="email" name="email"
                                   value="{{ old('email') }}" autocomplete="email" required>
                            @error('email')<p class="form-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="form-field">
                            <label for="phone">Téléphone</label>
                            <input class="form-input" type="tel" id="phone" name="phone"
                                   value="{{ old('phone') }}" autocomplete="tel">
                            @error('phone')<p class="form-error">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div class="form-field">
                        <label for="plan_code">Offre souhaitée <span class="req" aria-hidden="true">*</span></label>
                        <select class="form-input" id="plan_code" name="plan_code" required>
                            @foreach ($offers as $offer)
                                <option value="{{ $planCodes[$offer['slug']] ?? $offer['slug'] }}"
                                    @selected(old('plan_code', $selected) === ($planCodes[$offer['slug']] ?? $offer['slug']))>
                                    {{ $offer['name'] }}
                                </option>
                            @endforeach
                        </select>
                        @error('plan_code')<p class="form-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="form-field">
                        <label for="message">Votre contexte (activité, nombre d'utilisateurs, besoins)</label>
                        <textarea class="form-input form-textarea" id="message" name="message" rows="5"
                                  placeholder="Ex. : société de transit à Dakar, 12 utilisateurs, besoin de facturation et de comptabilité.">{{ old('message') }}</textarea>
                        @error('message')<p class="form-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="form-field form-check">
                        <label for="consent">
                            <input type="checkbox" id="consent" name="consent" value="1" @checked(old('consent'))>
                            J'accepte d'être recontacté au sujet de ma demande et j'ai lu la
                            <a href="{{ route('website.privacy') }}">politique de confidentialité</a>.
                        </label>
                        @error('consent')<p class="form-error">{{ $message }}</p>@enderror
                    </div>

                    <button class="btn btn-primary btn-lg" type="submit">
                        Envoyer ma demande
                        @include('website::partials.icon', ['name' => 'arrow'])
                    </button>
                </form>
            </div>

            <aside class="contact-aside">
                <h3>Ce qui se passe ensuite</h3>
                <ol class="contact-steps">
                    <li><strong>1. Nous vous contactons</strong><span>Sous 48 heures ouvrées pour préciser votre périmètre.</span></li>
                    <li><strong>2. Votre espace est préparé</strong><span>Base dédiée, paramètres Sénégal (FCFA, TVA 18 %) et accès sécurisés.</span></li>
                    <li><strong>3. Vous démarrez</strong><span>Accompagnement à la prise en main et import de vos premières données.</span></li>
                </ol>
            </aside>
        </div>
    </section>
@endsection
