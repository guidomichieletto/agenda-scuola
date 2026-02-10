# Agenda Personale — Documentazione e fasi di sviluppo

![screenhome](https://github.com/guidomichieletto/agenda-scuola/blob/main/img/screenshot-home.png?raw=true)

Questo documento descrive il progetto "Agenda Personale", le fasi che hanno portato alla sua realizzazione, le ipotesi fatte in fase di analisi e le istruzioni necessarie per riprodurre l'ambiente e far funzionare l'applicazione.

**Panoramica**
- **Scopo:** una piccola web-app per gestire eventi personali: appuntamenti condivisi (con invitati) e promemoria ricorrenti.
- **Stack:** frontend in HTML/CSS/Vanilla JS (`index.html`, `js/app.js`), backend in PHP con PDO/MySQL (`api/`), database MySQL.

**Struttura principale del progetto**
- `index.html`: interfaccia utente
- `index.css`: stili
- `js/app.js`: logica client-side (autenticazione, calendario, CRUD eventi)
- `api/functions.php`: funzioni comuni (DB, autenticazione, helper)
- `api/secret.php`: configurazione DB e salt (modificare per ambiente)
- `api/auth/`: endpoint di autenticazione (`login.php`, `signup.php`, `logout.php`, `account.php`)
- `api/agenda/`: endpoint agenda (`appointments.php`, `reminders.php`, `events.php`, `users.php`)

**Prerequisiti**
- Linux / macOS / Windows
- PHP (7.4+ consigliato) con estensione `pdo_mysql` abilitata
- MySQL / MariaDB

**Configurazione e riproduzione (step-by-step)**
1. Clona o copia il progetto nella macchina di lavoro.
2. Creare il database MySQL e l'utente (ad esempio con `mysql`):

```sql
CREATE DATABASE agenda CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'agenda_user'@'localhost' IDENTIFIED BY 'changeme';
GRANT ALL PRIVILEGES ON agenda.* TO 'agenda_user'@'localhost';
FLUSH PRIVILEGES;
```

3. Creare le tabelle necessarie con lo script SQL presente in `db-script/struttura.sql`.

4. Importare i dati di test (opzionale) con `db-script/dati-esempio.sql` per avere già utenti e eventi predefiniti.

5. Copiare `api/secret.sample.php` in `api/secret.php` ed inserire i parametri di connessione corretti (`$db_host`, `$db_name`, `$db_user`, `$db_password`) e, se desiderato, cambiare `$password_salt`.

6. Avviare il server PHP e MySQL

**API e comportamenti principali**
- `POST /api/auth/signup.php` — registra un nuovo utente (campi: `surname`, `name`, `email`, `phone`, `password`).
- `POST /api/auth/login.php` — login (campi: `email`, `password`); la sessione PHP viene usata per autenticare le richieste successive.
- `POST /api/auth/logout.php` — logout (distrugge la sessione).
- `GET /api/auth/account.php` — recupera dati utente autenticato (usato per mostrare nome/email in UI).
- `GET /api/agenda/events.php?start_date=YYYY-MM-DD&end_date=YYYY-MM-DD` — lista eventi (appuntamenti e promemoria) per la visualizzazione del calendario. Gli `id` ritornate sono prefissate con `a` per appointment e `r` per reminder.
- `api/agenda/appointments.php` — gestisce CRUD degli appuntamenti (supporta `GET`, `POST`, `PUT`, `DELETE`).
- `api/agenda/reminders.php` — gestisce CRUD dei promemoria.
- `api/agenda/users.php?email=...` — recupera dati utente per email (usato per aggiungere invitati).

Nota: le API rispondono con JSON; molte funzioni lato client si aspettano `status: "success"` e dati in `data`.

**Ipotesi e scelte progettuali**
- Autenticazione: sessione PHP lato server (sessioni server-side).
- Unificazione username ed email: l'email è usata come identificativo univoco per gli utenti, quindi anche per l'autenticazione.
- Password hashing: implementato con `hash('SHA512', password . salt)` nella funzione `hash_password` in `api/functions.php`.
- Database: MySQL via PDO.
- Modellazione eventi: due tabelle concettuali (`appointments` e `reminders`) con endpoint che le unificano in `events.php`; per identificare il tipo si prefissa l'`id` con `a` o `r`.
- Controllo occupazione: quando si crea/modifica un appuntamento, si verifica che non ci siano sovrapposizioni con altri appuntamenti degli utenti invitati (non si controllano sovrapposizioni con promemoria).
- Ricorrenza: archiviata in giorni (`recurrency` int) per i promemoria; l'espansione delle occorrenze avviene dinamicamente in `events.php` per la visualizzazione nel calendario grafico.
- Permessi: la tabella `guests` ha `can_edit` e `accepted`; il creatore dell'appuntamento riceve `can_edit=1`.

Queste scelte sono state fatte per tenere il progetto semplice e facilmente riproducibile.

**Schema concettuale database**
![schemadb](https://github.com/guidomichieletto/agenda-scuola/blob/main/img/schema.png?raw=true)

**Fasi di sviluppo (cronologia / come riprodurre il percorso)**
1. Analisi dei requisiti: si è deciso che l'app dovesse supportare utenti, appuntamenti con invitati e promemoria ricorrenti.
2. Progettazione dell'architettura: separazione frontend (statico) e backend (API REST in PHP), definizione delle tabelle `users`, `appointments`, `guests`, `reminders` e degli endpoint.
3. Implementazione API di base: funzioni comuni in `api/functions.php` (DB, autenticazione, helper) e configurazione in `api/secret.php`.
4. Implementazione autenticazione: `api/auth/` (signup/login/account/logout) e integrazione con sessioni.
5. Implementazione CRUD per `appointments` e `reminders` in `api/agenda/` e l'endpoint di aggregazione `events.php`.
6. Implementazione frontend: `index.html` + `js/app.js` (interfaccia calendario, modale evento, gestione invitati, chiamate API).
7. Test manuali: registrazione, login, creazione evento, inviti, modifica/eliminazione e casi di permessi.