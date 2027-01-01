{{-- Recherche d'une session (trait FindsSessions). Attend $months. --}}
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
