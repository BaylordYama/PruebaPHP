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

-- Datos de ejemplo para verificar el informe de inmediato
INSERT INTO personas (numero_doc, primer_nombre, segundo_nombre, apellidos, direccion, telefono, ciudad, es_propietario, es_conductor) VALUES
('10102020', 'Carlos', 'Andrés', 'Gómez Ruiz', 'Cra 15 # 45-20', '3104567890', 'Bogotá', 1, 1),
('30304040', 'Marta', 'Lucía', 'Pérez Díaz', 'Cl 80 # 12-30', '3209876543', 'Bogotá', 1, 0),
('50506060', 'Juan', NULL, 'Rojas Castro', 'Av Suba # 100-15', '3152223344', 'Bogotá', 0, 1),
('70708080', 'Diana', 'Carolina', 'Mendoza Gil', 'Cra 7 # 32-10', '3001112233', 'Chía', 0, 1);

INSERT INTO vehiculos (placa, color, marca, tipo_vehiculo, propietario_doc) VALUES
('ABC123', 'Blanco', 'Chevrolet', 'particular', '10102020'),
('XYZ789', 'Amarillo', 'Hyundai', 'publico', '30304040'),
('LMN456', 'Blanco', 'Kia', 'publico', '30304040');

-- ABC123 (particular): propietario es el mismo conductor
INSERT INTO turnos (placa_vehiculo, conductor_doc, en_turno) VALUES
('ABC123', '10102020', 0);

-- XYZ789 (publico con turno activo): solo saldrá Juan Rojas en el informe
INSERT INTO turnos (placa_vehiculo, conductor_doc, en_turno) VALUES
('XYZ789', '50506060', 1),
('XYZ789', '70708080', 0);

-- LMN456 (publico sin turno activo): saldrán todos los conductores habilitados
INSERT INTO turnos (placa_vehiculo, conductor_doc, en_turno) VALUES
('LMN456', '10102020', 0),
('LMN456', '70708080', 0);
