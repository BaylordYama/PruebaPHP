CREATE DATABASE IF NOT EXISTS acme
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE acme;

CREATE TABLE IF NOT EXISTS personas (
    numero_doc VARCHAR(20) NOT NULL,
    primer_nombre VARCHAR(50) NOT NULL,
    segundo_nombre VARCHAR(50) NULL,
    apellidos VARCHAR(80) NOT NULL,
    direccion VARCHAR(120) NOT NULL,
    telefono VARCHAR(20) NOT NULL,
    ciudad VARCHAR(60) NOT NULL,
    es_propietario TINYINT(1) NOT NULL DEFAULT 0,
    es_conductor TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (numero_doc),
    INDEX idx_personas_roles (es_propietario, es_conductor)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS vehiculos (
    placa VARCHAR(10) NOT NULL,
    color VARCHAR(30) NOT NULL,
    marca VARCHAR(40) NOT NULL,
    tipo_vehiculo ENUM('particular', 'publico') NOT NULL,
    propietario_doc VARCHAR(20) NOT NULL,
    PRIMARY KEY (placa),
    INDEX idx_vehiculos_propietario (propietario_doc),
    INDEX idx_vehiculos_tipo (tipo_vehiculo),
    CONSTRAINT fk_vehiculos_propietario
        FOREIGN KEY (propietario_doc) REFERENCES personas (numero_doc)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS turnos (
    id_turno INT UNSIGNED NOT NULL AUTO_INCREMENT,
    placa_vehiculo VARCHAR(10) NOT NULL,
    conductor_doc VARCHAR(20) NOT NULL,
    en_turno TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id_turno),
    UNIQUE KEY uq_vehiculo_conductor (placa_vehiculo, conductor_doc),
    INDEX idx_turnos_conductor_activo (conductor_doc, en_turno),
    INDEX idx_turnos_vehiculo_activo (placa_vehiculo, en_turno),
    CONSTRAINT fk_turnos_vehiculo
        FOREIGN KEY (placa_vehiculo) REFERENCES vehiculos (placa)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT fk_turnos_conductor
        FOREIGN KEY (conductor_doc) REFERENCES personas (numero_doc)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;
