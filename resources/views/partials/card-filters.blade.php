{{-- Filtres sur les fiches (trait FiltersCards). Attend $languages, $references, $filterErrors. --}}
<div class="form-group">
    <span class="form-legend">Langues</span>
    <div class="check-row">
        @foreach ($languages as $code => $label)
            <label class="check"><input type="checkbox" wire:model.live="filterLanguages" value="{{ $code }}"> {{ $label }}</label>
        @endforeach
    </div>
    @isset($filterErrors['filterLanguages']) <span class="form-error">{{ $filterErrors['filterLanguages'][0] }}</span> @endisset
</div>
<div class="form-row">
    <div class="form-group">
        <label for="fRef">Référence</label>
        <input id="fRef" type="text" wire:model.live.debounce.400ms="filterReference" maxlength="60" list="refList"
               class="form-control" placeholder="Toutes — ex : jml*" autocomplete="off">
        <datalist id="refList">@foreach ($references as $ref)<option value="{{ $ref }}"></option>@endforeach</datalist>
        <small class="form-hint">jml* : tout ce qui commence par jml, majuscules ou non</small>
    </div>
    <div class="form-group">
        <label for="fFrom">Période, de</label>
        <input id="fFrom" type="text" wire:model.live.debounce.400ms="filterPeriodFrom" maxlength="4" inputmode="numeric"
               class="form-control" placeholder="AAMM — ex : 2605">
        @isset($filterErrors['filterPeriodFrom']) <span class="form-error">{{ $filterErrors['filterPeriodFrom'][0] }}</span> @endisset
    </div>
    <div class="form-group">
        <label for="fTo">Période, à</label>
        <input id="fTo" type="text" wire:model.live.debounce.400ms="filterPeriodTo" maxlength="4" inputmode="numeric"
               class="form-control" placeholder="AAMM — ex : 2612">
        @isset($filterErrors['filterPeriodTo']) <span class="form-error">{{ $filterErrors['filterPeriodTo'][0] }}</span> @endisset
    </div>
</div>
