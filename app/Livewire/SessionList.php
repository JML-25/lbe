<?php

namespace App\Livewire;

use App\Livewire\Concerns\FiltersCards;
use App\Models\Card;
use App\Models\LearningSession;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class SessionList extends Component
{
    use FiltersCards;

    private const STEP = 10;

    // Recherche
    public string $searchName   = '';
    public string $searchMonth  = '';
    public string $searchStatus = '';
    public int    $limit        = self::STEP;

    // Création : '' (fermée), 'manual' ou 'auto'
    public string $creating      = '';
    public string $newName       = '';
    public string $newCount      = '10';

    public ?int $deleteId = null;

    public function updatedSearchName(): void   { $this->limit = self::STEP; }
    public function updatedSearchMonth(): void  { $this->limit = self::STEP; }
    public function updatedSearchStatus(): void { $this->limit = self::STEP; }
    public function showMore(): void            { $this->limit += self::STEP; }

    public function render()
    {
        $found  = LearningSession::query()->search($this->searchName, $this->searchMonth, $this->searchStatus);
        $filterErrors = $this->creating === 'auto' ? $this->cardFilterErrors() : [];

        return view('livewire.session-list', [
            'total'        => (clone $found)->count(),
            'sessions'     => $found->with('cards:id,language')->limit($this->limit)->get(),
            'months'       => LearningSession::monthLabels(),
            'statuses'     => LearningSession::statusLabels(),
            'languages'    => Card::languageLabels(),
            'filterErrors' => $filterErrors,
            'matching'     => $this->creating === 'auto' && !$filterErrors ? $this->filteredCards()->count() : null,
            'references'   => $this->creating === 'auto' ? $this->knownReferences() : [],
            'toDelete'     => $this->deleteId ? LearningSession::withCount('cards')->find($this->deleteId) : null,
        ]);
    }

    public function openCreate(string $mode): void
    {
        $this->creating = $mode === 'auto' ? 'auto' : 'manual';
        $this->newName  = LearningSession::proposedName();
        $this->newCount = '10';
        $this->resetCardFilters();
        $this->resetValidation();
    }

    public function cancelCreate(): void
    {
        $this->creating = '';
        $this->resetValidation();
    }

    public function createManual()
    {
        $this->newName = trim($this->newName);
        $this->validate($this->nameRules(), $this->nameMessages());

        $session = LearningSession::create(['name' => $this->newName]);

        session()->flash('success', 'Session créée. Ajoutez maintenant des fiches.');
        return $this->redirectRoute('sessions.show', $session);
    }

    public function createAuto()
    {
        $this->newName = trim($this->newName);
        $this->validate(
            $this->nameRules() + $this->cardFilterRules() + ['newCount' => 'required|integer|min:1|max:1000'],
            $this->nameMessages() + $this->cardFilterMessages() + ['newCount.*' => 'Indiquez un nombre entre 1 et 1000.'],
        );

        $count = (int) $this->newCount;
        $ids   = $this->filteredCards()->inRandomOrder()->limit($count)->pluck('id');

        if ($ids->isEmpty()) {
            $this->addError('newCount', "Aucune fiche ne correspond : la session n'est pas créée.");
            return;
        }

        $session = DB::transaction(function () use ($ids, $count) {
            $session = LearningSession::create([
                'name'               => $this->newName,
                'status'             => 'R',
                'filter_languages'   => array_values($this->filterLanguages),
                'filter_reference'   => trim($this->filterReference) ?: null,
                'filter_period_from' => $this->filterPeriodFrom ?: null,
                'filter_period_to'   => $this->filterPeriodTo ?: null,
                'requested_count'    => $count,
            ]);
            $session->cards()->attach($ids);
            return $session;
        });

        $n = $ids->count();
        session()->flash('success', $n < $count
            ? "Session créée avec {$n} fiche(s) seulement : il n'y en a pas {$count} qui correspondent."
            : "Session créée avec {$n} fiche(s).");
        return $this->redirectRoute('sessions.show', $session);
    }

    public function askDelete(int $id): void { $this->deleteId = $id; }
    public function cancelDelete(): void     { $this->deleteId = null; }

    public function deleteSession(): void
    {
        LearningSession::find($this->deleteId)?->delete();
        $this->deleteId = null;
        session()->flash('success', 'Session supprimée. Ses fiches sont conservées.');
    }

    private function nameRules(): array
    {
        return ['newName' => 'required|string|max:30|unique:learning_sessions,name'];
    }

    private function nameMessages(): array
    {
        return [
            'newName.required' => 'Donnez un nom à la session.',
            'newName.max'      => '30 caractères au maximum.',
            'newName.unique'   => 'Ce nom est déjà pris.',
        ];
    }
}
