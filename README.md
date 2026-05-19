🏋️ Gym Booking Web App

Web application sviluppata in PHP e MySQL per la gestione delle prenotazioni di una palestra.

Il progetto è stato realizzato come capolavoro per l’esame di maturità (ITIS Informatica e Telecomunicazioni) e simula un sistema reale di prenotazione con gestione utenti, fasce orarie e amministrazione.

📌 Obiettivo del progetto

L’obiettivo del progetto è creare una piattaforma web che permette:

agli utenti di registrarsi e accedere al sistema
di prenotare fasce orarie disponibili per la palestra
all’amministratore di gestire le fasce orarie e le prenotazioni
di simulare un sistema reale con database relazionale
⚙️ Tecnologie utilizzate
PHP (backend)
MySQL (database)
HTML5
CSS3
JavaScript (opzionale)
Apache (consigliato XAMPP/WAMP)
🗃️ Struttura del database

Il database è composto da tre tabelle principali:

utenti
id (INT, PK)
nome (VARCHAR)
email (VARCHAR)
password (VARCHAR, hashata)
fasce_orarie
id (INT, PK)
orario_inizio (TIME)
orario_fine (TIME)
posti_max (INT)
prenotazioni
id (INT, PK)
id_utente (INT, FK)
id_fascia (INT, FK)
data (DATE)
🚀 Funzionalità
Utente
Registrazione account
Login e logout
Visualizzazione fasce orarie disponibili
Prenotazione fascia oraria
Visualizzazione prenotazioni personali
Cancellazione prenotazioni
Amministratore
Accesso area admin
Creazione, modifica ed eliminazione fasce orarie
Visualizzazione tutte le prenotazioni
Controllo disponibilità posti
🔐 Sicurezza
Password salvate con hashing (password_hash in PHP)
Gestione sessioni per login
Controllo accessi per utenti e amministratori
📁 Struttura del progetto

/gym-booking
├── config/db.php
├── auth/login.php
├── auth/register.php
├── user/dashboard.php
├── user/prenotazioni.php
├── admin/admin.php
├── admin/gestione_fasce.php
├── assets/css/
├── assets/js/
└── index.php

🧠 Competenze dimostrate
Programmazione web lato server con PHP
Gestione database MySQL
Query SQL (SELECT, INSERT, DELETE, JOIN)
Autenticazione utenti e sessioni
Modellazione di database relazionali
Architettura client-server
📊 Possibili miglioramenti
Sistema notifiche email
Calendario interattivo
Dashboard con statistiche
API REST
Design responsive avanzato
▶️ Avvio del progetto
Installare XAMPP o WAMP
Importare il database MySQL
Configurare il file config/db.php
Avviare Apache e MySQL
Aprire nel browser: http://localhost/gym-booking
👨‍🎓 Progetto

Realizzato come capolavoro per l’esame di maturità
ITIS Informatica e Telecomunicazioni

📄 Licenza

Progetto ad uso scolastico ed educativo
