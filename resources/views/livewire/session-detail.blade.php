<div>
    <h1 class="page-title">{{ $session->name }}</h1>

    @if ($session->cards->isNotEmpty())
        <div class="button-row">
            <a href="{{ route('cards.review', ['session' => $session->id]) }}" class="btn btn-primary">Réviser cette session</a>
        </div>
    @endif

    @if (session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif

    {{-- ---- Informations ------------------------------------ --}}
    <div class="card-form">
        <div class="form-row">
            <form class="form-group" wire:submit="saveName">
                <label for="name">Nom</label>
                <div class="inline-field">
                    <input id="name" type="text" wire:model="name" maxlength="30" class="form-control">
                    <button type="submit" class="btn btn-secondary">Enregistrer</button>
                </div>
                @if ($errors->has('name')) <span class="form-error">{{ $errors->first('name') }}</span> @endif
            </form>
            <div class="form-group">
                <label for="status">Statut (pour information)</label>
                <select id="status" wire:model.live="status" class="form-control">
                    @foreach ($statuses as $code => $label) <option value="{{ $code }}">{{ $label }}</option> @endforeach
                </select>
            </div>
        </div>
        <p class="form-hint">
            Créée le {{ $session->created_at->format('d/m/Y') }}.
            @if ($session->requested_count)
                Tirage de {{ $session->requested_count }} fiche(s) :
                {{ implode(', ', array_intersect_key($languages, array_flip($session->filter_languages ?? []))) }}
                @if ($session->filter_reference) ; référence {{ $session->filter_reference }} @endif
                @if ($session->filter_period_from) ; depuis {{ $session->filter_period_from }} @endif
                @if ($session->filter_period_to) ; jusqu’à {{ $session->filter_period_to }} @endif
            @endif
        </p>
    </div>

    {{-- ---- Fiches de la session ---------------------------- --}}
    <h2 class="section-title">Fiches de la session ({{ $session->cards->count() }})</h2>
    <div class="table-wrapper table-scroll">
        <table class="data-table">
            <thead><tr><th>Langue</th><th>Français</th><th>Traduction</th><th>Référence</th><th>Période</th><th></th></tr></thead>
            <tbody>
                @forelse ($session->cards as $card)
                    <tr wire:key="in{{ $card->id }}">
                        <td><span class="badge-lang">{{ $languages[$card->language] ?? $card->language }}</span></td>
                        <td class="td-truncate" title="{{ $card->french }}">{{ $card->french }}</td>
                        <td class="td-truncate" title="{{ $card->translation }}">{{ $card->translation }}</td>
                        <td>{{ $card->reference === \App\Models\Card::NONE ? '—' : $card->reference }}</td>
                        <td>{{ $card->period === \App\Models\Card::NONE ? '—' : $card->period }}</td>
                        <td class="td-actions"><button wire:click="removeCard({{ $card->id }})" class="btn btn-secondary btn-sm">Retirer</button></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="td-empty">Cette session est vide. Cochez des fiches ci-dessous pour les ajouter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- ---- Ajout ------------------------------------------- --}}
    <h2 class="section-title">Ajouter des fiches</h2>
    <div class="card-form">@include('partials.card-filters')</div>

    @if ($results)
        <div class="button-row">
            <button wire:click="addSelected" class="btn btn-success" @disabled(!$selected)>Ajouter les {{ count($selected) }} fiche(s) cochée(s)</button>
            <button wire:click="togglePage" class="btn btn-secondary">Cocher ou décocher la page</button>
            @if ($selected) <button wire:click="clearSelection" class="btn btn-secondary">Tout décocher</button> @endif
            <span class="form-hint">{{ $results->total() }} fiche(s) trouvée(s)</span>
        </div>
        <div class="table-wrapper">
            <table class="data-table">
                <thead><tr><th></th><th>Langue</th><th>Français</th><th>Traduction</th><th>Référence</th><th>Période</th></tr></thead>
                <tbody>
                    @forelse ($results as $card)
                        <tr wire:key="add{{ $card->id }}-{{ isset($inSession[$card->id]) ? 1 : 0 }}">
                            <td style="white-space:nowrap">
                                @isset ($inSession[$card->id])
                                    <span class="form-hint">déjà dans la session</span>
                                @else
                                    <input type="checkbox" class="check-big" wire:model.live="selected" value="{{ $card->id }}" aria-label="Cocher : {{ $card->french }}">
                                @endisset
                            </td>
                            <td><span class="badge-lang">{{ $languages[$card->language] ?? $card->language }}</span></td>
                            <td class="td-truncate" title="{{ $card->french }}">{{ $card->french }}</td>
                            <td class="td-truncate" title="{{ $card->translation }}">{{ $card->translation }}</td>
                            <td>{{ $card->reference === \App\Models\Card::NONE ? '—' : $card->reference }}</td>
                            <td>{{ $card->period === \App\Models\Card::NONE ? '—' : $card->period }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="td-empty">Aucune fiche trouvée.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination-wrapper">{{ $results->links() }}</div>
    @endif
</div>
