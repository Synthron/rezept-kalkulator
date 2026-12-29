<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Decimal;
use App\Core\Request;
use App\Core\Response;
use App\Domain\Anzeige;
use App\Domain\Einheiten;
use App\Domain\Kalkulator;
use App\Repository\ArtikelRepository;
use App\Repository\EndproduktRepository;
use App\Repository\RezeptRepository;

final class EinkaufslisteController extends Controller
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

        $positionen = [];
        $chargen = [];
        $summeEinkauf = '0';
        $summeVerbrauch = '0';
        $fehler = null;

        if ($request->method() === 'POST') {
            if (!Csrf::verify($request->input('_csrf'))) {
                $fehler = 'Ungültiges Formular-Token.';
            } else {
                try {
                    $endproduktEintraege = [];
                    foreach (($request->all()['endprodukt_anzahl'] ?? []) as $id => $anzahl) {
                        $anzahl = trim((string) $anzahl);
                        if ($anzahl === '' || $anzahl === '0') {
                            continue;
                        }
                        $endprodukt = (new EndproduktRepository())->finde((int) $id, $userId);
                        if ($endprodukt !== null) {
                            $endproduktEintraege[] = [$endprodukt, $anzahl];
                        }
                    }

                    $rezeptEintraege = [];
                    foreach (($request->all()['rezept_menge'] ?? []) as $id => $menge) {
                        $menge = trim((string) $menge);
                        if ($menge === '' || $menge === '0') {
                            continue;
                        }
                        $rezeptEintraege[] = [(int) $id, $menge];
                    }

                    $bedarf = $kalkulator->bedarf($endproduktEintraege, $rezeptEintraege);
                    $positionen = $kalkulator->einkaufsliste($bedarf);

                    $summeEinkauf = '0';
                    $summeVerbrauch = '0';
                    foreach ($positionen as $p) {
                        $summeEinkauf = Decimal::add($summeEinkauf, $p->einkaufskosten());
                        $summeVerbrauch = Decimal::add($summeVerbrauch, $p->verbrauchskosten());
                    }

                    foreach ($bedarf->rezepte as $rezeptId => $mengeBasis) {
                        $rezept = null;
                        foreach ($rezepte as $r) {
                            if ($r->id === $rezeptId) {
                                $rezept = $r;
                                break;
                            }
                        }
                        if ($rezept === null) {
                            continue;
                        }
                        $chargen[] = [
                            'name'   => $rezept->name,
                            'menge'  => Anzeige::mengeText($mengeBasis, $rezept->ausbeuteEinheit),
                            'anzahl' => Decimal::roundHalfUp(Decimal::div($mengeBasis, Einheiten::inBasis($rezept->ausbeuteMenge, $rezept->ausbeuteEinheit)), 2),
                        ];
                    }
                } catch (\Throwable $e) {
                    $fehler = $e->getMessage();
                }
            }
        }

        return $this->render('einkaufsliste', [
            'endprodukte'    => $endprodukte,
            'rezepte'        => $rezepte,
            'positionen'     => $positionen,
            'chargen'        => $chargen,
            'summeEinkauf'   => $summeEinkauf,
            'summeVerbrauch' => $summeVerbrauch,
            'fehler'         => $fehler,
        ]);
    }
}