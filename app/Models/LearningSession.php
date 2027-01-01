<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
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

    /**
     * Nom proposé : session_AAMMJJ, puis session_AAMMJJ_2, _3… s'il est déjà pris.
     */
    public static function proposedName(): string
    {
        $base = $name = 'session_' . now()->format('ymd');
        for ($n = 2; self::where('name', $name)->exists(); $n++) {
            $name = "{$base}_{$n}";
        }
        return $name;
    }

    /**
     * Mois contenant des sessions, du plus récent au plus ancien :
     * ['2026-11' => 'novembre 2026 (28)', ...]
     */
    public static function monthLabels(): array
    {
        return self::query()->latest()->latest('id')->get(['id', 'created_at'])
            ->groupBy(fn (self $s) => $s->created_at->format('Y-m'))
            ->map(fn ($group) => $group->first()->created_at->locale('fr')->translatedFormat('F Y') . " ({$group->count()})")
            ->all();
    }

    /**
     * Recherche commune à tous les écrans : partie du nom, mois, statut.
     */
    public function scopeSearch(Builder $query, ?string $name, ?string $month = null, ?string $status = null): void
    {
        $name = trim((string) $name);
        if ($name !== '') {
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($name)) . '%';
            $query->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$like]);
        }
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $month)) {
            $start = now()->setDateFrom("{$month}-01")->startOfDay();
            $query->where('created_at', '>=', $start)->where('created_at', '<', $start->copy()->addMonth());
        }
        if ($status) $query->where('status', $status);

        $query->latest()->latest('id');
    }

    /** Langues présentes dans la session, par exemple "Anglais, Allemand". */
    public function languageSummary(): string
    {
        $present = $this->cards->pluck('language')->unique()->all();
        return implode(', ', array_intersect_key(Card::languageLabels(), array_flip($present)));
    }

    public function cards(): BelongsToMany
    {
        return $this->belongsToMany(Card::class);
    }
}
