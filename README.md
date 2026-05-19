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
