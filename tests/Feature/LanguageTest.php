<?php

namespace Tests\Feature;

use App\Livewire\CardManager;
use App\Models\Card;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LanguageTest extends TestCase
{
    use RefreshDatabase;

    public function test_four_languages_are_offered_everywhere(): void
    {
        $this->assertSame(['english', 'german', 'spanish', 'greek'], Card::availableLanguages());

        foreach (['/cards', '/cards/review', '/offline'] as $url) {
            $this->withSession(['authenticated' => true])->get($url)->assertSee('Grec ancien');
        }
    }

    public function test_a_greek_card_can_be_created_but_not_an_unknown_language(): void
    {
        $form = Livewire::test(CardManager::class)
            ->set('formFrench', 'Au commencement')->set('formTranslation', 'Ἐν ἀρχῇ');

        $form->set('formLanguage', 'klingon')->call('save')->assertHasErrors('formLanguage');
        $form->set('formLanguage', 'greek')->call('save')->assertHasNoErrors();

        $this->assertSame('Ἐν ἀρχῇ', Card::sole()->translation);
    }
}
