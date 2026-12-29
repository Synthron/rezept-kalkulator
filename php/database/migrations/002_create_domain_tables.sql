CREATE TABLE IF NOT EXISTS artikel (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id         INT UNSIGNED NOT NULL,
    name            VARCHAR(255) NOT NULL,
    kategorie       ENUM('zutat','verpackung') NOT NULL,
    gebinde_menge   DECIMAL(20,6) NOT NULL,
    gebinde_einheit VARCHAR(10) NOT NULL,
    gebinde_preis   DECIMAL(20,6) NOT NULL,
    lieferant       VARCHAR(255) NOT NULL DEFAULT '',
    notiz           TEXT NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_artikel_user_name (user_id, name),
    CONSTRAINT fk_artikel_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rezept (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id          INT UNSIGNED NOT NULL,
    name             VARCHAR(255) NOT NULL,
    ausbeute_menge   DECIMAL(20,6) NOT NULL,
    ausbeute_einheit VARCHAR(10) NOT NULL,
    notiz            TEXT NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_rezept_user_name (user_id, name),
    CONSTRAINT fk_rezept_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rezept_position (
    id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
    rezept_id          INT UNSIGNED NOT NULL,
    reihenfolge        INT NOT NULL,
    artikel_id         INT UNSIGNED NULL,
    zwischenprodukt_id INT UNSIGNED NULL,
    menge              DECIMAL(20,6) NOT NULL,
    einheit            VARCHAR(10) NOT NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_rp_rezept FOREIGN KEY (rezept_id) REFERENCES rezept(id) ON DELETE CASCADE,
    CONSTRAINT fk_rp_artikel FOREIGN KEY (artikel_id) REFERENCES artikel(id) ON DELETE RESTRICT,
    CONSTRAINT fk_rp_zwischenprodukt FOREIGN KEY (zwischenprodukt_id) REFERENCES rezept(id) ON DELETE RESTRICT,
    CONSTRAINT chk_rp_eine_quelle CHECK ((artikel_id IS NULL) <> (zwischenprodukt_id IS NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS endprodukt (
    id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id            INT UNSIGNED NOT NULL,
    name               VARCHAR(255) NOT NULL,
    rezept_id          INT UNSIGNED NOT NULL,
    fuellmenge         DECIMAL(20,6) NOT NULL,
    fuellmenge_einheit VARCHAR(10) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_endprodukt_user_name (user_id, name),
    CONSTRAINT fk_ep_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_ep_rezept FOREIGN KEY (rezept_id) REFERENCES rezept(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS endprodukt_verpackung (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    endprodukt_id INT UNSIGNED NOT NULL,
    reihenfolge   INT NOT NULL,
    artikel_id    INT UNSIGNED NOT NULL,
    anzahl        DECIMAL(20,6) NOT NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_ev_endprodukt FOREIGN KEY (endprodukt_id) REFERENCES endprodukt(id) ON DELETE CASCADE,
    CONSTRAINT fk_ev_artikel FOREIGN KEY (artikel_id) REFERENCES artikel(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;