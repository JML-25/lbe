<?php

namespace Tests\Feature;

use App\Models\Card;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CardFilterTest extends TestCase
{
    use RefreshDatabase;

    private function card(array $data): void
    {
        Card::create($data + ['language' => 'german', 'french' => 'a', 'translation' => 'b']);
    }

    private function periods(?string $from, ?string $to): array
    {
        return Card::query()->inPeriod($from, $to)->orderBy('period')->pluck('period')->all();
    }

    public function test_reference_ignores_case_and_understands_the_star(): void
    {
        foreach (['Lektion1', 'LEKTION12', 'Ma Lektion', 'A_B', 'AxB', '100%'] as $ref) $this->card(['reference' => $ref]);
        $find = fn (string $p) => Card::query()->matchingReference($p)->orderBy('id')->pluck('reference')->all();

        $this->assertSame(['Lektion1'], $find('lektion1'));
        $this->assertSame(['Lektion1', 'LEKTION12'], $find('lektion*'));
        $this->assertSame(['Lektion1', 'LEKTION12', 'Ma Lektion'], $find('*LEKTION*'));
        $this->assertSame(['A_B'], $find('a_b'));
        $this->assertSame(['100%'], $find('100%'));
        $this->assertCount(6, $find(''));
    }

    public function test_periods_follow_the_1900_rule(): void
    {
        foreach (['2510', '2604', '2605', '2609', Card::NONE] as $period) $this->card(['period' => $period]);

        $this->assertSame(['2604', '2605', '2609'], $this->periods('2604', null));
        $this->assertSame(['2510', '2604', Card::NONE], $this->periods(null, '2604'));
        $this->assertSame(['2604', '2605'], $this->periods('2604', '2605'));
        $this->assertSame(['2604', '2605', '2609'], $this->periods('26', '26'));
        $this->assertCount(5, $this->periods(null, null));
    }
}
