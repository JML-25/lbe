<?php

namespace App\Livewire;

use App\Livewire\Concerns\FiltersCards;
use App\Models\Card;
use App\Models\LearningSession;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class SessionDetail extends Component
{
    use FiltersCards, WithPagination;

    #[Locked]
    public int $sessionId;

    public string $name     = '';
    public string $status   = 'I';
    public array  $selected = []; // fiches cochées, conservées d'une page et d'un filtre à l'autre

    public function mount(LearningSession $session): void
    {
        $this->sessionId = $session->id;
        $this->name      = $session->name;
        $this->status    = $session->status;
        $this->resetCardFilters();
    }

    public function paginationView(): string { return 'vendor.pagination.custom'; }

    public function updated(string $property): void
    {
        if (str_starts_with($property, 'filter')) $this->resetPage();
    }

    public function render()
    {
        $session      = $this->session()->load(['cards' => fn ($q) => $q->orderBy('language')->orderBy('cards.id')]);
        $filterErrors = $this->cardFilterErrors();

        return view('livewire.session-detail', [
            'session'      => $session,
            'inSession'    => $session->cards->pluck('id')->flip(),
            'results'      => $filterErrors ? null : $this->filteredCards()->latest()->latest('id')->paginate(20),
            'filterErrors' => $filterErrors,
            'references'   => $this->knownReferences(),
            'statuses'     => LearningSession::statusLabels(),
            'languages'    => Card::languageLabels(),
        ]);
    }

    public function saveName(): void
    {
        $this->name = trim($this->name);
        $this->validate(
            ['name' => ['required', 'string', 'max:30', Rule::unique('learning_sessions')->ignore($this->sessionId)]],
            ['name.required' => 'Donnez un nom à la session.', 'name.max' => '30 caractères au maximum.', 'name.unique' => 'Ce nom est déjà pris.'],
        );
        $this->session()->update(['name' => $this->name]);
        session()->flash('success', 'Nom enregistré.');
    }

    public function updatedStatus(): void
    {
        $this->validate(['status' => Rule::in(array_keys(LearningSession::statusLabels()))]);
        $this->session()->update(['status' => $this->status]);
        session()->flash('success', 'Statut enregistré.');
    }

    public function removeCard(int $id): void
    {
        $this->session()->cards()->detach($id);
    }

    /** Coche toutes les fiches de la page affichée, ou les décoche si elles le sont déjà. */
    public function togglePage(): void
    {
        if ($this->cardFilterErrors()) return;

        $already = $this->session()->cards()->pluck('cards.id');
        $page    = $this->filteredCards()->latest()->latest('id')->paginate(20)->pluck('id')->diff($already);
        $current = collect($this->selected)->map(fn ($id) => (int) $id);

        $this->selected = ($page->diff($current)->isEmpty() ? $current->diff($page) : $current->merge($page)->unique())
            ->values()->all();
    }

    public function clearSelection(): void { $this->selected = []; }

    public function addSelected(): void
    {
        $ids     = Card::whereIn('id', $this->selected)->pluck('id');
        $changes = $this->session()->cards()->syncWithoutDetaching($ids);

        $this->selected = [];
        session()->flash('success', count($changes['attached']) . ' fiche(s) ajoutée(s).');
    }

    private function session(): LearningSession
    {
        return LearningSession::findOrFail($this->sessionId);
    }
}
