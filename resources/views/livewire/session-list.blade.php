<div>
    @if (session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif

    @if ($toDelete)
        <div class="confirm-banner">
            <span>Supprimer la session « {{ $toDelete->name }} » ? Ses {{ $toDelete->cards_count }} fiche(s) seront conservées.</span>
            <button wire:click="deleteSession" class="btn btn-danger btn-sm">Supprimer</button>
            <button wire:click="cancelDelete" class="btn btn-secondary btn-sm">Annuler</button>
        </div>
    @endif

    {{-- ---- Création ---------------------------------------- --}}
    @if ($creating)
        <form class="card-form" wire:submit="{{ $creating === 'auto' ? 'createAuto' : 'createManual' }}">
            <h2>{{ $creating === 'auto' ? 'Création automatique' : 'Nouvelle session' }}</h2>

            <div class="form-row">
                <div class="form-group">
                    <label for="newName">Nom *</label>
                    <input id="newName" type="text" wire:model="newName" maxlength="30" class="form-control">
                    @if ($errors->has('newName')) <span class="form-error">{{ $errors->first('newName') }}</span> @endif
                </div>
                @if ($creating === 'auto')
                    <div class="form-group">
                        <label for="newCount">Nombre de fiches *</label>
                        <input id="newCount" type="number" wire:model="newCount" min="1" max="1000" class="form-control">
                        @if ($errors->has('newCount')) <span class="form-error">{{ $errors->first('newCount') }}</span> @endif
                    </div>
                @endif
            </div>

            @if ($creating === 'auto')
                @include('partials.card-filters')
                @if ($matching !== null)
                    <div class="alert {{ $matching ? 'alert-info' : 'alert-warning' }}">
                        <strong>{{ $matching }}</strong> fiche(s) correspondent. Le tirage se fait au hasard parmi elles.
                    </div>
                @endif
            @endif

            <div class="form-actions">
                <button type="submit" class="btn btn-success">Créer la session</button>
                <button type="button" wire:click="cancelCreate" class="btn btn-secondary">Annuler</button>
            </div>
        </form>
    @else
        <div class="button-row">
            <button wire:click="openCreate('auto')" class="btn btn-primary">+ Création automatique</button>
            <button wire:click="openCreate('manual')" class="btn btn-secondary">+ Nouvelle session</button>
        </div>
    @endif

    {{-- ---- Recherche --------------------------------------- --}}
    <div class="filter-panel">
        <div class="form-group">
            <label for="sMonth">Mois</label>
            <select id="sMonth" wire:model.live="searchMonth" class="form-control">
                <option value="">Tous</option>
                @foreach ($months as $value => $label) <option value="{{ $value }}">{{ $label }}</option> @endforeach
            </select>
        </div>
        <div class="form-group">
            <label for="sName">Nom</label>
            <input id="sName" type="text" wire:model.live.debounce.400ms="searchName" class="form-control" placeholder="Une partie du nom">
        </div>
        <div class="form-group">
            <label for="sStatus">Statut</label>
            <select id="sStatus" wire:model.live="searchStatus" class="form-control">
                <option value="">Tous</option>
                @foreach ($statuses as $code => $label) <option value="{{ $code }}">{{ $label }}</option> @endforeach
            </select>
        </div>
    </div>

    {{-- ---- Liste ------------------------------------------- --}}
    <div class="table-wrapper">
        <table class="data-table">
            <thead><tr><th>Nom</th><th>Créée le</th><th>Langues</th><th>Fiches</th><th>Statut</th><th style="text-align:right">Actions</th></tr></thead>
            <tbody>
                @forelse ($sessions as $s)
                    <tr wire:key="s{{ $s->id }}">
                        <td><a href="{{ route('sessions.show', $s) }}"><strong>{{ $s->name }}</strong></a></td>
                        <td style="white-space:nowrap">{{ $s->created_at->format('d/m/Y') }}</td>
                        <td>{{ $s->languageSummary() ?: '—' }}</td>
                        <td>{{ $s->cards->count() }}</td>
                        <td>{{ $statuses[$s->status] ?? $s->status }}</td>
                        <td class="td-actions">
                            <a href="{{ route('sessions.show', $s) }}" class="btn btn-secondary btn-sm">Ouvrir</a>
                            <button wire:click="askDelete({{ $s->id }})" class="btn btn-danger btn-sm">Suppr.</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="td-empty">{{ $months ? 'Aucune session trouvée.' : 'Aucune session pour l’instant. Créez la première ci-dessus.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($total > $sessions->count())
        <div class="button-row" style="justify-content:center;margin-top:1rem;">
            <button wire:click="showMore" class="btn btn-secondary">Afficher plus ({{ $sessions->count() }} sur {{ $total }})</button>
        </div>
    @endif
</div>
