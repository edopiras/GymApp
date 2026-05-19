-- =============================================
-- GymApp - Database Schema
-- Importa questo file su phpMyAdmin o MySQL CLI
-- =============================================

CREATE DATABASE IF NOT EXISTS gymapp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gymapp;

-- =============================================
-- TABELLA: palestre
-- =============================================
CREATE TABLE palestre (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    indirizzo VARCHAR(200) NOT NULL,
    citta VARCHAR(100) NOT NULL,
    telefono VARCHAR(20),
    email VARCHAR(100),
    orario_apertura TIME DEFAULT '06:00:00',
    orario_chiusura TIME DEFAULT '22:00:00',
    capienza_max INT DEFAULT 30,
    descrizione TEXT,
    attiva TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =============================================
-- TABELLA: users
-- =============================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    cognome VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    ruolo ENUM('cliente','admin') DEFAULT 'cliente',
    ingressi_totali INT DEFAULT 0,
    ingressi_rimanenti INT DEFAULT 0,
    palestra_id INT DEFAULT NULL,
    data_nascita DATE,
    telefono VARCHAR(20),
    avatar VARCHAR(255) DEFAULT NULL,
    tema VARCHAR(10) DEFAULT 'dark',
    attivo TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (palestra_id) REFERENCES palestre(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =============================================
-- TABELLA: fasce_orarie
-- =============================================
CREATE TABLE fasce_orarie (
    id INT AUTO_INCREMENT PRIMARY KEY,
    palestra_id INT NOT NULL,
    ora_inizio TIME NOT NULL,
    ora_fine TIME NOT NULL,
    capienza INT DEFAULT 20,
    giorni_settimana VARCHAR(20) DEFAULT '1,2,3,4,5,6,7',
    attiva TINYINT(1) DEFAULT 1,
    FOREIGN KEY (palestra_id) REFERENCES palestre(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================
-- TABELLA: prenotazioni
-- =============================================
CREATE TABLE prenotazioni (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    palestra_id INT NOT NULL,
    fascia_id INT NOT NULL,
    data DATE NOT NULL,
    stato ENUM('attiva','cancellata','completata') DEFAULT 'attiva',
    ingresso_scalato TINYINT(1) DEFAULT 0,
    qr_code VARCHAR(64) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_prenotazione (user_id, fascia_id, data),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (palestra_id) REFERENCES palestre(id) ON DELETE CASCADE,
    FOREIGN KEY (fascia_id) REFERENCES fasce_orarie(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================
-- TABELLA: abbonamenti
-- =============================================
CREATE TABLE abbonamenti (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    descrizione TEXT,
    prezzo DECIMAL(10,2) NOT NULL,
    durata_giorni INT DEFAULT 30,
    ingressi_inclusi INT DEFAULT 0,
    tipo ENUM('mensile','settimanale','pacchetto','annuale') DEFAULT 'mensile',
    colore VARCHAR(20) DEFAULT '#6366f1',
    popolare TINYINT(1) DEFAULT 0,
    attivo TINYINT(1) DEFAULT 1
) ENGINE=InnoDB;

-- =============================================
-- TABELLA: acquisti_abbonamenti
-- =============================================
CREATE TABLE acquisti_abbonamenti (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    abbonamento_id INT NOT NULL,
    data_acquisto TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_scadenza DATE,
    prezzo_pagato DECIMAL(10,2),
    stato ENUM('attivo','scaduto','cancellato') DEFAULT 'attivo',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (abbonamento_id) REFERENCES abbonamenti(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================
-- TABELLA: schede_allenamento
-- =============================================
CREATE TABLE schede_allenamento (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    nome VARCHAR(100) DEFAULT 'La mia scheda',
    giorno_settimana TINYINT NOT NULL COMMENT '1=Lun, 2=Mar, ..., 7=Dom',
    gruppo_muscolare VARCHAR(100) NOT NULL,
    descrizione TEXT,
    attiva TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================
-- TABELLA: esercizi_scheda
-- =============================================
CREATE TABLE esercizi_scheda (
    id INT AUTO_INCREMENT PRIMARY KEY,
    scheda_id INT NOT NULL,
    nome_esercizio VARCHAR(150) NOT NULL,
    serie INT DEFAULT 3,
    ripetizioni VARCHAR(30) DEFAULT '10',
    recupero_sec INT DEFAULT 60,
    note TEXT,
    ordine INT DEFAULT 0,
    FOREIGN KEY (scheda_id) REFERENCES schede_allenamento(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================
-- TABELLA: avvisi
-- =============================================
CREATE TABLE avvisi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    palestra_id INT,
    titolo VARCHAR(200) NOT NULL,
    testo TEXT NOT NULL,
    tipo ENUM('info','warning','success','danger') DEFAULT 'info',
    data_inizio DATE,
    data_fine DATE,
    attivo TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (palestra_id) REFERENCES palestre(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =============================================
-- TABELLA: storico_accessi (extra)
-- =============================================
CREATE TABLE storico_accessi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    palestra_id INT NOT NULL,
    prenotazione_id INT,
    data_accesso TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    tipo ENUM('prenotazione','ingresso_diretto') DEFAULT 'prenotazione',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (palestra_id) REFERENCES palestre(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================
-- DATI DI ESEMPIO
-- =============================================

-- Palestre
INSERT INTO palestre (nome, indirizzo, citta, telefono, email, capienza_max, descrizione) VALUES
('FitZone Napoli Centro', 'Via Toledo 120', 'Napoli', '081-1234567', 'napoli@fitzone.it', 25, 'La palestra più moderna del centro di Napoli'),
('PowerGym Vomero', 'Via Scarlatti 45', 'Napoli', '081-9876543', 'vomero@powergym.it', 30, 'Specializzata in powerlifting e bodybuilding'),
('AquaFit Posillipo', 'Via Posillipo 78', 'Napoli', '081-5554433', 'info@aquafit.it', 20, 'Palestra con piscina e corsi acquatici');

-- Admin utente (password: Admin123!)
INSERT INTO users (nome, cognome, email, password, ruolo, ingressi_totali, ingressi_rimanenti, palestra_id) VALUES
('Mario', 'Rossi', 'admin@gymapp.it', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 999, 999, 1);

-- Cliente demo (password: Cliente123!)
INSERT INTO users (nome, cognome, email, password, ruolo, ingressi_totali, ingressi_rimanenti, palestra_id) VALUES
('Luca', 'Bianchi', 'luca@example.it', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'cliente', 20, 12, 1);

-- Fasce orarie palestra 1
INSERT INTO fasce_orarie (palestra_id, ora_inizio, ora_fine, capienza) VALUES
(1, '06:00:00', '07:00:00', 15),
(1, '07:00:00', '08:00:00', 20),
(1, '08:00:00', '09:00:00', 25),
(1, '09:00:00', '10:00:00', 25),
(1, '10:00:00', '11:00:00', 20),
(1, '11:00:00', '12:00:00', 15),
(1, '15:00:00', '16:00:00', 20),
(1, '16:00:00', '17:00:00', 25),
(1, '17:00:00', '18:00:00', 25),
(1, '18:00:00', '19:00:00', 25),
(1, '19:00:00', '20:00:00', 25),
(1, '20:00:00', '21:00:00', 20);

-- Fasce orarie palestra 2
INSERT INTO fasce_orarie (palestra_id, ora_inizio, ora_fine, capienza) VALUES
(2, '07:00:00', '08:00:00', 20),
(2, '08:00:00', '09:00:00', 30),
(2, '17:00:00', '18:00:00', 30),
(2, '18:00:00', '19:00:00', 30),
(2, '19:00:00', '20:00:00', 30);

-- Abbonamenti
INSERT INTO abbonamenti (nome, descrizione, prezzo, durata_giorni, ingressi_inclusi, tipo, colore, popolare) VALUES
('Pacchetto 10 ingressi', 'Ideale per chi si allena 2-3 volte a settimana', 49.90, 60, 10, 'pacchetto', '#10b981', 0),
('Pacchetto 20 ingressi', 'Il più conveniente per chi si allena regolarmente', 89.90, 90, 20, 'pacchetto', '#6366f1', 1),
('Abbonamento Settimanale', '7 giorni di accesso illimitato', 19.90, 7, 999, 'settimanale', '#f59e0b', 0),
('Abbonamento Mensile', '30 giorni di accesso illimitato', 59.90, 30, 999, 'mensile', '#ef4444', 0),
('Abbonamento Annuale', 'Un anno intero al miglior prezzo', 499.00, 365, 999, 'annuale', '#8b5cf6', 0);

-- Scheda allenamento per Luca (user_id=2)
INSERT INTO schede_allenamento (user_id, nome, giorno_settimana, gruppo_muscolare) VALUES
(2, 'Scheda Push/Pull/Legs', 1, 'Petto e Tricipiti'),
(2, 'Scheda Push/Pull/Legs', 2, 'Schiena e Bicipiti'),
(2, 'Scheda Push/Pull/Legs', 3, 'Gambe e Glutei'),
(2, 'Scheda Push/Pull/Legs', 4, 'Spalle e Addominali'),
(2, 'Scheda Push/Pull/Legs', 5, 'Petto e Tricipiti');

-- Esercizi scheda 1 (Petto e Tricipiti - Lunedì)
INSERT INTO esercizi_scheda (scheda_id, nome_esercizio, serie, ripetizioni, recupero_sec, ordine) VALUES
(1, 'Panca piana con bilanciere', 4, '8-10', 90, 1),
(1, 'Panca inclinata con manubri', 3, '10-12', 75, 2),
(1, 'Croci con manubri', 3, '12-15', 60, 3),
(1, 'Dip alle parallele', 3, '10-12', 75, 4),
(1, 'French press', 3, '12', 60, 5),
(1, 'Push down al cavo', 3, '15', 45, 6);

-- Esercizi scheda 2 (Schiena e Bicipiti - Martedì)
INSERT INTO esercizi_scheda (scheda_id, nome_esercizio, serie, ripetizioni, recupero_sec, ordine) VALUES
(2, 'Trazioni alla sbarra', 4, '6-8', 90, 1),
(2, 'Rematore con bilanciere', 4, '8-10', 90, 2),
(2, 'Lat machine avanti', 3, '10-12', 75, 3),
(2, 'Rowing al cavo basso', 3, '12', 60, 4),
(2, 'Curl con bilanciere', 3, '10-12', 60, 5),
(2, 'Curl manubri alternati', 3, '12', 45, 6);

-- Esercizi scheda 3 (Gambe e Glutei - Mercoledì)
INSERT INTO esercizi_scheda (scheda_id, nome_esercizio, serie, ripetizioni, recupero_sec, ordine) VALUES
(3, 'Squat con bilanciere', 5, '5-8', 120, 1),
(3, 'Leg press', 4, '10-12', 90, 2),
(3, 'Affondi con manubri', 3, '12 per lato', 75, 3),
(3, 'Leg curl sdraiato', 3, '12-15', 60, 4),
(3, 'Calf raises in piedi', 4, '15-20', 45, 5),
(3, 'Hip thrust', 4, '12-15', 75, 6);

-- Avvisi
INSERT INTO avvisi (palestra_id, titolo, testo, tipo, data_inizio, data_fine) VALUES
(1, '🎉 Nuovo corso di Yoga', 'Da lunedì prossimo inizia il corso di Yoga ogni martedì e giovedì alle 19:00. Posti limitati!', 'success', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY)),
(1, '⚠️ Manutenzione attrezzi', 'Sabato 22 giugno dalle 8:00 alle 12:00 la palestra sarà chiusa per manutenzione ordinaria.', 'warning', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 14 DAY)),
(NULL, '💪 Promozione estate', 'Abbonamento mensile a soli €39 fino al 30 giugno! Approfitta subito.', 'info', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 20 DAY));

-- Alcune prenotazioni di esempio per Luca
INSERT INTO prenotazioni (user_id, palestra_id, fascia_id, data, stato, ingresso_scalato) VALUES
(2, 1, 10, CURDATE(), 'attiva', 0),
(2, 1, 8, DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'attiva', 0),
(2, 1, 3, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'completata', 1),
(2, 1, 4, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'completata', 1);
