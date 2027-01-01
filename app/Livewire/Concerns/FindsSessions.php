<?php

namespace App\Livewire\Concerns;

use App\Models\LearningSession;
use Illuminate\Database\Eloquent\Builder;

/**
 * Recherche d'une session (mois, nom, 10 plus récentes), commune à la liste et à la révision.
 */
trait FindsSessions
{
    public string $searchName  = '';
    public string $searchMonth = '';
    public int    $limit       = 10;

    public function updatedSearchName(): void  { $this->limit = 10; }
    public function updatedSearchMonth(): void { $this->limit = 10; }
    public function showMore(): void           { $this->limit += 10; }

    /** Données attendues par les vues partials/session-search et partials/session-more. */
    protected function foundSessions(?Builder $query = null, ?string $status = null): array
    {
        $found = ($query ?? LearningSession::query())->search($this->searchName, $this->searchMonth, $status);

        return [
            'total'    => (clone $found)->count(),
            'sessions' => $found->with('cards:id,language')->limit($this->limit)->get(),
            'months'   => LearningSession::monthLabels(),
            'statuses' => LearningSession::statusLabels(),
        ];
    }
}
