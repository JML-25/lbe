<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Session d'apprentissage : un groupe nommé de fiches.
 * À ne pas confondre avec la table "sessions" de Laravel (connexions).
 */
class LearningSession extends Model
{
    protected $fillable = [
        'name',
        'status',
        'filter_languages',
        'filter_reference',
        'filter_period_from',
        'filter_period_to',
        'requested_count',
    ];

    protected $attributes = ['status' => 'I'];

    protected $casts = ['filter_languages' => 'array'];

    /**
     * Statuts : simple information, ils ne bloquent et n'autorisent rien.
     */
    public static function statusLabels(): array
    {
        return [
            'I' => 'En création',
            'R' => 'Prête',
            'T' => 'Terminée',
        ];
    }

    public function cards(): BelongsToMany
    {
        return $this->belongsToMany(Card::class);
    }
}
