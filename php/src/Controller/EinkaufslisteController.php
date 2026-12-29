<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Decimal;
use App\Core\Fehlermeldung;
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
        $anzahlen = $request->liste('endprodukt_anzahl');
        $mengen = $request->liste('rezept_menge');

        if ($request->method() === 'POST') {
            if (!Csrf::verify($request->input('_csrf'))) {
                $fehler = 'Ungültiges Formular-Token.';
            } else {
                try {
                    $endproduktEintraege = [];
                    foreach ($endprodukte as $endprodukt) {
                        $anzahl = $this->eingabeMenge($anzahlen[$endprodukt->id] ?? '', $endprodukt->name);
                        if ($anzahl !== null) {
                            $endproduktEintraege[] = [$endprodukt, $anzahl];
                        }
                    }

                    $rezeptEintraege = [];
                    foreach ($rezepte as $r) {
                        $menge = $this->eingabeMenge($mengen[$r->id] ?? '', $r->name);
                        if ($menge !== null) {
                            $rezeptEintraege[] = [$r->id, $menge];
                        }
                    }

                    $bedarf = $kalkulator->bedarf($endproduktEintraege, $rezeptEintraege);
                    $liste = $kalkulator->einkaufsliste($bedarf);

                    foreach ($liste as $p) {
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
                    // Erst übernehmen, wenn alles berechnet werden konnte.
                    $positionen = $liste;
                } catch (\Throwable $e) {
                    $fehler = Fehlermeldung::fuer($e);
                    $chargen = [];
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
            'anzahlen'       => $anzahlen,
            'mengen'         => $mengen,
        ]);
    }

    /**
     * Liest eine Mengeneingabe (Komma oder Punkt). Leer oder 0 bedeutet "nicht einplanen".
     */
    private function eingabeMenge(string $wert, string $bezeichnung): ?string
    {
        if (trim($wert) === '') {
            return null;
        }
        try {
            $zahl = Decimal::parse($wert);
        } catch (\InvalidArgumentException $e) {
            throw new \InvalidArgumentException("$bezeichnung: " . $e->getMessage());
        }
        Decimal::requirePositive($zahl, "$bezeichnung: Menge", true);
        return Decimal::isZero($zahl) ? null : $zahl;
    }
}