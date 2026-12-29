<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Fehlermeldung;
use App\Core\Request;
use App\Core\Response;
use App\Domain\Artikel;
use App\Domain\Kalkulator;
use App\Domain\Rezept;
use App\Domain\RezeptPosition;
use App\Repository\ArtikelRepository;
use App\Repository\RezeptRepository;

final class RezepteController extends Controller
{
    public function handle(Request $request): Response
    {
        if (!Auth::check()) {
            return $this->redirect('/login');
        }

        $userId = $this->userId();
        $artikelRepo = new ArtikelRepository();
        $rezeptRepo = new RezeptRepository();
        $artikel = $artikelRepo->alle($userId);
        $rezepte = $rezeptRepo->alle($userId);
        $meldung = null;
        $fehler = null;

        if ($request->method() === 'POST') {
            if (!Csrf::verify($request->input('_csrf'))) {
                $fehler = 'Ungültiges Formular-Token.';
            } else {
                $aktion = $request->input('aktion');
                try {
                    if ($aktion === 'speichern') {
                        $rezeptId = $this->idAusEingabe($request->input('id'));
                        $positionen = $this->positionenAusFormular($request, $artikel, $rezepte, $rezeptId);
                        $rezept = new Rezept(
                            $rezeptId,
                            (string) $request->input('name', ''),
                            (string) $request->input('ausbeute_menge', ''),
                            (string) $request->input('ausbeute_einheit', ''),
                            $positionen,
                            (string) $request->input('notiz', ''),
                        );
                        $rezeptRepo->speichere($rezept, $userId);
                        $meldung = 'Rezept gespeichert.';
                    } elseif ($aktion === 'duplizieren') {
                        $rezeptRepo->dupliziere((int) $request->input('id'), $userId);
                        $meldung = 'Rezept dupliziert.';
                    } elseif ($aktion === 'loeschen') {
                        $rezeptRepo->loesche((int) $request->input('id'), $userId);
                        $meldung = 'Rezept gelöscht.';
                    }
                } catch (\Throwable $e) {
                    $fehler = Fehlermeldung::fuer($e);
                }
            }
        }

        $rezepte = $rezeptRepo->alle($userId);
        $kalkulator = new Kalkulator($artikel, $rezepte);
        $kalkulationen = array_map(
            fn ($rezept) => $kalkulator->rezept($rezept->id),
            $rezepte,
        );

        $bearbeiten = null;
        $editId = $request->query('bearbeiten');
        if ($editId !== null) {
            $bearbeiten = $rezeptRepo->finde((int) $editId, $userId);
        }

        // Nach einem Fehler beim Speichern bleiben die Eingaben im Formular stehen.
        $eingabe = null;
        if ($fehler !== null && $request->input('aktion') === 'speichern') {
            $eingabe = [
                'id'               => (string) $request->input('id', ''),
                'name'             => (string) $request->input('name', ''),
                'ausbeute_menge'   => (string) $request->input('ausbeute_menge', ''),
                'ausbeute_einheit' => (string) $request->input('ausbeute_einheit', ''),
                'notiz'            => (string) $request->input('notiz', ''),
                'quelle'           => $request->liste('quelle'),
                'menge'            => $request->liste('menge'),
                'einheit'          => $request->liste('einheit'),
            ];
        }

        return $this->render('rezepte', [
            'eingabe'       => $eingabe,
            'artikel'       => $artikel,
            'rezepte'       => $rezepte,
            'kalkulationen' => $kalkulationen,
            'bearbeiten'    => $bearbeiten,
            'meldung'       => $meldung,
            'fehler'        => $fehler,
        ]);
    }

    /**
     * @param list<Artikel> $artikel
     * @param list<Rezept> $rezepte
     * @return list<RezeptPosition>
     */
    private function positionenAusFormular(Request $request, array $artikel, array $rezepte, ?int $ohneRezeptId): array
    {
        $quellen = $this->quellen($artikel, $rezepte, $ohneRezeptId);
        $mengen = $request->liste('menge');
        $einheiten = $request->liste('einheit');
        $quellenWerte = $request->liste('quelle');

        $positionen = [];
        $fehler = [];
        $anzahl = max(count($mengen), count($quellenWerte));
        for ($i = 0; $i < $anzahl; $i++) {
            $menge = trim((string) ($mengen[$i] ?? ''));
            $quelle = trim((string) ($quellenWerte[$i] ?? ''));
            $einheit = trim((string) ($einheiten[$i] ?? ''));
            if ($menge === '' && $quelle === '') {
                continue;
            }
            if ($quelle === '' || !isset($quellen[$quelle])) {
                $fehler[] = 'Zeile ' . ($i + 1) . ': Bitte eine Zutat auswählen.';
                continue;
            }
            if ($menge === '') {
                $fehler[] = 'Zeile ' . ($i + 1) . " ($quelle): Bitte eine Menge eingeben.";
                continue;
            }
            $q = $quellen[$quelle];
            try {
                $positionen[] = new RezeptPosition(
                    $menge,
                    $einheit === '' ? $q['einheit'] : $einheit,
                    $q['artikelId'],
                    $q['zwischenproduktId'],
                );
            } catch (\InvalidArgumentException $e) {
                $fehler[] = 'Zeile ' . ($i + 1) . " ($quelle): " . $e->getMessage();
            }
        }

        if ($fehler !== []) {
            throw new \InvalidArgumentException(implode(' ', $fehler));
        }
        return $positionen;
    }

    /**
     * @param list<Artikel> $artikel
     * @param list<Rezept> $rezepte
     * @return array<string, array{artikelId: ?int, zwischenproduktId: ?int, einheit: string}>
     */
    private function quellen(array $artikel, array $rezepte, ?int $ohneRezeptId): array
    {
        $ergebnis = [];
        foreach ($artikel as $a) {
            $ergebnis[$a->name] = [
                'artikelId'         => $a->id,
                'zwischenproduktId' => null,
                'einheit'           => $a->gebindeEinheit,
            ];
        }
        foreach ($rezepte as $r) {
            if ($r->id !== $ohneRezeptId) {
                $ergebnis[$r->name . ' (Rezept)'] = [
                    'artikelId'         => null,
                    'zwischenproduktId' => $r->id,
                    'einheit'           => $r->ausbeuteEinheit,
                ];
            }
        }
        return $ergebnis;
    }

    private function idAusEingabe(?string $wert): ?int
    {
        return ($wert !== null && $wert !== '') ? (int) $wert : null;
    }
}