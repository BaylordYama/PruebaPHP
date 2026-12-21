<?php
function e(?string $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transportes ACME S.A. — Operaciones Diarias</title>
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<header class="topbar">
    <div class="container">
        <h1>Transportes ACME S.A.</h1>
        <p>Registro de Vehículos, Propietarios, Conductores y Control de Turnos</p>
    </div>
</header>

<main class="container">
    <?php if ($errorConexion): ?>
        <div class="alert alert-error"><?= e($errorConexion) ?></div>
    <?php endif; ?>

    <?php if ($flashExito): ?>
        <div class="alert alert-success"><?= e($flashExito) ?></div>
    <?php endif; ?>

    <?php if ($flashError): ?>
        <div class="alert alert-error"><?= e($flashError) ?></div>
    <?php endif; ?>

    <section class="card">
        <h2>1. Registro de Vehículo y Asignación de Personal</h2>
        <form method="POST" action="/" id="form-registro">
            <input type="hidden" name="accion" value="registrar">

            <fieldset>
                <legend>Datos del Vehículo</legend>
                <div class="grid-4">
                    <label>
                        Placa *
                        <input type="text" name="placa" maxlength="10" placeholder="Ej: ABC123" required>
                    </label>
                    <label>
                        Color *
                        <input type="text" name="color" maxlength="30" placeholder="Ej: Blanco" required>
                    </label>
                    <label>
                        Marca *
                        <input type="text" name="marca" maxlength="40" placeholder="Ej: Chevrolet" required>
                    </label>
                    <label>
                        Tipo de vehículo *
                        <select name="tipo_vehiculo" id="tipo_vehiculo" required>
                            <option value="publico">Público</option>
                            <option value="particular">Particular</option>
                        </select>
                    </label>
                </div>
            </fieldset>

            <fieldset>
                <legend>Datos del Propietario</legend>
                <div class="grid-3">
                    <label>
                        Número de Cédula *
                        <input type="text" name="prop_numero_doc" maxlength="20" required>
                    </label>
                    <label>
                        Primer Nombre *
                        <input type="text" name="prop_primer_nombre" maxlength="50" required>
                    </label>
                    <label>
                        Segundo Nombre
                        <input type="text" name="prop_segundo_nombre" maxlength="50">
                    </label>
                    <label>
                        Apellidos *
                        <input type="text" name="prop_apellidos" maxlength="80" required>
                    </label>
                    <label>
                        Dirección *
                        <input type="text" name="prop_direccion" maxlength="120" required>
                    </label>
                    <label>
                        Teléfono *
                        <input type="text" name="prop_telefono" maxlength="20" required>
                    </label>
                    <label>
                        Ciudad *
                        <input type="text" name="prop_ciudad" maxlength="60" required>
                    </label>
                </div>

                <div class="opciones-rol">
                    <label class="check-inline">
                        <input type="checkbox" name="mismo_conductor" id="mismo_conductor" value="1">
                        ¿El conductor es el mismo propietario?
                    </label>

                    <label class="check-inline solo-publico" id="wrap_prop_turno" style="display:none;">
                        <input type="checkbox" name="propietario_en_turno" class="chk-turno-unico">
                        Marcar propietario como <strong>En turno activo</strong> ahora
                    </label>
                </div>
            </fieldset>

            <fieldset>
                <legend>Conductores Habilitados para el Vehículo</legend>
                <p class="hint" id="hint-conductores">
                    Para vehículos públicos puedes agregar varios conductores habilitados y marcar máximo uno como <strong>En turno</strong>.
                </p>

                <div id="contenedor-conductores"></div>

                <button type="button" class="btn btn-secondary" id="btn-agregar-conductor">
                    + Agregar conductor
                </button>
            </fieldset>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Guardar Registro</button>
            </div>
        </form>
    </section>

    <section class="card">
        <div class="header-informe">
            <h2>2. Informe de Vehículos, Conductores y Propietarios</h2>
            <form method="GET" action="/" class="buscador">
                <input type="text" name="placa" value="<?= e($filtroPlaca) ?>" placeholder="Filtrar por placa...">
                <button type="submit" class="btn btn-secondary">Buscar</button>
                <?php if ($filtroPlaca !== ''): ?>
                    <a href="/" class="btn btn-link">Limpiar</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Placa</th>
                        <th>Marca</th>
                        <th>Nombre completo del conductor</th>
                        <th>Nombre completo del propietario</th>
                        <th>Tipo</th>
                        <th>Estado / Acción de turno</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($informe)): ?>
                        <tr>
                            <td colspan="6" class="empty">No hay registros para mostrar.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($informe as $fila): ?>
                            <tr>
                                <td><strong><?= e($fila['placa']) ?></strong></td>
                                <td><?= e($fila['marca']) ?></td>
                                <td>
                                    <?= $fila['nombre_conductor'] ? e($fila['nombre_conductor']) : '<em>Sin conductor asignado</em>' ?>
                                    <?php if ($fila['conductor_doc']): ?>
                                        <small class="doc-sub">(CC <?= e($fila['conductor_doc']) ?>)</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= e($fila['nombre_propietario']) ?>
                                    <small class="doc-sub">(CC <?= e($fila['propietario_doc']) ?>)</small>
                                </td>
                                <td>
                                    <span class="badge <?= $fila['tipo_vehiculo'] === 'publico' ? 'badge-pub' : 'badge-part' ?>">
                                        <?= e(ucfirst($fila['tipo_vehiculo'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($fila['tipo_vehiculo'] === 'particular'): ?>
                                        <span class="estado-texto">Particular (sin turno)</span>
                                    <?php elseif ((int) $fila['en_turno'] === 1): ?>
                                        <span class="badge badge-turno">En turno activo</span>
                                        <form method="POST" action="/" class="inline-form">
                                            <input type="hidden" name="accion" value="cambiar_turno">
                                            <input type="hidden" name="id_turno" value="<?= (int) $fila['id_turno'] ?>">
                                            <input type="hidden" name="activar" value="0">
                                            <button type="submit" class="btn-mini">Finalizar turno</button>
                                        </form>
                                    <?php elseif ($fila['id_turno']): ?>
                                        <span class="estado-texto">Habilitado (sin turno)</span>
                                        <form method="POST" action="/" class="inline-form">
                                            <input type="hidden" name="accion" value="cambiar_turno">
                                            <input type="hidden" name="id_turno" value="<?= (int) $fila['id_turno'] ?>">
                                            <input type="hidden" name="activar" value="1">
                                            <button type="submit" class="btn-mini btn-mini-primary">Poner en turno</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>

<template id="tpl-conductor">
    <div class="conductor-box">
        <div class="conductor-header">
            <strong>Conductor adicional</strong>
            <button type="button" class="btn-remove">Quitar</button>
        </div>
        <div class="grid-3">
            <label>
                Número de Cédula *
                <input type="text" data-name="numero_doc" maxlength="20" required>
            </label>
            <label>
                Primer Nombre *
                <input type="text" data-name="primer_nombre" maxlength="50" required>
            </label>
            <label>
                Segundo Nombre
                <input type="text" data-name="segundo_nombre" maxlength="50">
            </label>
            <label>
                Apellidos *
                <input type="text" data-name="apellidos" maxlength="80" required>
            </label>
            <label>
                Dirección *
                <input type="text" data-name="direccion" maxlength="120" required>
            </label>
            <label>
                Teléfono *
                <input type="text" data-name="telefono" maxlength="20" required>
            </label>
            <label>
                Ciudad *
                <input type="text" data-name="ciudad" maxlength="60" required>
            </label>
        </div>
        <label class="check-inline solo-publico">
            <input type="checkbox" data-name="en_turno" value="1" class="chk-turno-unico">
            Marcar este conductor como <strong>En turno activo</strong>
        </label>
    </div>
</template>

<script src="/assets/app.js"></script>
</body>
</html>
