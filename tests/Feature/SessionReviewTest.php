<?php

namespace Tests\Feature;

use App\Livewire\CardReview;
use App\Models\Card;
use App\Models\LearningSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SessionReviewTest extends TestCase
{
    use RefreshDatabase;

    private function card(array $data = []): int
    {
        return Card::create($data + ['language' => 'german', 'french' => 'fr', 'translation' => 'de'])->id;
    }

    private function makeSession(string $name, array $ids, string $status = 'R'): LearningSession
    {
        $session = LearningSession::create(['name' => $name, 'status' => $status]);
        $session->cards()->attach($ids);
        return $session;
    }

    public function test_free_mode_opens_first_when_there_is_no_session(): void
    {
        Livewire::test(CardReview::class)->assertSet('mode', 'free')->assertSee('Langue à réviser');
    }

    public function test_every_non_empty_session_is_offered_whatever_its_status(): void
    {
        $id = $this->card();
        foreach (['I', 'R', 'T'] as $status) $this->makeSession("nom_{$status}", [$id], $status);
        $this->makeSession('vide', []);

        Livewire::test(CardReview::class)->assertSet('mode', 'session')
            ->assertSee(['nom_I', 'nom_R', 'nom_T'])->assertDontSee('vide')
            ->set('searchName', 'NOM_t')->assertSee('nom_T')->assertDontSee('nom_R');
    }

    public function test_a_session_reviews_exactly_its_cards_in_mixed_languages(): void
    {
        $ids = [$this->card(), $this->card(['language' => 'english']), $this->card(['language' => 'greek'])];
        $this->card();
        $session = $this->makeSession('abc', $ids);

        $review = Livewire::test(CardReview::class)->call('startSession', $session->id)
            ->assertSet('reviewing', true)->assertSee('abc')->assertSee('Fiche 1 / 3');
        $this->assertEqualsCanonicalizing($ids, $review->get('cardIds'));
        $review->call('stopReview')->assertSet('sessionName', '')->assertSet('mode', 'session');

        $this->withSession(['authenticated' => true])->get("/cards/review?session={$session->id}")->assertSee('Fiche 1 / 3');
        $this->withSession(['authenticated' => true])->get('/cards/review?session=999')->assertOk()->assertSee('existe plus');
    }

    public function test_free_mode_excludes_cards_without_period_after_a_start(): void
    {
        $dated = $this->card(['period' => '2605']);
        $this->card(); // sans période

        $review = Livewire::test(CardReview::class)->set('selectedLanguage', 'german')
            ->set('filterPeriodFrom', '2604')->call('startReview');
        $this->assertSame([$dated], $review->get('cardIds'));
    }

    public function test_export_contains_non_empty_sessions(): void
    {
        $this->travelTo('2027-01-02 00:30');
        $id = $this->card();
        $full = $this->makeSession('pleine', [$id], 'T');
        $this->makeSession('vide', []);

        $this->withSession(['authenticated' => true])->getJson('/cards/export')->assertOk()
            ->assertJsonCount(1, 'sessions')
            ->assertJsonPath('sessions.0', ['id' => $full->id, 'name' => 'pleine', 'status' => 'T', 'date' => '2027-01-02', 'card_ids' => [$id]]);
    }
}
