@php
    $brand = config('website.brand');
    $contact = config('website.contact', []);
    $social = array_filter(config('website.social', []));
    $poles = \Modules\Website\Support\SiteContent::poles();
@endphp
<footer class="site-footer">
    <div class="footer-decor" aria-hidden="true">
        <span class="orb orb--gold"></span>
        <span class="orb orb--blue"></span>
    </div>

    <div class="container footer-inner">
        <div class="footer-top">
            <div class="footer-brand">
                <a class="footer-logo-plate" href="{{ route('website.home') }}" aria-label="BRSAFRICA, retour à l’accueil">
                    <img src="{{ asset($brand['logo']) }}"
                         alt="Logo officiel BRSAFRICA"
                         width="964" height="325" loading="lazy">
                </a>
                <p class="footer-signature">{{ $brand['signature'] }}</p>
                <p class="footer-about">{{ $brand['tagline'] }}</p>

                <ul class="footer-contact" role="list">
                    <li>
                        @include('website::partials.icon', ['name' => 'mail'])
                        <a href="mailto:{{ $contact['recipient'] ?? 'contact@brsa.sn' }}">{{ $contact['recipient'] ?? 'contact@brsa.sn' }}</a>
                    </li>
                    <li>
                        @include('website::partials.icon', ['name' => 'pin'])
                        <span>{{ $contact['address'] ?? 'Dakar, Sénégal' }}</span>
                    </li>
                    <li>
                        @include('website::partials.icon', ['name' => 'clock'])
                        <span>{{ $contact['hours'] ?? 'Lundi – Vendredi · 8h30 – 18h' }}</span>
                    </li>
                </ul>
            </div>

            <div class="footer-col">
                <h2 class="footer-heading">Pôles</h2>
                <ul role="list">
                    @foreach ($poles as $pole)
                        <li><a href="{{ route('website.poles') }}#{{ $pole['slug'] }}">{{ $pole['name'] }}</a></li>
                    @endforeach
                </ul>
            </div>

            <div class="footer-col">
                <h2 class="footer-heading">Solutions</h2>
                <ul role="list">
                    <li><a href="{{ route('website.saas') }}">Offres SaaS</a></li>
                    <li><a href="{{ route('website.features') }}">Fonctionnalités</a></li>
                    <li><a href="{{ route('website.industries') }}">Secteurs</a></li>
                    <li><a href="{{ route('website.references') }}">Références</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h2 class="footer-heading">Entreprise</h2>
                <ul role="list">
                    <li><a href="{{ route('website.about') }}">À propos</a></li>
                    <li><a href="{{ route('website.blog.index') }}">Blog</a></li>
                    <li><a href="{{ route('website.faq') }}">FAQ</a></li>
                    <li><a href="{{ route('website.careers') }}">Carrières</a></li>
                    <li><a href="{{ route('website.contact') }}">Contact</a></li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            <p class="footer-copyright">© <span data-year>{{ date('Y') }}</span> BRSAFRICA. Tous droits réservés.</p>
            <div class="footer-legal">
                <a href="{{ route('website.legal') }}">Mentions légales</a>
                <a href="{{ route('website.privacy') }}">Politique de confidentialité</a>
                @foreach ($social as $network => $url)
                    <a href="{{ $url }}" rel="noopener noreferrer" target="_blank">{{ ucfirst($network) }}</a>
                @endforeach
            </div>
        </div>
    </div>
</footer>
