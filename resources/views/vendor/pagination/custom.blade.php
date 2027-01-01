{{-- Boutons Livewire, et non des liens : changer de page garde les filtres et la sélection. --}}
@if ($paginator->hasPages())
    <nav>
        @if ($paginator->onFirstPage())
            <span>&laquo;</span>
        @else
            <button type="button" wire:click="previousPage" aria-label="Page précédente">&laquo;</button>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span>{{ $element }}</span>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span aria-current="page">{{ $page }}</span>
                    @else
                        <button type="button" wire:click="gotoPage({{ $page }})">{{ $page }}</button>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <button type="button" wire:click="nextPage" aria-label="Page suivante">&raquo;</button>
        @else
            <span>&raquo;</span>
        @endif
    </nav>
@endif
