<?php

namespace Tests\Feature;

use App\Models\Card;
use App\Models\LearningSession;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LearningSessionModelTest extends TestCase
{
    use RefreshDatabase;

    private function card(): Card
    {
        return Card::create(['language' => 'english', 'french' => 'a', 'translation' => 'b']);
    }

    public function test_deleting_a_card_removes_it_from_sessions(): void
    {
        $session = LearningSession::create(['name' => 'session_270101']);
        [$a, $b] = [$this->card(), $this->card()];
        $session->cards()->attach([$a->id, $b->id]);

        $a->delete();

        $this->assertSame([$b->id], $session->cards()->pluck('cards.id')->all());
        $this->assertSame('I', $session->status);
    }

    public function test_deleting_a_session_keeps_its_cards(): void
    {
        $session = LearningSession::create(['name' => 'session_270101']);
        $session->cards()->attach($this->card());

        $session->delete();

        $this->assertSame(1, Card::count());
        $this->assertSame(0, DB::table('card_learning_session')->count());
    }

    public function test_session_names_are_unique(): void
    {
        LearningSession::create(['name' => 'session_270101']);
        $this->expectException(UniqueConstraintViolationException::class);
        LearningSession::create(['name' => 'session_270101']);
    }
}
