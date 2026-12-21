<?php

declare(strict_types=1);

class TransporteModel
{
    public function __construct(private PDO $pdo)
    {
    }

    /**
     * Registra un vehículo, su propietario y sus conductores habilitados
     * garantizando las reglas de negocio de turno único.
     */
    public function registrarOperacion(array $vehiculo, array $propietario, bool $mismoConductor, array $conductores): void
    {
        $placa = strtoupper(trim($vehiculo['placa'] ?? ''));
        $color = trim($vehiculo['color'] ?? '');
        $marca = trim($vehiculo['marca'] ?? '');
        $tipo  = $vehiculo['tipo_vehiculo'] ?? '';

        if ($placa === '' || $color === '' || $marca === '' || !in_array($tipo, ['particular', 'publico'], true)) {
            throw new InvalidArgumentException('Todos los datos del vehículo son obligatorios y el tipo debe ser particular o público.');
        }

        $this->validarPersona($propietario, 'propietario');

        // Construir lista final de conductores evitando duplicados por cédula
        $listaConductores = [];

        if ($mismoConductor) {
            $listaConductores[$propietario['numero_doc']] = [
                'persona'  => $propietario,
                'en_turno' => ($tipo === 'publico' && !empty($vehiculo['propietario_en_turno'])) ? 1 : 0,
            ];
        }

        foreach ($conductores as $cond) {
            $doc = trim($cond['numero_doc'] ?? '');
            if ($doc === '') {
                continue;
            }
            $this->validarPersona($cond, 'conductor');

            if (isset($listaConductores[$doc])) {
                throw new InvalidArgumentException("El conductor con cédula {$doc} está repetido en el formulario.");
            }

            $listaConductores[$doc] = [
                'persona'  => $cond,
                'en_turno' => ($tipo === 'publico' && !empty($cond['en_turno'])) ? 1 : 0,
            ];
        }

        if (count($listaConductores) === 0) {
            throw new InvalidArgumentException('Debes asignar al menos un conductor al vehículo.');
        }

        // Validar regla de turno único para vehículos públicos
        $conductoresActivos = array_filter($listaConductores, static fn(array $c): bool => $c['en_turno'] === 1);
        if ($tipo === 'publico' && count($conductoresActivos) > 1) {
            throw new InvalidArgumentException('Un vehículo público solo puede tener un conductor en turno al mismo tiempo.');
        }

        $this->pdo->beginTransaction();

        try {
            // Verificar que la placa no exista
            $stmtExiste = $this->pdo->prepare('SELECT 1 FROM vehiculos WHERE placa = :placa LIMIT 1');
            $stmtExiste->execute([':placa' => $placa]);
            if ($stmtExiste->fetchColumn()) {
                throw new InvalidArgumentException("Ya existe un vehículo registrado con la placa {$placa}.");
            }

            // Verificar que el conductor marcado en turno no esté activo en otro vehículo
            foreach ($conductoresActivos as $docActivo => $info) {
                $stmtOcupado = $this->pdo->prepare(
                    'SELECT placa_vehiculo FROM turnos WHERE conductor_doc = :doc AND en_turno = 1 LIMIT 1'
                );
                $stmtOcupado->execute([':doc' => $docActivo]);
                $placaOcupada = $stmtOcupado->fetchColumn();
                if ($placaOcupada) {
                    throw new InvalidArgumentException(
                        "El conductor con cédula {$docActivo} ya se encuentra en turno activo en el vehículo {$placaOcupada}."
                    );
                }
            }

            // 1. Guardar o actualizar propietario preservando roles previos
            $this->guardarPersona($propietario, true, $mismoConductor);

            // 2. Insertar vehículo
            $stmtVeh = $this->pdo->prepare(
                'INSERT INTO vehiculos (placa, color, marca, tipo_vehiculo, propietario_doc)
                 VALUES (:placa, :color, :marca, :tipo, :prop_doc)'
            );
            $stmtVeh->execute([
                ':placa'    => $placa,
                ':color'    => $color,
                ':marca'    => $marca,
                ':tipo'     => $tipo,
                ':prop_doc' => trim($propietario['numero_doc']),
            ]);

            // 3. Guardar conductores y vincularlos en la tabla turnos
            $stmtTurno = $this->pdo->prepare(
                'INSERT INTO turnos (placa_vehiculo, conductor_doc, en_turno)
                 VALUES (:placa, :cond_doc, :en_turno)'
            );

            foreach ($listaConductores as $doc => $item) {
                if ($doc !== trim($propietario['numero_doc'])) {
                    $this->guardarPersona($item['persona'], false, true);
                }
                $stmtTurno->execute([
                    ':placa'    => $placa,
                    ':cond_doc' => $doc,
                    ':en_turno' => $item['en_turno'],
                ]);
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Cambia el estado de turno de un conductor en un vehículo público.
     */
    public function cambiarEstadoTurno(int $idTurno, bool $activar): void
    {
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                'SELECT t.id_turno, t.placa_vehiculo, t.conductor_doc, v.tipo_vehiculo
                 FROM turnos t
                 INNER JOIN vehiculos v ON t.placa_vehiculo = v.placa
                 WHERE t.id_turno = :id
                 LIMIT 1'
            );
            $stmt->execute([':id' => $idTurno]);
            $turno = $stmt->fetch();

            if (!$turno) {
                throw new InvalidArgumentException('El registro de asignación no existe.');
            }
            if ($turno['tipo_vehiculo'] !== 'publico') {
                throw new InvalidArgumentException('Solo los vehículos públicos manejan asignación de turnos.');
            }

            if ($activar) {
                // Verificar que este conductor no esté en turno activo en otro vehículo
                $stmtOcupado = $this->pdo->prepare(
                    'SELECT placa_vehiculo FROM turnos
                     WHERE conductor_doc = :doc AND en_turno = 1 AND id_turno <> :id
                     LIMIT 1'
                );
                $stmtOcupado->execute([
                    ':doc' => $turno['conductor_doc'],
                    ':id'  => $idTurno,
                ]);
                $otraPlaca = $stmtOcupado->fetchColumn();
                if ($otraPlaca) {
                    throw new InvalidArgumentException(
                        "Este conductor ya está en turno activo con el vehículo {$otraPlaca}."
                    );
                }

                // Quitar turno activo previo en este mismo vehículo
                $stmtLimpiar = $this->pdo->prepare(
                    'UPDATE turnos SET en_turno = 0 WHERE placa_vehiculo = :placa'
                );
                $stmtLimpiar->execute([':placa' => $turno['placa_vehiculo']]);

                // Activar el nuevo turno
                $stmtActivar = $this->pdo->prepare(
                    'UPDATE turnos SET en_turno = 1 WHERE id_turno = :id'
                );
                $stmtActivar->execute([':id' => $idTurno]);
            } else {
                $stmtDesactivar = $this->pdo->prepare(
                    'UPDATE turnos SET en_turno = 0 WHERE id_turno = :id'
                );
                $stmtDesactivar->execute([':id' => $idTurno]);
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Consulta para el informe web:
     * - Público con turno activo -> muestra solo el conductor en turno.
     * - Público sin turno activo -> muestra todos los conductores habilitados.
     * - Particular -> muestra todos los conductores asignados.
     */
    public function obtenerInformeVehiculos(string $filtroPlaca = ''): array
    {
        $sql = "
            SELECT
                v.placa,
                v.color,
                v.marca,
                v.tipo_vehiculo,
                CONCAT_WS(' ', prop.primer_nombre, NULLIF(prop.segundo_nombre, ''), prop.apellidos) AS nombre_propietario,
                prop.numero_doc AS propietario_doc,
                CONCAT_WS(' ', cond.primer_nombre, NULLIF(cond.segundo_nombre, ''), cond.apellidos) AS nombre_conductor,
                cond.numero_doc AS conductor_doc,
                t.id_turno,
                COALESCE(t.en_turno, 0) AS en_turno
            FROM vehiculos v
            INNER JOIN personas prop ON v.propietario_doc = prop.numero_doc
            LEFT JOIN turnos t ON v.placa = t.placa_vehiculo
            LEFT JOIN personas cond ON t.conductor_doc = cond.numero_doc
            WHERE (
                v.tipo_vehiculo = 'particular'
                OR t.en_turno = 1
                OR NOT EXISTS (
                    SELECT 1
                    FROM turnos t2
                    WHERE t2.placa_vehiculo = v.placa
                      AND t2.en_turno = 1
                )
            )
        ";

        $params = [];
        if ($filtroPlaca !== '') {
            $sql .= ' AND v.placa LIKE :placa ';
            $params[':placa'] = '%' . strtoupper(trim($filtroPlaca)) . '%';
        }

        $sql .= ' ORDER BY v.placa ASC, t.en_turno DESC, cond.primer_nombre ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    private function validarPersona(array $p, string $rol): void
    {
        $requeridos = ['numero_doc', 'primer_nombre', 'apellidos', 'direccion', 'telefono', 'ciudad'];
        foreach ($requeridos as $campo) {
            if (trim((string) ($p[$campo] ?? '')) === '') {
                throw new InvalidArgumentException("Faltan datos obligatorios del {$rol} ({$campo}).");
            }
        }
    }

    private function guardarPersona(array $p, bool $esPropietario, bool $esConductor): void
    {
        $segundo = trim((string) ($p['segundo_nombre'] ?? ''));

        $sql = '
            INSERT INTO personas (
                numero_doc, primer_nombre, segundo_nombre, apellidos,
                direccion, telefono, ciudad, es_propietario, es_conductor
            ) VALUES (
                :doc, :p_nombre, :s_nombre, :apellidos,
                :direccion, :telefono, :ciudad, :es_prop, :es_cond
            )
            ON DUPLICATE KEY UPDATE
                primer_nombre  = VALUES(primer_nombre),
                segundo_nombre = VALUES(segundo_nombre),
                apellidos      = VALUES(apellidos),
                direccion      = VALUES(direccion),
                telefono       = VALUES(telefono),
                ciudad         = VALUES(ciudad),
                es_propietario = GREATEST(es_propietario, VALUES(es_propietario)),
                es_conductor   = GREATEST(es_conductor, VALUES(es_conductor))
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':doc'       => trim((string) $p['numero_doc']),
            ':p_nombre'  => trim((string) $p['primer_nombre']),
            ':s_nombre'  => $segundo !== '' ? $segundo : null,
            ':apellidos' => trim((string) $p['apellidos']),
            ':direccion' => trim((string) $p['direccion']),
            ':telefono'  => trim((string) $p['telefono']),
            ':ciudad'    => trim((string) $p['ciudad']),
            ':es_prop'   => $esPropietario ? 1 : 0,
            ':es_cond'   => $esConductor ? 1 : 0,
        ]);
    }
}
