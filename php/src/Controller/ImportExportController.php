<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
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
                        $ids = array_map('intval', $request->all()['rezept_ids'] ?? []);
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
                    $fehler = $e->getMessage();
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

        $artikelIds = [];
        foreach ($artikelRepo->alle($userId) as $a) {
            $artikelIds[mb_strtolower($a->name)] = $a->id;
        }
        $rezeptIds = [];
        foreach ($rezeptRepo->alle($userId) as $r) {
            $rezeptIds[mb_strtolower($r->name)] = $r->id;
        }

        $bericht = [
            'artikel_neu'       => [],
            'artikel_vorhanden' => [],
            'rezepte_neu'       => [],
            'rezepte_vorhanden' => [],
        ];

        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            foreach ($paket->artikel as $a) {
                $key = mb_strtolower($a->name);
                if (isset($artikelIds[$key])) {
                    $bericht['artikel_vorhanden'][] = $a->name;
                } else {
                    $artikelIds[$key] = $artikelRepo->schreibe($a, $userId);
                    $bericht['artikel_neu'][] = $a->name;
                }
            }

            $offen = [];
            foreach ($paket->rezepte as $pr) {
                $key = mb_strtolower($pr->kopf->name);
                if (isset($rezeptIds[$key])) {
                    $bericht['rezepte_vorhanden'][] = $pr->kopf->name;
                } else {
                    $offen[] = $pr;
                }
            }

            $importierte = [];
            foreach ($offen as $pr) {
                $importierte[mb_strtolower($pr->kopf->name)] = true;
            }
            foreach ($offen as $pr) {
                foreach ($pr->positionen as $p) {
                    if ($p->artikel !== null && !isset($artikelIds[mb_strtolower($p->artikel)])) {
                        throw new ReferenzFehler("Rezept '{$pr->kopf->name}': Artikel '{$p->artikel}' fehlt in Datei und Datenbank.");
                    }
                    $name = mb_strtolower($p->zwischenprodukt ?? '');
                    if ($p->zwischenprodukt !== null && !isset($rezeptIds[$name]) && !isset($importierte[$name])) {
                        throw new ReferenzFehler("Rezept '{$pr->kopf->name}': Zwischenprodukt '{$p->zwischenprodukt}' fehlt in Datei und Datenbank.");
                    }
                }
            }

            while ($offen !== []) {
                $bereit = [];
                foreach ($offen as $pr) {
                    $ok = true;
                    foreach ($pr->positionen as $p) {
                        if ($p->zwischenprodukt !== null && !isset($rezeptIds[mb_strtolower($p->zwischenprodukt)])) {
                            $ok = false;
                            break;
                        }
                    }
                    if ($ok) {
                        $bereit[] = $pr;
                    }
                }
                if ($bereit === []) {
                    throw new ZirkelbezugFehler(
                        'Zirkelbezug zwischen den Rezepten: ' . implode(', ', array_map(fn ($pr) => $pr->kopf->name, $offen))
                    );
                }

                foreach ($bereit as $pr) {
                    $positionen = [];
                    foreach ($pr->positionen as $p) {
                        $positionen[] = new RezeptPosition(
                            $p->menge,
                            $p->einheit,
                            $p->artikel !== null ? $artikelIds[mb_strtolower($p->artikel)] : null,
                            $p->zwischenprodukt !== null ? $rezeptIds[mb_strtolower($p->zwischenprodukt)] : null,
                        );
                    }
                    $rezept = new Rezept(
                        null,
                        $pr->kopf->name,
                        $pr->kopf->ausbeuteMenge,
                        $pr->kopf->ausbeuteEinheit,
                        $positionen,
                        $pr->kopf->notiz,
                    );
                    $rezeptIds[mb_strtolower($pr->kopf->name)] = $rezeptRepo->schreibe($pdo, $rezept, $userId);
                    $bericht['rezepte_neu'][] = $pr->kopf->name;
                }

                $offen = array_values(array_filter(
                    $offen,
                    fn ($pr) => !isset($rezeptIds[mb_strtolower($pr->kopf->name)]),
                ));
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