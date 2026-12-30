<?php

declare(strict_types=1);

/**
 * Kleiner Classmap-Autoloader ohne Composer.
 * Mehrere Klassen pro Datei sind erlaubt (z. B. Domain-Wertobjekte).
 */
spl_autoload_register(static function (string $klasse): void {
    $map = [
        // Core
        'App\\Core\\Decimal'   => __DIR__ . '/Core/Decimal.php',
        'App\\Core\\Database'  => __DIR__ . '/Core/Database.php',
        'App\\Core\\Request'   => __DIR__ . '/Core/Request.php',
        'App\\Core\\Response'  => __DIR__ . '/Core/Response.php',
        'App\\Core\\View'      => __DIR__ . '/Core/View.php',
        'App\\Core\\Session'   => __DIR__ . '/Core/Session.php',
        'App\\Core\\Csrf'      => __DIR__ . '/Core/Csrf.php',
        'App\\Core\\Auth'      => __DIR__ . '/Core/Auth.php',
        'App\\Core\\Validator' => __DIR__ . '/Core/Validator.php',
        'App\\Core\\Router'    => __DIR__ . '/Core/Router.php',
        'App\\Core\\Throttle'  => __DIR__ . '/Core/Throttle.php',
        'App\\Core\\Mailer'    => __DIR__ . '/Core/Mailer.php',
        'App\\Core\\Fehlermeldung' => __DIR__ . '/Core/Fehlermeldung.php',

        // Domain
        'App\\Domain\\Gruppe'                 => __DIR__ . '/Domain/Einheiten.php',
        'App\\Domain\\Einheiten'              => __DIR__ . '/Domain/Einheiten.php',
        'App\\Domain\\Kategorie'              => __DIR__ . '/Domain/Modelle.php',
        'App\\Domain\\Artikel'                => __DIR__ . '/Domain/Modelle.php',
        'App\\Domain\\RezeptPosition'         => __DIR__ . '/Domain/Modelle.php',
        'App\\Domain\\Rezept'                 => __DIR__ . '/Domain/Modelle.php',
        'App\\Domain\\VerpackungsPosition'    => __DIR__ . '/Domain/Modelle.php',
        'App\\Domain\\Endprodukt'             => __DIR__ . '/Domain/Modelle.php',
        'App\\Domain\\ZirkelbezugFehler'      => __DIR__ . '/Domain/Berechnung.php',
        'App\\Domain\\ReferenzFehler'         => __DIR__ . '/Domain/Berechnung.php',
        'App\\Domain\\EinheitenFehler'        => __DIR__ . '/Domain/Berechnung.php',
        'App\\Domain\\PositionsKosten'        => __DIR__ . '/Domain/Berechnung.php',
        'App\\Domain\\RezeptKalkulation'      => __DIR__ . '/Domain/Berechnung.php',
        'App\\Domain\\VerpackungsKosten'      => __DIR__ . '/Domain/Berechnung.php',
        'App\\Domain\\EndproduktKalkulation'  => __DIR__ . '/Domain/Berechnung.php',
        'App\\Domain\\Bedarf'                 => __DIR__ . '/Domain/Berechnung.php',
        'App\\Domain\\EinkaufsPosition'       => __DIR__ . '/Domain/Berechnung.php',
        'App\\Domain\\Kalkulator'             => __DIR__ . '/Domain/Berechnung.php',
        'App\\Domain\\Anzeige'                => __DIR__ . '/Domain/Anzeige.php',
        'App\\Domain\\ImportFehler'           => __DIR__ . '/Domain/Austausch.php',
        'App\\Domain\\PaketPosition'          => __DIR__ . '/Domain/Austausch.php',
        'App\\Domain\\PaketRezept'            => __DIR__ . '/Domain/Austausch.php',
        'App\\Domain\\Paket'                  => __DIR__ . '/Domain/Austausch.php',
        'App\\Domain\\Austausch'              => __DIR__ . '/Domain/Austausch.php',

        // Repository
        'App\\Repository\\Repository'          => __DIR__ . '/Repository/Repository.php',
        'App\\Repository\\DoppelterNameFehler' => __DIR__ . '/Repository/Repository.php',
        'App\\Repository\\InVerwendungFehler'  => __DIR__ . '/Repository/Repository.php',
        'App\\Repository\\UserRepository'      => __DIR__ . '/Repository/UserRepository.php',
        'App\\Repository\\ArtikelRepository'   => __DIR__ . '/Repository/ArtikelRepository.php',
        'App\\Repository\\RezeptRepository'    => __DIR__ . '/Repository/RezeptRepository.php',
        'App\\Repository\\EndproduktRepository' => __DIR__ . '/Repository/EndproduktRepository.php',

        // Controller
        'App\\Controller\\Controller'                 => __DIR__ . '/Controller/Controller.php',
        'App\\Controller\\AuthController'             => __DIR__ . '/Controller/AuthController.php',
        'App\\Controller\\UebersichtController'       => __DIR__ . '/Controller/UebersichtController.php',
        'App\\Controller\\EinkaufsartikelController'  => __DIR__ . '/Controller/EinkaufsartikelController.php',
        'App\\Controller\\RezepteController'          => __DIR__ . '/Controller/RezepteController.php',
        'App\\Controller\\EndprodukteController'      => __DIR__ . '/Controller/EndprodukteController.php',
        'App\\Controller\\EinkaufslisteController'    => __DIR__ . '/Controller/EinkaufslisteController.php',
        'App\\Controller\\ImportExportController'     => __DIR__ . '/Controller/ImportExportController.php',
    ];

    if (isset($map[$klasse])) {
        require $map[$klasse];
    }
});