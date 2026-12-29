<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Fehlermeldung;
use App\Core\Request;
use App\Core\Response;
use App\Domain\Austausch;
use App\Domain\Paket;
use App\Domain\ReferenzFehler;
use App\Domain\Rezept;
use App\Domain\RezeptPosition;
use App\Domain\ZirkelbezugFehler;
use App\Repository\ArtikelRepository;
use App\Repository\RezeptRepository;

final class ImportExportController extends Controller
{
    public function handle(Request $request): Response
    {
        if (!Auth::check()) {
            return $this->redirect('/login');
        }

        $userId = $this->userId();
        $artikel = (new ArtikelRepository())->alle($userId);
        $rezepte = (new RezeptRepository())->alle($userId);
        $meldung = null;
        $fehler = null;
        $bericht = null;

        if ($request->method() === 'POST') {
            if (!Csrf::verify($request->input('_csrf'))) {
                $fehler = 'Ungültiges Formular-Token.';
            } else {
                $aktion = $request->input('aktion');
                try {
                    if ($aktion === 'exportieren') {
                        $ids = array_map('intval', $request->liste('rezept_ids'));
                        $daten = Austausch::exportiere($ids, $artikel, $rezepte);
                        $json = json_encode($daten, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
                        return new Response((string) $json, 200, [
                            'Content-Type'        => 'application/json; charset=UTF-8',
                            'Content-Disposition' => 'attachment; filename="rezepte.json"',
                        ]);
                    }

                    if ($aktion === 'importieren') {
                        $datei = $request->file('datei');
                        if ($datei === null) {
                            $fehler = 'Bitte eine Datei auswählen.';
                        } else {
                            $inhalt = file_get_contents((string) $datei['tmp_name']);
                            $daten = json_decode((string) $inhalt, true);
                            if (!is_array($daten)) {
                                $fehler = 'Die Datei ist kein gültiges JSON.';
                            } else {
                                $paket = Austausch::paketAusJson($daten);
                                $bericht = $this->importiere($paket, $userId);
                                $meldung = 'Import abgeschlossen.';
                            }
                        }
                    }
                } catch (\Throwable $e) {
                    $fehler = Fehlermeldung::fuer($e);
                }
            }
        }

        return $this->render('import_export', [
            'rezepte' => $rezepte,
            'meldung' => $meldung,
            'fehler'  => $fehler,
            'bericht' => $bericht,
        ]);
    }

    /** @return array{artikel_neu: list<string>, artikel_vorhanden: list<string>, rezepte_neu: list<string>, rezepte_vorhanden: list<string>} */
    private function importiere(Paket $paket, int $userId): array
    {
        $artikelRepo = new ArtikelRepository();
        $rezeptRepo = new RezeptRepository();

        $bericht = [
            'artikel_neu'       => [],
            'artikel_vorhanden' => [],
            'rezepte_neu'       => [],
            'rezepte_vorhanden' => [],
        ];

        // Namen werden immer über die Datenbank aufgelöst (gleiche Vergleichsregeln wie der UNIQUE-Index).
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            foreach ($paket->artikel as $a) {
                if ($artikelRepo->findeIdNachName($a->name, $userId) !== null) {
                    $bericht['artikel_vorhanden'][] = $a->name;
                } else {
                    $artikelRepo->schreibe($a, $userId);
                    $bericht['artikel_neu'][] = $a->name;
                }
            }

            $offen = [];
            $importierte = [];
            foreach ($paket->rezepte as $pr) {
                if ($rezeptRepo->findeIdNachName($pr->kopf->name, $userId) !== null) {
                    $bericht['rezepte_vorhanden'][] = $pr->kopf->name;
                } else {
                    $offen[] = $pr;
                    $importierte[mb_strtolower($pr->kopf->name)] = true;
                }
            }

            foreach ($offen as $pr) {
                foreach ($pr->positionen as $p) {
                    if ($p->artikel !== null && $artikelRepo->findeIdNachName($p->artikel, $userId) === null) {
                        throw new ReferenzFehler("Rezept '{$pr->kopf->name}': Artikel '{$p->artikel}' fehlt in Datei und Datenbank.");
                    }
                    if (
                        $p->zwischenprodukt !== null
                        && !isset($importierte[mb_strtolower($p->zwischenprodukt)])
                        && $rezeptRepo->findeIdNachName($p->zwischenprodukt, $userId) === null
                    ) {
                        throw new ReferenzFehler("Rezept '{$pr->kopf->name}': Zwischenprodukt '{$p->zwischenprodukt}' fehlt in Datei und Datenbank.");
                    }
                }
            }

            // Rezepte in Abhängigkeitsreihenfolge anlegen.
            while ($offen !== []) {
                $wartend = [];
                foreach ($offen as $pr) {
                    // Zwei Namen der Datei können für die Datenbank derselbe sein.
                    if ($rezeptRepo->findeIdNachName($pr->kopf->name, $userId) !== null) {
                        $bericht['rezepte_vorhanden'][] = $pr->kopf->name;
                        continue;
                    }

                    $positionen = [];
                    foreach ($pr->positionen as $p) {
                        $artikelId = null;
                        $zwischenproduktId = null;
                        if ($p->artikel !== null) {
                            $artikelId = $artikelRepo->findeIdNachName($p->artikel, $userId);
                        } else {
                            $zwischenproduktId = $rezeptRepo->findeIdNachName($p->zwischenprodukt, $userId);
                            if ($zwischenproduktId === null) {
                                $wartend[] = $pr;
                                continue 2;
                            }
                        }
                        $positionen[] = new RezeptPosition($p->menge, $p->einheit, $artikelId, $zwischenproduktId);
                    }

                    $rezeptRepo->schreibe($pdo, new Rezept(
                        null,
                        $pr->kopf->name,
                        $pr->kopf->ausbeuteMenge,
                        $pr->kopf->ausbeuteEinheit,
                        $positionen,
                        $pr->kopf->notiz,
                    ), $userId);
                    $bericht['rezepte_neu'][] = $pr->kopf->name;
                }

                if (count($wartend) === count($offen)) {
                    throw new ZirkelbezugFehler(
                        'Zirkelbezug zwischen den Rezepten: ' . implode(', ', array_map(fn ($pr) => $pr->kopf->name, $offen))
                    );
                }
                $offen = $wartend;
            }

            $artikelRepo->pruefeKonsistenz($userId);
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        return $bericht;
    }
}
