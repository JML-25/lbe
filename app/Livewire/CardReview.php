<?php

namespace App\Livewire;

use App\Livewire\Concerns\FindsSessions;
use App\Models\Card;
use App\Models\LearningSession;
use Livewire\Component;

class CardReview extends Component
{
    use FindsSessions;

    public string $mode        = 'session'; // 'session' ou 'free' (tirage libre)
    public string $sessionName = '';        // session en cours de révision

    public string $selectedLanguage = '';
    public string $filterReference  = '';
    public string $filterPeriodFrom = '';
    public string $filterPeriodTo   = '';
    public string $randomCount      = '';

    public bool  $reviewing    = false;
    public array $cardIds      = [];
    public int   $currentIndex = 0;
    public bool  $flipped      = false;
    public bool  $showNote     = false;

    public function mount(?int $session = null): void
    {
        if ($session) $this->startSession($session);
        elseif (!LearningSession::has('cards')->exists()) $this->mode = 'free';
    }

    public function render()
    {
        $card = null;
        if ($this->reviewing && !empty($this->cardIds)) {
            $card = Card::find($this->cardIds[$this->currentIndex] ?? null);
        }

        return view('livewire.card-review', [
            'languages'  => Card::languageLabels(),
            'card'       => $card,
            'totalCards' => count($this->cardIds),
            'currentNum' => $this->currentIndex + 1,
            ...(!$this->reviewing && $this->mode === 'session' ? $this->foundSessions(LearningSession::has('cards')) : []),
        ]);
    }

    public function setMode(string $mode): void
    {
        $this->mode = $mode === 'free' ? 'free' : 'session';
    }

    public function startSession(int $id): void
    {
        $session = LearningSession::with('cards:id')->find($id);
        $this->mode = 'session';

        if (!$session || $session->cards->isEmpty()) {
            session()->flash('reviewInfo', "Cette session est vide ou n'existe plus.");
            return;
        }

        $this->sessionName = $session->name;
        $this->begin($session->cards->pluck('id')->all());
    }

    public function startReview(): void
    {
        if (!$this->selectedLanguage) return;

        $query = Card::where('language', $this->selectedLanguage);
        if ($this->filterReference)  $query->where('reference', 'like', '%' . $this->filterReference . '%');
        $query->inPeriod($this->filterPeriodFrom, $this->filterPeriodTo);

        $ids = $query->pluck('id')->toArray();
        $n   = (int) $this->randomCount;

        if ($n > 0 && $n < count($ids)) {
            shuffle($ids);
            $ids = array_slice($ids, 0, $n);
        } else {
            shuffle($ids);
        }

        if (empty($ids)) {
            session()->flash('reviewInfo', 'Aucune fiche ne correspond à votre sélection.');
            return;
        }

        $this->sessionName = '';
        $this->begin($ids);
    }

    private function begin(array $ids): void
    {
        shuffle($ids);
        $this->cardIds      = $ids;
        $this->currentIndex = 0;
        $this->flipped      = false;
        $this->showNote     = false;
        $this->reviewing    = true;
    }

    public function flip(): void        { $this->flipped   = !$this->flipped; }
    public function toggleNote(): void  { $this->showNote  = !$this->showNote; }

    public function nextCard(): void
    {
        if ($this->currentIndex < count($this->cardIds) - 1) {
            $this->currentIndex++;
            $this->flipped  = false;
            $this->showNote = false;
        }
    }

    public function prevCard(): void
    {
        if ($this->currentIndex > 0) {
            $this->currentIndex--;
            $this->flipped  = false;
            $this->showNote = false;
        }
    }

    public function stopReview(): void
    {
        $this->reviewing    = false;
        $this->sessionName  = '';
        $this->cardIds      = [];
        $this->currentIndex = 0;
        $this->flipped      = false;
        $this->showNote     = false;
    }
}
