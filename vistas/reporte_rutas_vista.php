<?php require __DIR__ . '/parciales/header.php'; ?>

<link rel="stylesheet" href="css/reportes.css?v=<?= @filemtime(__DIR__ . '/../public/css/reportes.css') ?: 0 ?>">

<div class="barra-acciones">
    <a class="boton-secundario" href="reportes.php">&larr; Volver a reportes</a>
</div>

<?php if (!empty($errores['general'])): ?>
    <p class="mensaje-error" role="alert"><?= e($errores['general']) ?></p>
<?php endif; ?>

<!-- ============================================================
     REPORTE 2: Rutas con entregas pendientes
     ============================================================ -->
<section class="tarjeta-reporte" id="reporte-rutas">
    <h2>Reporte de Rutas con Entregas pendientes</h2>
    <p class="ayuda">Obtiene las Rutas con al menos una Entrega pendiente, indicando su Fecha, Transportista asignado, Estado y cantidad de Entregas sin completar ni cancelar. Permite filtrar por Fecha de Ruta y Transportista.</p>

    <form class="form-reporte" action="reporte_rutas.php" method="GET">
        <input type="hidden" name="generar" value="1">

        <div class="campo">
            <label for="fecha">Fecha de Ruta</label>
            <input
                type="date"
                id="fecha"
                name="fecha"
                value="<?= e($filtrosRutas['fecha'] ?? '') ?>"
            >
        </div>

        <div class="campo">
            <label for="id_transportista">Transportista</label>
            <select id="id_transportista" name="id_transportista">
                <option value="">Todos los Transportistas</option>
                <?php foreach ($transportistas as $t): ?>
                    <option value="<?= (int) $t['id_transportista'] ?>"
                        <?= $filtrosRutas['id_transportista'] === (int) $t['id_transportista'] ? 'selected' : '' ?>>
                        <?= e($t['nombre_transportista']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="campo campo-boton">
            <button type="submit" class="boton-principal">Generar reporte</button>
        </div>
    </form>

    <?php if (!empty($errores['rutas'])): ?>
        <p class="mensaje-error" role="alert"><?= e($errores['rutas']) ?></p>

    <?php elseif ($resultadoRutas === null): ?>
        <p class="vacio">
            Selecciona los filtros y presiona <strong>Generar reporte</strong>.
        </p>

    <?php elseif (empty($resultadoRutas)): ?>
        <p class="vacio">
            No hay rutas con entregas pendientes para los filtros seleccionados.
        </p>

    <?php else: ?>
        <div class="tabla-contenedor">
            <table class="tabla-reporte">
                <thead>
                    <tr>
                        <th>Ruta</th>
                        <th>Fecha</th>
                        <th>Transportista</th>
                        <th>Estado</th>
                        <th class="num">Entregas pendientes</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($resultadoRutas as $fila): ?>
                        <tr>
                            <td><?= e($fila['nombre_ruta']) ?></td>
                            <td><?= e(date('d/m/Y', strtotime((string) $fila['fecha_ruta']))) ?></td>
                            <td><?= e($fila['nombre_transportista']) ?></td>
                            <td>
                                <span class="etiqueta etiqueta-ruta-<?= e(strtolower(str_replace(' ', '-', (string) $fila['estado_ruta']))) ?>">
                                    <?= e($fila['estado_ruta']) ?>
                                </span>
                            </td>
                            <td class="num"><?= (int) $fila['entregas_pendientes'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/parciales/footer.php'; ?>
