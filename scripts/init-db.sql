-- Ejecutar UNA vez desde una instancia EC2 (RDS no es accesible desde Internet):
--   mysql -h <ENDPOINT_RDS> -u admin -p < scripts/init-db.sql
-- (La app también crea la tabla automáticamente si no existe.)
CREATE DATABASE IF NOT EXISTS appdb CHARACTER SET utf8mb4;
USE appdb;
CREATE TABLE IF NOT EXISTS mensajes (
    id     INT AUTO_INCREMENT PRIMARY KEY,
    texto  VARCHAR(255) NOT NULL,
    creado TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
