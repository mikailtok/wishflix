@extends('layouts.app')

@section('title', 'Accueil')

@section('styles')
    @vite('resources/css/home.css')
@endsection

@section('content')
    @if ($featured)
        <section class="hero wishflix-hero" aria-labelledby="hero-title">
            <figure class="wishflix-hero__backdrop">
                <img src="https://via.assets.so/game.png?id={{ $featured->id }}&q=95&w=1600&h=900&fit=cover"
                    alt="Image de couverture de {{ $featured->title }}" width="1600" height="900" />
            </figure>
            <div class="wishflix-hero__veil" aria-hidden="true"></div>

            <div class="hero-content wishflix-hero__content">
                <div class="wishflix-hero__text">
                    <p class="wishflix-hero__kicker">Nouveaute WishFlix</p>
                    <div class="wishflix-hero__meta">
                        <span class="badge badge-primary">A la une</span>
                        <span class="badge badge-ghost">{{ $featured->category->name }}</span>
                        <span class="badge badge-outline">{{ $featured->platforms->pluck('name')->implode(', ') }}</span>
                    </div>

                    <h1 id="hero-title" class="wishflix-hero__title">{{ $featured->title }}</h1>
                    <p class="wishflix-hero__description">{{ $featured->synopsis }}</p>
                    <p class="wishflix-hero__details">
                        {{ $featured->release_year }} | {{ $featured->rating }}/10 | {{ $featured->playtime_hours }}h de jeu
                    </p>

                    <div class="wishflix-hero__actions">
                        <a class="btn btn-primary btn-lg" href="{{ route('games.show', $featured->id) }}">Voir la fiche</a>
                        <button class="btn btn-outline btn-lg">Ajouter a la wishlist</button>
                    </div>
                </div>
            </div>
        </section>
    @endif

    <section class="wish-section" aria-labelledby="top-rated-title">
        <header class="wish-section__header">
            <div>
                <h2 class="wish-section__title" id="top-rated-title">Mieux notés</h2>
                <p class="wish-section__subtitle">Les 6 jeux les mieux notés du catalogue</p>
            </div>
        </header>

        <div class="wish-section__content">
            <div class="wish-home__grid">
                @foreach ($topRated as $game)
                    @include('partials.game-card', ['game' => $game])
                @endforeach
            </div>
        </div>
    </section>

    <section class="wish-section" aria-labelledby="catalogue-title">
        <header class="wish-section__header">
            <div>
                <h2 class="wish-section__title" id="catalogue-title">Catalogue</h2>
                <p class="wish-section__subtitle">Filtres, navigation et cards dynamiques</p>
            </div>
            <div class="wish-section__actions">
                <form method="GET" action="{{ route('home') }}" class="wish-home__filters">
                    <label class="form-control wish-home__search" for="game-search">
                        <span class="label-text">Rechercher</span>
                        <input id="game-search" type="search" name="search" value="{{ request('search') }}" class="input input-bordered" placeholder="Titre ou mot-cle" />
                    </label>

                    <label class="form-control" for="game-category">
                        <span class="label-text">Categorie</span>
                        <select id="game-category" name="category" class="select select-bordered">
                            <option value="">Toutes</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected(request('category') == $category->id)>
                                    {{ $category->name }} ({{ $category->games_count }})
                                </option>
                            @endforeach
                        </select>
                    </label>

                    <button type="button" class="btn btn-secondary">Disponibles uniquement</button>
                    <button type="submit" class="btn btn-primary">Filtrer</button>
                    <a href="{{ route('home') }}" class="btn btn-ghost">Réinitialiser</a>
                </form>
            </div>
        </header>

        <div class="wish-section__stats">
            <div class="stats shadow wish-home__stats" role="group" aria-label="Statistiques catalogue">
                <div class="stat">
                    <div class="stat-title">Jeux disponibles</div>
                    <div class="stat-value text-primary">{{ $categories->sum('games_count') }}</div>
                </div>
                <div class="stat">
                    <div class="stat-title">Resultats filtres</div>
                    <div class="stat-value text-secondary">{{ $games->total() }}</div>
                </div>
                <div class="stat">
                    <div class="stat-title">Ma wishlist</div>
                    <div class="stat-value text-accent">3</div>
                </div>
            </div>
        </div>

        <div class="wish-section__content">
            <div class="wish-home__grid">
                @forelse ($games as $game)
                    @include('partials.game-card', ['game' => $game])
                @empty
                    <p>Aucun jeu disponible.</p>
                @endforelse
            </div>

            <div class="flex justify-center my-8">
                {{ $games->links() }}
            </div>
        </div>
    </section>
@endsection
