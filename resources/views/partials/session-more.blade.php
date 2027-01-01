{{-- Bouton « Afficher plus » (trait FindsSessions). Attend $total et $sessions. --}}
@if ($total > $sessions->count())
    <div class="button-row" style="justify-content:center;margin-top:1rem;">
        <button wire:click="showMore" class="btn btn-secondary">Afficher plus ({{ $sessions->count() }} sur {{ $total }})</button>
    </div>
@endif
