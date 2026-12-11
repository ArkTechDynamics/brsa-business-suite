@extends('website::layout.app')

@section('title', 'Contact')
@section('description', 'Contacter BRSAFRICA : demande de démonstration, projet de déploiement, partenariat ou question sur les offres de la suite BRSA.')
@section('body_class', 'page-contact')

@section('content')
    @include('website::partials.page-hero', [
        'eyebrow' => 'Contact',
        'title' => 'Parlons de vos opérations.',
        'lead' => 'Un projet, un doute, un besoin de cadrage ? Décrivez votre contexte : nous revenons vers vous sous 48 heures ouvrées.',
        'crumbs' => [['label' => 'Contact']],
    ])

    <section class="section section--contact">
        <div class="container contact-layout">
            <div class="contact-form-wrap">
                <h2 class="contact-form-title">Écrivez-nous</h2>
                <p class="contact-form-lead">Les champs marqués d’un <span class="req" aria-hidden="true">*</span> sont obligatoires.</p>

                @if (session('contact_success'))
                    <div class="alert alert--success" role="status">
                        @include('website::partials.icon', ['name' => 'check'])
                        <p>{{ session('contact_success') }}</p>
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

                <form class="contact-form" method="POST" action="{{ route('website.contact.send') }}" novalidate data-contact-form>
                    @csrf

                    <div class="hp-field" aria-hidden="true">
                        <label for="honeypot">Ne pas remplir ce champ</label>
                        <input type="text" id="honeypot" name="honeypot" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="form-row">
                        <div class="form-field">
                            <label for="name">Nom complet <span class="req" aria-hidden="true">*</span></label>
                            <input class="form-input @error('name') is-invalid @enderror"
                                   type="text" id="name" name="name"
                                   value="{{ old('name') }}"
                                   autocomplete="name" required
                                   @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                            @error('name')
                                <p class="form-error" id="name-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="form-field">
                            <label for="email">E-mail professionnel <span class="req" aria-hidden="true">*</span></label>
                            <input class="form-input @error('email') is-invalid @enderror"
                                   type="email" id="email" name="email"
                                   value="{{ old('email') }}"
                                   autocomplete="email" required
                                   @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                            @error('email')
                                <p class="form-error" id="email-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-field">
                            <label for="phone">Téléphone</label>
                            <input class="form-input @error('phone') is-invalid @enderror"
                                   type="tel" id="phone" name="phone"
                                   value="{{ old('phone') }}"
                                   autocomplete="tel"
                                   @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
                            @error('phone')
                                <p class="form-error" id="phone-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="form-field">
                            <label for="company">Société</label>
                            <input class="form-input @error('company') is-invalid @enderror"
                                   type="text" id="company" name="company"
                                   value="{{ old('company') }}"
                                   autocomplete="organization"
                                   @error('company') aria-invalid="true" aria-describedby="company-error" @enderror>
                            @error('company')
                                <p class="form-error" id="company-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="form-field">
                        <label for="message">Votre message <span class="req" aria-hidden="true">*</span></label>
                        <textarea class="form-input form-textarea @error('message') is-invalid @enderror"
                                  id="message" name="message" rows="6" required
                                  placeholder="Votre activité, votre besoin, le module qui vous intéresse…"
                                  @error('message') aria-invalid="true" aria-describedby="message-error" @enderror>{{ old('message') }}</textarea>
                        @error('message')
                            <p class="form-error" id="message-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-consent">
                        <input class="form-checkbox @error('consent') is-invalid @enderror"
                               type="checkbox" id="consent" name="consent" value="1"
                               {{ old('consent') ? 'checked' : '' }} required
                               @error('consent') aria-invalid="true" aria-describedby="consent-error" @enderror>
                        <div>
                            <label for="consent">J’accepte que mes informations soient utilisées pour répondre à ma demande. <span class="req" aria-hidden="true">*</span></label>
                            <p class="form-hint">Aucune donnée n’est cédée à un tiers. Voir la <a href="{{ route('website.privacy') }}">politique de confidentialité</a>.</p>
                            @error('consent')
                                <p class="form-error" id="consent-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="form-actions">
                        <button class="btn btn--gold btn--lg" type="submit" data-submit>
                            <span data-submit-label>Envoyer le message</span>
                            @include('website::partials.icon', ['name' => 'arrow-right'])
                        </button>
                        <p class="form-note">Réponse sous 48 h ouvrées · Dakar (GMT)</p>
                    </div>
                </form>
            </div>

            <aside class="contact-aside" aria-label="Coordonnées">
                <div class="contact-info-card contact-info-card--dark">
                    <span class="contact-info-icon">@include('website::partials.icon', ['name' => 'mail'])</span>
                    <h3>E-mail</h3>
                    <a href="mailto:{{ $contact['recipient'] ?? 'contact@brsa.sn' }}">{{ $contact['recipient'] ?? 'contact@brsa.sn' }}</a>
                    <p>Le canal le plus rapide pour nous transmettre vos documents.</p>
                </div>

                <div class="contact-info-card">
                    <span class="contact-info-icon">@include('website::partials.icon', ['name' => 'pin'])</span>
                    <h3>Bureau</h3>
                    <p class="contact-info-strong">{{ $contact['address'] ?? 'Dakar, Sénégal' }}</p>
                    <p>Rendez-vous sur demande.</p>
                </div>

                <div class="contact-info-card">
                    <span class="contact-info-icon">@include('website::partials.icon', ['name' => 'clock'])</span>
                    <h3>Horaires</h3>
                    <p class="contact-info-strong">{{ $contact['hours'] ?? 'Lundi – Vendredi · 8h30 – 18h (GMT)' }}</p>
                    <p>Réponse sous 48 heures ouvrées.</p>
                </div>

                <div class="contact-map" aria-hidden="true">
                    <span class="contact-map-grid"></span>
                    <span class="contact-map-pin">
                        @include('website::partials.icon', ['name' => 'pin'])
                        <span>Dakar</span>
                    </span>
                    <span class="contact-map-ring"></span>
                    <span class="contact-map-label">Afrique de l’Ouest</span>
                </div>

                <div class="contact-quick">
                    <p class="aside-label">Besoin d’aller plus vite ?</p>
                    <a class="link-arrow" href="{{ route('website.faq') }}">
                        Consulter la FAQ
                        @include('website::partials.icon', ['name' => 'arrow-right'])
                    </a>
                </div>
            </aside>
        </div>
    </section>
@endsection
