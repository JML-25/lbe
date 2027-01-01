<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Card extends Model
{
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

    public function learningSessions(): BelongsToMany
    {
        return $this->belongsToMany(LearningSession::class);
    }
}
