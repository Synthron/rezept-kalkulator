<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Fehlermeldung;
use App\Core\Request;
use App\Core\Response;
use App\Domain\Artikel;
use App\Domain\Einheiten;
use App\Domain\Endprodukt;
use App\Domain\Gruppe;
use App\Domain\Kalkulator;
use App\Domain\Kategorie;
use App\Domain\VerpackungsPosition;
use App\Repository\ArtikelRepository;
use App\Repository\EndproduktRepository;
use App\Repository\RezeptRepository;

final class EndprodukteController extends Controller
{
    public function handle(Request $request): Response
    {
        if (!Auth::check()) {
            return $this->redirect('/login');
        }

        $userId = $this->userId();
        $artikelRepo = new ArtikelRepository();
        $rezeptRepo = new RezeptRepository();
        $endproduktRepo = new EndproduktRepository();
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
                        $verpackung = $this->verpackungAusFormular($request, $artikel);
                        $endprodukt = new Endprodukt(
                            $this->idAusEingabe($request->input('id')),
                            (string) $request->input('name', ''),
                            (int) ($request->input('rezept_id') ?? 0),
                            (string) $request->input('fuellmenge', ''),
                            (string) $request->input('fuellmenge_einheit', ''),
                            $verpackung,
                        );
                        $endproduktRepo->speichere($endprodukt, $userId);
                        $meldung = 'Endprodukt gespeichert.';
                    } elseif ($aktion === 'loeschen') {
                        $endproduktRepo->loesche((int) $request->input('id'), $userId);
                        $meldung = 'Endprodukt gelöscht.';
                    }
                } catch (\Throwable $e) {
                    $fehler = Fehlermeldung::fuer($e);
                }
            }
        }

        $endprodukte = $endproduktRepo->alle($userId);
        $kalkulator = new Kalkulator($artikel, $rezepte);
        $kalkulationen = array_map(
            fn ($endprodukt) => $kalkulator->endprodukt($endprodukt),
            $endprodukte,
        );

        $bearbeiten = null;
        $editId = $request->query('bearbeiten');
        if ($editId !== null) {
            $bearbeiten = $endproduktRepo->finde((int) $editId, $userId);
        }

        // Nach einem Fehler beim Speichern bleiben die Eingaben im Formular stehen.
        $eingabe = null;
        if ($fehler !== null && $request->input('aktion') === 'speichern') {
            $eingabe = [];
            foreach (['id', 'name', 'rezept_id', 'fuellmenge', 'fuellmenge_einheit'] as $feld) {
                $eingabe[$feld] = (string) $request->input($feld, '');
            }
            $eingabe['verpackung_artikel'] = $request->liste('verpackung_artikel');
            $eingabe['verpackung_anzahl'] = $request->liste('verpackung_anzahl');
        }

        return $this->render('endprodukte', [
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
     * @return list<VerpackungsPosition>
     */
    private function verpackungAusFormular(Request $request, array $artikel): array
    {
        $optionen = [];
        foreach ($artikel as $a) {
            if ($a->kategorie === Kategorie::VERPACKUNG && Einheiten::gruppe($a->gebindeEinheit) === Gruppe::STUECK) {
                $optionen[$a->id] = $a->name;
            }
        }

        $artikelIds = $request->liste('verpackung_artikel');
        $anzahlen = $request->liste('verpackung_anzahl');

        $positionen = [];
        $fehler = [];
        $anzahl = max(count($artikelIds), count($anzahlen));
        for ($i = 0; $i < $anzahl; $i++) {
            $artikelId = (int) ($artikelIds[$i] ?? 0);
            $anzahlWert = trim((string) ($anzahlen[$i] ?? ''));
            if ($artikelId === 0 && $anzahlWert === '') {
                continue;
            }
            if ($artikelId === 0 || !isset($optionen[$artikelId])) {
                $fehler[] = 'Verpackung Zeile ' . ($i + 1) . ': Bitte eine Verpackung auswählen.';
                continue;
            }
            try {
                $positionen[] = new VerpackungsPosition($artikelId, $anzahlWert === '' ? '1' : $anzahlWert);
            } catch (\InvalidArgumentException $e) {
                $fehler[] = 'Verpackung Zeile ' . ($i + 1) . " ({$optionen[$artikelId]}): " . $e->getMessage();
            }
        }

        if ($fehler !== []) {
            throw new \InvalidArgumentException(implode(' ', $fehler));
        }
        return $positionen;
    }

    private function idAusEingabe(?string $wert): ?int
    {
        return ($wert !== null && $wert !== '') ? (int) $wert : null;
    }
}