-- 003 De eerste admin. Wordt nooit via de website aangemaakt.
-- Wachtwoord is 'VeranderMij-2026!' en moet bij de eerste keer inloggen
-- gewijzigd worden, want moet_wachtwoord_wijzigen staat op 1.
-- Eigen hash maken:  php -r "echo password_hash('eigen-wachtwoord', PASSWORD_DEFAULT);"

INSERT INTO `login` (`voornaam`, `achternaam`, `email`, `password`, `rol`, `klas`, `moet_wachtwoord_wijzigen`)
VALUES ('Amani', 'Lahbib', 'admin@glr.nl',
        '$2y$12$9XbABqmDxHlXUehkP8J7I.b1DmMnR6CinlrTXC6c7ltRLzN0Xh7pi',
        'admin', NULL, 1)
ON DUPLICATE KEY UPDATE `rol` = 'admin';
