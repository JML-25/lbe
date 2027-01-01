<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Card extends Model
{
    /** Valeur enregistrée quand la référence ou la période est vide. */
    public const NONE = 'XXXXXXXX';

    protected $fillable = [
        'language',
        'french',
        'translation',
        'note',
        'reference',
        'period',
    ];

    /**
     * Codes des langues, déduits de languageLabels().
     */
    public static function availableLanguages(): array
    {
        return array_keys(self::languageLabels());
    }

    /**
     * Seule liste des langues de l'application : code => label affiché.
     */
    public static function languageLabels(): array
    {
        return [
            'english' => 'Anglais',
            'german'  => 'Allemand',
            'spanish' => 'Espagnol',
            'greek'   => 'Grec ancien',
        ];
    }

    /**
     * Référence, sans tenir compte des majuscules.
     * L'étoile remplace n'importe quelle suite de caractères : lektion* trouve Lektion12.
     */
    public function scopeMatchingReference(Builder $query, ?string $pattern): void
    {
        $pattern = trim((string) $pattern);
        if ($pattern === '') return;

        $like = str_replace(['!', '%', '_', '*'], ['!!', '!%', '!_', '%'], mb_strtolower($pattern));
        $query->whereRaw("LOWER(reference) LIKE ? ESCAPE '!'", [$like]);
    }

    /**
     * Périodes au format AAMM (2605 = mai 2026) ; AA désigne l'année entière.
     * Une fiche sans période compte comme datée du 01/01/1900 : elle est donc
     * avant toute borne de fin, et exclue par toute borne de début.
     */
    public function scopeInPeriod(Builder $query, ?string $from, ?string $to): void
    {
        $from = trim((string) $from);
        $to   = trim((string) $to);

        if ($from !== '') {
            $query->where('period', '>=', $from)->where('period', '!=', self::NONE);
        }
        if ($to !== '') {
            $query->where(fn (Builder $q) => $q
                ->where('period', '<=', $to)
                ->orWhere('period', 'like', $to . '%')
                ->orWhere('period', self::NONE));
        }
    }

    public function learningSessions(): BelongsToMany
    {
        return $this->belongsToMany(LearningSession::class);
    }
}
