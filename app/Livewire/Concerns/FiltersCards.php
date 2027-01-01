<?php

namespace App\Livewire\Concerns;

use App\Models\Card;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

/**
 * Filtres sur les fiches, communs à la création automatique et à l'ajout manuel.
 */
trait FiltersCards
{
    public array  $filterLanguages  = [];
    public string $filterReference  = '';
    public string $filterPeriodFrom = '';
    public string $filterPeriodTo   = '';

    protected function resetCardFilters(): void
    {
        $this->filterLanguages  = Card::availableLanguages();
        $this->filterReference  = '';
        $this->filterPeriodFrom = '';
        $this->filterPeriodTo   = '';
    }

    protected function cardFilterRules(): array
    {
        $period = ['nullable', 'regex:/^\d{2}(0[1-9]|1[0-2])?$/'];

        return [
            'filterLanguages'   => 'required|array|min:1',
            'filterLanguages.*' => Rule::in(Card::availableLanguages()),
            'filterReference'   => 'nullable|string|max:60',
            'filterPeriodFrom'  => $period,
            'filterPeriodTo'    => [...$period, function ($attribute, $value, $fail) {
                // 26 en borne de fin va jusqu'à décembre 2026
                if ($value && $this->filterPeriodFrom > str_pad($value, 4, '9')) {
                    $fail('La fin est avant le début.');
                }
            }],
        ];
    }

    protected function cardFilterMessages(): array
    {
        return [
            'filterLanguages.required' => 'Cochez au moins une langue.',
            'filterPeriodFrom.regex'   => 'Format AAMM, par exemple 2605 pour mai 2026.',
            'filterPeriodTo.regex'     => 'Format AAMM, par exemple 2605 pour mai 2026.',
        ];
    }

    /** Erreurs de saisie des filtres, affichées pendant la frappe. */
    protected function cardFilterErrors(): array
    {
        return validator($this->only(['filterLanguages', 'filterReference', 'filterPeriodFrom', 'filterPeriodTo']),
            $this->cardFilterRules(), $this->cardFilterMessages())->errors()->toArray();
    }

    protected function filteredCards(): Builder
    {
        return Card::query()
            ->whereIn('language', $this->filterLanguages)
            ->matchingReference($this->filterReference)
            ->inPeriod($this->filterPeriodFrom, $this->filterPeriodTo);
    }

    protected function knownReferences(): array
    {
        return Card::where('reference', '!=', Card::NONE)->distinct()->orderBy('reference')->pluck('reference')->all();
    }
}
