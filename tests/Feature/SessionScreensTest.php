<?php

namespace Tests\Feature;

use App\Livewire\SessionDetail;
use App\Livewire\SessionList;
use App\Models\Card;
use App\Models\LearningSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SessionScreensTest extends TestCase
{
    use RefreshDatabase;

    private function cards(int $n, array $data = []): array
    {
        return array_map(fn ($i) => Card::create($data + ['language' => 'german', 'french' => "fr{$i}", 'translation' => "de{$i}"])->id, range(1, $n));
    }

    public function test_pages_require_login_and_open(): void
    {
        $session = LearningSession::create(['name' => 'abc']);
        foreach (['/sessions', "/sessions/{$session->id}"] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        foreach (['/sessions', "/sessions/{$session->id}"] as $url) {
            $this->withSession(['authenticated' => true])->get($url)->assertOk()->assertSee('abc');
        }
        $this->get('/sessions/999')->assertNotFound();
    }

    public function test_proposed_name_uses_the_date_and_avoids_duplicates(): void
    {
        $this->travelTo('2027-01-01 10:00');
        $this->assertSame('session_270101', LearningSession::proposedName());
        LearningSession::create(['name' => 'session_270101']);
        $this->assertSame('session_270101_2', LearningSession::proposedName());
    }

    public function test_manual_creation(): void
    {
        Livewire::test(SessionList::class)->call('openCreate', 'manual')
            ->set('newName', 'Ma session')->call('createManual')->assertHasNoErrors()->assertRedirect();
        $this->assertSame('I', LearningSession::sole()->status);

        Livewire::test(SessionList::class)->call('openCreate', 'manual')
            ->set('newName', 'Ma session')->call('createManual')->assertHasErrors('newName');
    }

    public function test_automatic_creation_opens_prefilled_and_respects_filters(): void
    {
        $this->cards(15, ['reference' => 'Lektion1']);
        $this->cards(15, ['reference' => 'Autre']);
        $this->cards(15, ['reference' => 'Lektion1', 'language' => 'english']);

        $form = Livewire::test(SessionList::class)->call('openCreate', 'auto')
            ->assertSet('newCount', '10')->assertSet('filterLanguages', Card::availableLanguages())->assertViewHas('matching', 45)
            ->set('filterLanguages', ['german'])->set('filterReference', 'lektion*')->assertViewHas('matching', 15);
        $form->call('createAuto')->assertHasNoErrors()->assertRedirect();

        $session = LearningSession::sole();
        $this->assertSame('R', $session->status);
        $this->assertSame(['german'], $session->filter_languages);
        $this->assertCount(10, $session->cards);
        $this->assertTrue($session->cards->every(fn ($c) => $c->language === 'german' && $c->reference === 'Lektion1'));
    }

    public function test_automatic_creation_with_too_few_or_no_cards(): void
    {
        $this->cards(3);
        Livewire::test(SessionList::class)->call('openCreate', 'auto')->call('createAuto')->assertRedirect();
        $this->assertCount(3, LearningSession::sole()->cards);

        Livewire::test(SessionList::class)->call('openCreate', 'auto')
            ->set('filterLanguages', ['greek'])->call('createAuto')->assertHasErrors('newCount');
        $this->assertSame(1, LearningSession::count());
    }

    public function test_invalid_filters_are_refused(): void
    {
        $this->cards(3);
        $form = Livewire::test(SessionList::class)->call('openCreate', 'auto');

        $form->set('filterLanguages', [])->call('createAuto')->assertHasErrors('filterLanguages');
        $form->set('filterLanguages', ['german'])->set('filterPeriodFrom', '2613')->call('createAuto')->assertHasErrors('filterPeriodFrom');
        $form->set('filterPeriodFrom', '2605')->set('filterPeriodTo', '2604')->call('createAuto')->assertHasErrors('filterPeriodTo');
        $form->set('filterPeriodTo', '')->set('newCount', '0')->call('createAuto')->assertHasErrors('newCount');
        $this->assertSame(0, LearningSession::count());
    }

    public function test_list_shows_ten_latest_then_more_and_finds_old_ones(): void
    {
        foreach (range(1, 12) as $i) {
            $this->travelTo(sprintf('2026-11-%02d 12:00', $i));
            LearningSession::create(['name' => LearningSession::proposedName()]);
        }
        $this->travelTo('2026-12-01 00:30');
        LearningSession::create(['name' => 'Noël']);
        $names = fn ($t) => $t->viewData('sessions')->pluck('name')->all();

        $list = Livewire::test(SessionList::class);
        $this->assertCount(10, $names($list));
        $this->assertSame(['Noël', 'session_261112'], array_slice($names($list), 0, 2));
        $this->assertCount(13, $names($list->call('showMore')));

        $this->assertSame(['2026-12' => 'décembre 2026 (1)', '2026-11' => 'novembre 2026 (12)'], LearningSession::monthLabels());
        $this->assertSame(['Noël'], $names($list->set('searchMonth', '2026-12')));
        $this->assertSame(['session_261103'], $names($list->set('searchMonth', '2026-11')->set('searchName', 'SESSION_261103')));
        $this->assertSame([], $names($list->set('searchStatus', 'T')));
    }

    public function test_delete_asks_first_and_keeps_cards(): void
    {
        $session = LearningSession::create(['name' => 'abc']);
        $session->cards()->attach($this->cards(2));

        $list = Livewire::test(SessionList::class)->call('askDelete', $session->id)->assertSee('seront conservées');
        $this->assertSame(1, LearningSession::count());
        $list->call('deleteSession');
        $this->assertSame([0, 2], [LearningSession::count(), Card::count()]);
    }

    public function test_detail_selection_survives_pages_and_filters(): void
    {
        $session = LearningSession::create(['name' => 'abc']);
        $german  = $this->cards(25);
        [$english] = $this->cards(1, ['language' => 'english']);

        $page = Livewire::test(SessionDetail::class, ['session' => $session])
            ->set('filterLanguages', ['german'])->call('togglePage')->assertCount('selected', 20)
            ->call('gotoPage', 2)->call('togglePage')->assertCount('selected', 25)
            ->set('filterLanguages', ['english'])->set('selected', [...$german, (string) $english]);
        $page->call('addSelected')->assertSet('selected', []);
        $this->assertSame(26, $session->cards()->count());

        $page->set('selected', [$german[0]])->call('addSelected');
        $this->assertSame(26, $session->cards()->count());

        $page->call('removeCard', $german[0]);
        $this->assertSame(25, $session->cards()->count());
    }

    public function test_finished_session_can_still_be_changed(): void
    {
        LearningSession::create(['name' => 'pris']);
        $session = LearningSession::create(['name' => 'abc']);
        $session->cards()->attach($ids = $this->cards(2));

        $page = Livewire::test(SessionDetail::class, ['session' => $session])->set('status', 'T')
            ->call('removeCard', $ids[0])->set('name', 'nouveau')->call('saveName')->assertHasNoErrors();
        $session->refresh();
        $this->assertSame(['T', 'nouveau', 1], [$session->status, $session->name, $session->cards()->count()]);

        $page->set('name', 'pris')->call('saveName')->assertHasErrors('name');
        $page->set('status', 'Z')->assertHasErrors('status');
        $this->assertSame('T', $session->fresh()->status);
    }
}
