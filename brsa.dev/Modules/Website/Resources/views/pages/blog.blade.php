@extends('website::layout.app')

@section('title', 'Blog')
@section('description', 'Le blog BRSAFRICA : méthodes métiers, retours d’expérience et actualités produit pour le transit, l’immobilier, le BTP, la logistique et la finance.')
@section('body_class', 'page-blog')

@section('content')
    @include('website::partials.page-hero', [
        'eyebrow' => 'Blog',
        'title' => 'Des idées utiles, écrites par ceux qui font.',
        'lead' => 'Méthodes métiers, retours de terrain et nouveautés produit. Des articles courts, sans jargon inutile.',
        'crumbs' => [['label' => 'Blog']],
    ])

    <section class="section section--blog-list">
        <div class="container">
            <div class="blog-toolbar reveal" data-blog-filter>
                <span class="blog-toolbar-label">Filtrer :</span>
                <button class="filter-btn is-active" type="button" data-filter="all" aria-pressed="true">Tout</button>
                @foreach (collect($posts)->pluck('category')->unique() as $category)
                    <button class="filter-btn" type="button" data-filter="{{ $category }}" aria-pressed="false">{{ $category }}</button>
                @endforeach
            </div>

            <div class="blog-featured">
                <div class="blog-item blog-item--featured" data-category="{{ $posts[0]['category'] }}">
                    @include('website::partials.post-card', ['post' => $posts[0]])
                </div>
            </div>

            <div class="post-grid" data-blog-list>
                @foreach (array_slice($posts, 1) as $post)
                    <div class="blog-item" data-category="{{ $post['category'] }}">
                        @include('website::partials.post-card', ['post' => $post])
                    </div>
                @endforeach
            </div>

            <p class="blog-empty" data-blog-empty role="status" hidden>Aucun article dans cette catégorie pour le moment.</p>
        </div>
    </section>

    @include('website::partials.cta', [
        'title' => 'Un sujet vous intéresse ?',
        'text' => 'Suggestions, questions ou demande de démonstration : écrivez-nous.',
    ])
@endsection
