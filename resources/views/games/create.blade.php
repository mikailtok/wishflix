@extends('layouts.app')

@section('title', 'Nouveau jeu')

@section('content')
<section class="max-w-2xl mx-auto py-6">
  <div class="card bg-base-200 shadow-xl">
    <div class="card-body">
      <h1 class="card-title text-2xl">Nouveau jeu</h1>

      <form method="POST" action="{{ route('games.store') }}" class="grid gap-3">
        @csrf

        <fieldset class="fieldset">
          <legend class="fieldset-legend">Titre</legend>
          <input type="text" name="title" value="{{ old('title') }}" class="input w-full" />
          @error('title')
            <p class="label text-error">{{ $message }}</p>
          @enderror
        </fieldset>

        <fieldset class="fieldset">
          <legend class="fieldset-legend">Synopsis</legend>
          <textarea name="synopsis" class="textarea w-full h-28">{{ old('synopsis') }}</textarea>
          @error('synopsis')
            <p class="label text-error">{{ $message }}</p>
          @enderror
        </fieldset>

        <div class="grid sm:grid-cols-3 gap-3">
          <fieldset class="fieldset">
            <legend class="fieldset-legend">Année de sortie</legend>
            <input type="number" name="release_year" value="{{ old('release_year') }}" class="input w-full" />
            @error('release_year')
              <p class="label text-error">{{ $message }}</p>
            @enderror
          </fieldset>

          <fieldset class="fieldset">
            <legend class="fieldset-legend">Note (sur 10)</legend>
            <input type="number" step="0.1" name="rating" value="{{ old('rating') }}" class="input w-full" />
            @error('rating')
              <p class="label text-error">{{ $message }}</p>
            @enderror
          </fieldset>

          <fieldset class="fieldset">
            <legend class="fieldset-legend">Durée (heures)</legend>
            <input type="number" name="playtime_hours" value="{{ old('playtime_hours') }}" class="input w-full" />
            @error('playtime_hours')
              <p class="label text-error">{{ $message }}</p>
            @enderror
          </fieldset>
        </div>

        <fieldset class="fieldset">
          <legend class="fieldset-legend">URL de la jaquette</legend>
          <input type="text" name="cover_url" value="{{ old('cover_url') }}" class="input w-full" placeholder="https://…" />
          @error('cover_url')
            <p class="label text-error">{{ $message }}</p>
          @enderror
        </fieldset>

        <div class="grid sm:grid-cols-2 gap-3">
          <fieldset class="fieldset">
            <legend class="fieldset-legend">Statut</legend>
            <select name="status" class="select w-full">
              <option value="released" @selected(old('status') === 'released')>Sorti</option>
              <option value="upcoming" @selected(old('status') === 'upcoming')>À venir</option>
              <option value="early_access" @selected(old('status') === 'early_access')>Accès anticipé</option>
            </select>
            @error('status')
              <p class="label text-error">{{ $message }}</p>
            @enderror
          </fieldset>

          <fieldset class="fieldset">
            <legend class="fieldset-legend">Catégorie</legend>
            <select name="category_id" class="select w-full">
              @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((int) old('category_id') === $category->id)>{{ $category->name }}</option>
              @endforeach
            </select>
            @error('category_id')
              <p class="label text-error">{{ $message }}</p>
            @enderror
          </fieldset>
        </div>

        <fieldset class="fieldset bg-base-100 border border-base-300 rounded-box p-4">
          <legend class="fieldset-legend">Plateformes</legend>
          <div class="flex flex-wrap gap-4">
            @foreach ($platforms as $platform)
              <label class="label">
                <input type="checkbox" name="platform_ids[]" value="{{ $platform->id }}" class="checkbox checkbox-primary"
                  @checked(in_array($platform->id, old('platform_ids', []))) />
                {{ $platform->name }}
              </label>
            @endforeach
          </div>
          @error('platform_ids.*')
            <p class="label text-error">{{ $message }}</p>
          @enderror
        </fieldset>

        <fieldset class="fieldset">
          <input type="hidden" name="featured" value="0" />
          <label class="label">
            <input type="checkbox" name="featured" value="1" class="toggle toggle-primary" @checked(old('featured')) />
            À la une
          </label>
          @error('featured')
            <p class="label text-error">{{ $message }}</p>
          @enderror
        </fieldset>

        <div class="card-actions justify-end mt-2">
          <a href="{{ route('home') }}" class="btn btn-ghost">Annuler</a>
          <button type="submit" class="btn btn-primary">Enregistrer</button>
        </div>
      </form>
    </div>
  </div>
</section>
@endsection
