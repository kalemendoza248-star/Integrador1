CREATE DATABASE IF NOT EXISTS `UtpIntegradorBuzzer` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'UtpIntegradorBuzzerBD'@'%' IDENTIFIED BY '12345678';
GRANT ALL PRIVILEGES ON `UtpIntegradorBuzzer`.* TO 'UtpIntegradorBuzzerBD'@'%';
FLUSH PRIVILEGES;

-- Base separada para las pruebas automáticas (nunca se prueba sobre la base de desarrollo).
CREATE DATABASE IF NOT EXISTS `UtpIntegradorBuzzer_test` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON `UtpIntegradorBuzzer_test`.* TO 'UtpIntegradorBuzzerBD'@'%';
FLUSH PRIVILEGES;
