<?php

namespace App\Http\Controllers;

use App\Models\Card;
use App\Models\LearningSession;
use Illuminate\Http\JsonResponse;

/**
 * Données copiées dans le navigateur par le bouton Sync de la page offline.
 */
class CardExportController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $cards = Card::select('id', 'language', 'french', 'translation', 'note', 'reference', 'period')
            ->orderBy('language')
            ->orderBy('reference')
            ->get();

        $sessions = LearningSession::has('cards')->with('cards:id')->latest()->latest('id')->get()
            ->map(fn (LearningSession $s) => [
                'id'       => $s->id,
                'name'     => $s->name,
                'status'   => $s->status,
                'date'     => $s->created_at->format('Y-m-d'),
                'card_ids' => $s->cards->pluck('id'),
            ]);

        return response()->json([
            'count'       => $cards->count(),
            'exported_at' => now()->toISOString(),
            'cards'       => $cards,
            'sessions'    => $sessions,
        ]);
    }
}
