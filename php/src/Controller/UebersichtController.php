<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Domain\Kalkulator;
use App\Repository\ArtikelRepository;
use App\Repository\EndproduktRepository;
use App\Repository\RezeptRepository;

final class UebersichtController extends Controller
{
    public function handle(Request $request): Response
    {
        if (!Auth::check()) {
            return $this->redirect('/login');
        }

        $userId = $this->userId();
        $artikel = (new ArtikelRepository())->alle($userId);
        $rezepte = (new RezeptRepository())->alle($userId);
        $endprodukte = (new EndproduktRepository())->alle($userId);

        $kalkulator = new Kalkulator($artikel, $rezepte);
        $rezeptKalkulationen = array_map(
            fn ($rezept) => $kalkulator->rezept($rezept->id),
            $rezepte,
        );
        $endproduktKalkulationen = array_map(
            fn ($endprodukt) => $kalkulator->endprodukt($endprodukt),
            $endprodukte,
        );

        return $this->render('uebersicht', [
            'rezepte'    => $rezeptKalkulationen,
            'endprodukte' => $endproduktKalkulationen,
        ]);
    }
}