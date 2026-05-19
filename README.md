# 🏋️ Gym Booking Web App

> Web application in PHP e MySQL per la gestione delle prenotazioni di una palestra  
> Progetto realizzato come **capolavoro di maturità – ITIS Informatica e Telecomunicazioni**

---

## 🎯 Obiettivo

Questa applicazione simula un sistema reale di prenotazione per una palestra.

Permette di:
- registrare utenti
- effettuare login
- prenotare fasce orarie
- gestire disponibilità posti
- amministrare le fasce tramite area admin

---

## ⚙️ Tecnologie

🧠 Backend: PHP  
🗄️ Database: MySQL  
🌐 Frontend: HTML5, CSS3  
⚡ Server: Apache (XAMPP consigliato)

---

## 🗃️ Database

### 👤 utenti
- id (PK)
- nome
- email
- password (hashata)

### 🕒 fasce_orarie
- id (PK)
- orario_inizio
- orario_fine
- posti_max

### 📅 prenotazioni
- id (PK)
- id_utente (FK)
- id_fascia (FK)
- data

---

## 🚀 Funzionalità

### 👤 Utente
✔ Registrazione  
✔ Login / Logout  
✔ Visualizzazione fasce disponibili  
✔ Prenotazione fascia oraria  
✔ Visualizzazione prenotazioni  
✔ Cancellazione prenotazione  

---

### 🛠️ Admin
✔ Gestione fasce orarie  
✔ Creazione / modifica / eliminazione  
✔ Visualizzazione prenotazioni utenti  
✔ Controllo disponibilità posti  

---

## 🔐 Sicurezza

- Password protette con `password_hash()`
- Sessioni PHP per autenticazione
- Controllo accessi (user / admin)

---

## 📁 Struttura progetto

gym-booking/
│
├── config/
│ └── db.php
│
├── auth/
│ ├── login.php
│ └── register.php
│
├── user/
│ ├── dashboard.php
│ └── prenotazioni.php
│
├── admin/
│ ├── admin.php
│ └── gestione_fasce.php
│
├── assets/
│ ├── css/
│ └── js/
│
└── index.php

---

## 🧠 Competenze dimostrate

- Programmazione web lato server (PHP)
- Gestione database relazionali (MySQL)
- Query SQL (SELECT, INSERT, DELETE, JOIN)
- Sessioni e autenticazione utenti
- Architettura client-server
- Modellazione di database

---

## 📊 Possibili miglioramenti

✨ Calendario interattivo  
📧 Notifiche email  
📊 Dashboard statistiche  
📱 UI completamente responsive  
🔗 API REST  

---

## ▶️ Avvio progetto

1. Installare XAMPP / WAMP  
2. Importare database MySQL  
3. Configurare `config/db.php`  
4. Avviare Apache e MySQL  
5. Aprire nel browser: http://localhost/gym-booking

   
---

## 🎓 Progetto scolastico

Realizzato come capolavoro per l’esame di maturità  
**ITIS Informatica e Telecomunicazioni**

---

## 📄 Licenza

Progetto ad uso didattico ed educativo

