# Diseño de Base de Datos - Transportes ACME S.A.
Motor: MySQL 8.x (InnoDB, utf8mb4) | Base de datos: `acme`

## 1. Diccionario de Datos

### Tabla: `personas`
Almacena tanto a propietarios como a conductores evitando duplicación cuando una misma persona cumple ambos roles.
- `numero_doc` VARCHAR(20) NOT NULL — **PRIMARY KEY**. Número de cédula o documento.
- `primer_nombre` VARCHAR(50) NOT NULL.
- `segundo_nombre` VARCHAR(50) NULL.
- `apellidos` VARCHAR(80) NOT NULL.
- `direccion` VARCHAR(120) NOT NULL.
- `telefono` VARCHAR(20) NOT NULL.
- `ciudad` VARCHAR(60) NOT NULL.
- `es_propietario` TINYINT(1) NOT NULL DEFAULT 0 — Indica si registra vehículos como dueño.
- `es_conductor` TINYINT(1) NOT NULL DEFAULT 0 — Indica si está habilitado como conductor.
- **Índices:** `PRIMARY KEY (numero_doc)`, `INDEX idx_personas_roles (es_propietario, es_conductor)`.

### Tabla: `vehiculos`
Almacena los vehículos de la operación y su único propietario.
- `placa` VARCHAR(10) NOT NULL — **PRIMARY KEY**.
- `color` VARCHAR(30) NOT NULL.
- `marca` VARCHAR(40) NOT NULL.
- `tipo_vehiculo` ENUM('particular', 'publico') NOT NULL.
- `propietario_doc` VARCHAR(20) NOT NULL — **FOREIGN KEY** hacia `personas(numero_doc)`.
- **Índices:** `PRIMARY KEY (placa)`, `INDEX idx_vehiculos_propietario (propietario_doc)`, `INDEX idx_vehiculos_tipo (tipo_vehiculo)`.

### Tabla: `turnos`
Tabla asociativa (rompe la relación N:M entre vehículos y conductores). Registra qué conductores pueden operar cada vehículo y cuál tiene el turno activo.
- `id_turno` INT UNSIGNED NOT NULL AUTO_INCREMENT — **PRIMARY KEY**.
- `placa_vehiculo` VARCHAR(10) NOT NULL — **FOREIGN KEY** hacia `vehiculos(placa)`.
- `conductor_doc` VARCHAR(20) NOT NULL — **FOREIGN KEY** hacia `personas(numero_doc)`.
- `en_turno` TINYINT(1) NOT NULL DEFAULT 0 — `1` = en turno activo; `0` = habilitado sin turno activo.
- **Índices y restricciones:**
  - `PRIMARY KEY (id_turno)`
  - `UNIQUE KEY uq_vehiculo_conductor (placa_vehiculo, conductor_doc)` (evita duplicar el mismo conductor en el mismo vehículo).
  - `INDEX idx_turnos_conductor_activo (conductor_doc, en_turno)` (valida que un conductor activo tenga un solo vehículo).
  - `INDEX idx_turnos_vehiculo_activo (placa_vehiculo, en_turno)` (consulta el turno activo del vehículo).

## 2. Modelo Entidad-Relación (Cardinalidades)

[ personas ] 1 --------- N [ vehiculos ]
     |                           |
     | 1                         | 1
     |                           |
     +---- N [ turnos ] N -------+

- Una `persona` es propietaria de 0..N `vehiculos`; cada `vehiculo` pertenece a 1 `persona` (1:N).
- Una `persona` puede estar asignada a 0..N registros en `turnos` (1:N).
- Un `vehiculo` puede tener 0..N conductores habilitados en `turnos` (1:N).
- Regla de negocio: Para vehículos de tipo `publico`, solo puede existir como máximo un registro con `en_turno = 1` por vehículo y por conductor simultáneamente.
