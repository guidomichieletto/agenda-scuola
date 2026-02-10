-- Init script per database 'agenda'

-- Assicurati di essere connesso al database `agenda` prima di eseguire questo script:
--    USE agenda;

-- Salt usato nello script PHP: sostituire qui se il tuo `api/secret.php` ha salt differente
SET @password_salt = 'S0m3$@ltV';

-- Dati di test: utenti
INSERT INTO users (id, surname, name, email, phone, password) VALUES
  (1, 'Rossi', 'Mario', 'mario.rossi@example.com', '3331112222', SHA2(CONCAT('mario123', @password_salt), 512)),
  (2, 'Bianchi', 'Lucia', 'lucia.bianchi@example.com', '3332223333', SHA2(CONCAT('lucia123', @password_salt), 512)),
  (3, 'Verdi', 'Guido', 'guido@example.com', '3333334444', SHA2(CONCAT('guido123', @password_salt), 512));

-- Forziamo gli id successivi
ALTER TABLE users AUTO_INCREMENT = 4;

-- Dati di test: appuntamenti
INSERT INTO appointments (id, description, venue, start_datetime, end_datetime) VALUES
  (1, 'Riunione progetto A', 'Aula 101', '2026-03-01 10:00:00', '2026-03-01 11:00:00'),
  (2, 'Colloquio genitori', 'Ufficio 2', '2026-03-05 14:30:00', '2026-03-05 15:00:00');

ALTER TABLE appointments AUTO_INCREMENT = 3;

-- Dati di test: invitati (guests)
-- appointment 1 creato da user 3 (Guido), invitati Mario(1) e Lucia(2)
INSERT INTO guests (appointment_id, user_id, can_edit, accepted) VALUES
  (1, 3, 1, 1),
  (1, 1, 0, 1),
  (1, 2, 0, 0),
  -- appointment 2 creato da user 1 (Mario)
  (2, 1, 1, 1);

-- Dati di test: promemoria
INSERT INTO reminders (user_id, description, datetime, recurrency) VALUES
  (1, 'Studiare matematica', '2026-02-20 18:00:00', NULL),
  (2, 'Scadere iscrizioni', '2026-02-25 09:00:00', 30);

-- Fine
