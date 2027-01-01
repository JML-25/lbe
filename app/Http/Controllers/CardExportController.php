<?php

namespace App\Http\Controllers;

use App\Models\Card;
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

        return response()->json([
            'count'       => $cards->count(),
            'exported_at' => now()->toISOString(),
            'cards'       => $cards,
        ]);
    }
}
