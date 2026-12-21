<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../src/config/db.php';
require_once __DIR__ . '/../src/models/TransporteModel.php';

$errorConexion = null;
$informe = [];
$filtroPlaca = trim((string) ($_GET['placa'] ?? ''));

try {
    $pdo = obtenerConexion();
    $modelo = new TransporteModel($pdo);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $accion = $_POST['accion'] ?? '';

        try {
            if ($accion === 'registrar') {
                $vehiculo = [
                    'placa'                => $_POST['placa'] ?? '',
                    'color'                => $_POST['color'] ?? '',
                    'marca'                => $_POST['marca'] ?? '',
                    'tipo_vehiculo'        => $_POST['tipo_vehiculo'] ?? '',
                    'propietario_en_turno' => isset($_POST['propietario_en_turno']),
                ];

                $propietario = [
                    'numero_doc'     => $_POST['prop_numero_doc'] ?? '',
                    'primer_nombre'  => $_POST['prop_primer_nombre'] ?? '',
                    'segundo_nombre' => $_POST['prop_segundo_nombre'] ?? '',
                    'apellidos'      => $_POST['prop_apellidos'] ?? '',
                    'direccion'      => $_POST['prop_direccion'] ?? '',
                    'telefono'       => $_POST['prop_telefono'] ?? '',
                    'ciudad'         => $_POST['prop_ciudad'] ?? '',
                ];

                $mismoConductor = isset($_POST['mismo_conductor']) && $_POST['mismo_conductor'] === '1';
                $conductoresPost = $_POST['conductores'] ?? [];

                $modelo->registrarOperacion($vehiculo, $propietario, $mismoConductor, is_array($conductoresPost) ? $conductoresPost : []);
                $_SESSION['flash_exito'] = 'Vehículo, propietario y conductores registrados correctamente.';
            } elseif ($accion === 'cambiar_turno') {
                $idTurno = (int) ($_POST['id_turno'] ?? 0);
                $activar = ($_POST['activar'] ?? '0') === '1';
                $modelo->cambiarEstadoTurno($idTurno, $activar);
                $_SESSION['flash_exito'] = $activar
                    ? 'Turno asignado correctamente. Ahora el informe muestra únicamente al conductor activo.'
                    : 'Turno finalizado. Ahora el informe muestra todos los conductores habilitados del vehículo.';
            }
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        // Patrón Post/Redirect/Get para evitar reenvío de formularios al recargar
        header('Location: /');
        exit;
    }

    $informe = $modelo->obtenerInformeVehiculos($filtroPlaca);
} catch (Throwable $e) {
    $errorConexion = 'Error de conexión con la base de datos: ' . $e->getMessage();
}

$flashExito = $_SESSION['flash_exito'] ?? null;
$flashError = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_exito'], $_SESSION['flash_error']);

require __DIR__ . '/../views/principal.php';
