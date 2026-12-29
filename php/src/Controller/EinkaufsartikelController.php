<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Domain\Artikel;
use App\Repository\ArtikelRepository;

final class EinkaufsartikelController extends Controller
{
    public function handle(Request $request): Response
    {
        if (!Auth::check()) {
            return $this->redirect('/login');
        }

        $userId = $this->userId();
        $repo = new ArtikelRepository();
        $meldung = null;
        $fehler = null;

        if ($request->method() === 'POST') {
            if (!Csrf::verify($request->input('_csrf'))) {
                $fehler = 'Ungültiges Formular-Token.';
            } else {
                $aktion = $request->input('aktion');
                try {
                    if ($aktion === 'speichern') {
                        $artikel = new Artikel(
                            $this->idAusEingabe($request->input('id')),
                            (string) $request->input('name', ''),
                            (string) $request->input('kategorie', 'zutat'),
                            (string) $request->input('gebinde_menge', ''),
                            (string) $request->input('gebinde_einheit', ''),
                            (string) $request->input('gebinde_preis', ''),
                            (string) $request->input('lieferant', ''),
                            (string) $request->input('notiz', ''),
                        );
                        $repo->speichere($artikel, $userId);
                        $meldung = 'Artikel gespeichert.';
                    } elseif ($aktion === 'loeschen') {
                        $repo->loesche((int) $request->input('id'), $userId);
                        $meldung = 'Artikel gelöscht.';
                    }
                } catch (\Throwable $e) {
                    $fehler = $e->getMessage();
                }
            }
        }

        $bearbeiten = null;
        $editId = $request->query('bearbeiten');
        if ($editId !== null) {
            $bearbeiten = $repo->finde((int) $editId, $userId);
        }

        return $this->render('einkaufsartikel', [
            'artikel'    => $repo->alle($userId),
            'bearbeiten' => $bearbeiten,
            'meldung'    => $meldung,
            'fehler'     => $fehler,
        ]);
    }

    private function idAusEingabe(?string $wert): ?int
    {
        return ($wert !== null && $wert !== '') ? (int) $wert : null;
    }
}