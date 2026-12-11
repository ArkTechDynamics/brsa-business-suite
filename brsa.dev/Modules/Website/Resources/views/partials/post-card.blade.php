@php
    $coverIcon = match ($post['category']) {
        'Transit' => 'transit',
        'Immobilier' => 'realestate',
        'Construction' => 'construction',
        'Logistique' => 'logistics',
        'Finance' => 'finance',
        default => 'layers',
    };
@endphp
<article class="post-card reveal">
    <a class="post-card-link" href="{{ route('website.blog.show', $post['slug']) }}">
        <div class="post-cover {{ $post['cover'] }}" aria-hidden="true">
            <span class="post-cover-icon">@include('website::partials.icon', ['name' => $coverIcon])</span>
            <span class="post-cover-cat">{{ $post['category'] }}</span>
        </div>
        <div class="post-card-body">
            <div class="post-meta">
                <span>{{ $post['date_label'] }}</span>
                <span class="post-meta-dot" aria-hidden="true"></span>
                <span>{{ $post['read_time'] }} de lecture</span>
            </div>
            <h3 class="post-card-title">{{ $post['title'] }}</h3>
            <p class="post-card-excerpt">{{ $post['excerpt'] }}</p>
            <span class="post-card-link-label">
                Lire l’article
                @include('website::partials.icon', ['name' => 'arrow-right'])
            </span>
        </div>
    </a>
</article>
