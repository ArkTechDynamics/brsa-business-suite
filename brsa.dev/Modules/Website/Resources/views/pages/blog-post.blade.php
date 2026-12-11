@extends('website::layout.app')

@section('title', $post['title'])
@section('description', $post['excerpt'])
@section('body_class', 'page-blog-post')

@section('content')
    <article class="article">
        <header class="article-hero">
            <div class="article-hero-decor" aria-hidden="true">
                <span class="orb orb--gold"></span>
                <span class="orb orb--blue"></span>
            </div>
            <div class="container article-hero-inner">
                <nav class="breadcrumbs" aria-label="Fil d’Ariane">
                    <a href="{{ route('website.home') }}">Accueil</a>
                    <span class="breadcrumbs-sep" aria-hidden="true">/</span>
                    <a href="{{ route('website.blog.index') }}">Blog</a>
                    <span class="breadcrumbs-sep" aria-hidden="true">/</span>
                    <span aria-current="page">{{ $post['category'] }}</span>
                </nav>

                <span class="article-cat">{{ $post['category'] }}</span>
                <h1 class="article-title">{{ $post['title'] }}</h1>
                <p class="article-excerpt">{{ $post['excerpt'] }}</p>

                <div class="article-meta">
                    <span class="quote-avatar" aria-hidden="true">BR</span>
                    <div class="article-author">
                        <strong>{{ $post['author'] }}</strong>
                        <span>{{ $post['author_role'] }}</span>
                    </div>
                    <span class="article-meta-sep" aria-hidden="true"></span>
                    <time datetime="{{ $post['date'] }}">{{ $post['date_label'] }}</time>
                    <span class="article-meta-sep" aria-hidden="true"></span>
                    <span>{{ $post['read_time'] }} de lecture</span>
                </div>

                <div class="article-cover {{ $post['cover'] }}" aria-hidden="true">
                    <span class="article-cover-mark">BRSA</span>
                    <span class="article-cover-signature">One Platform. Every Business Operation.</span>
                </div>
            </div>
        </header>

        <div class="container article-layout">
            <div class="article-body prose">
                @foreach ($post['body'] as $block)
                    @switch($block['type'])
                        @case('h2')
                            <h2>{{ $block['text'] }}</h2>
                            @break
                        @case('ul')
                            <ul>
                                @foreach ($block['items'] as $item)
                                    <li>{{ $item }}</li>
                                @endforeach
                            </ul>
                            @break
                        @default
                            <p>{{ $block['text'] }}</p>
                    @endswitch
                @endforeach
            </div>

            <aside class="article-aside" aria-label="À côté de l’article">
                <div class="aside-box">
                    <p class="aside-label">En bref</p>
                    <p>{{ $post['excerpt'] }}</p>
                    <div class="aside-tags">
                        <span class="tag">{{ $post['category'] }}</span>
                        <span class="tag">{{ $post['read_time'] }}</span>
                    </div>
                </div>
                <div class="aside-box aside-box--gold">
                    <p class="aside-label">Passer à la pratique</p>
                    <p>Vous vivez ce sujet au quotidien ? Demandez une démonstration ciblée sur votre métier.</p>
                    <a class="btn btn--navy btn--block" href="{{ route('website.contact') }}">
                        Demander une démo
                        @include('website::partials.icon', ['name' => 'arrow-right'])
                    </a>
                </div>
                <a class="link-arrow" href="{{ route('website.blog.index') }}">
                    @include('website::partials.icon', ['name' => 'arrow-up-right'])
                    Tous les articles
                </a>
            </aside>
        </div>

        <div class="container article-related">
            @include('website::partials.section-head', [
                'eyebrow' => 'À lire aussi',
                'title' => 'Continuer la lecture.',
            ])
            <div class="post-grid post-grid--two">
                @foreach ($related as $post)
                    @include('website::partials.post-card', ['post' => $post])
                @endforeach
            </div>
        </div>
    </article>

    @include('website::partials.cta')
@endsection
