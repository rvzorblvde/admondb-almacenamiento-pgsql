<?php require __DIR__ . '/parciales/header.php'; ?>

<link rel="stylesheet" href="css/reportes.css?v=<?= @filemtime(__DIR__ . '/../public/css/reportes.css') ?: 0 ?>">

<div class="barra-acciones">
    <a class="boton-secundario" href="reportes.php">&larr; Volver a reportes</a>
</div>

<?php if (!empty($errores['general'])): ?>
    <p class="mensaje-error" role="alert"><?= e($errores['general']) ?></p>
<?php endif; ?>

<!-- ============================================================
     REPORTE 1: Inventario por proveedor
     ============================================================ -->
<section class="tarjeta-reporte" id="reporte-inventario">
    <h2>Reporte de inventario por proveedor</h2>
    <p class="ayuda"><strong>¿Qué hace este reporte?</strong> Muestra cuántos productos distintos tiene cada proveedor, sus unidades disponibles y el valor total del inventario. Permite filtrar por proveedor y zona de almacenamiento.</p>

    <form class="form-reporte" action="reporte_inventario.php" method="GET">
        <input type="hidden" name="generar" value="1">

        <div class="campo">
            <label for="id_proveedor">Proveedor</label>
            <select id="id_proveedor" name="id_proveedor">
                <option value="">Todos los proveedores</option>
                <?php foreach ($proveedores as $p): ?>
                    <option value="<?= (int) $p['id_proveedor'] ?>"
                        <?= $filtrosInventario['id_proveedor'] === (int) $p['id_proveedor'] ? 'selected' : '' ?>>
                        <?= e($p['nombre_proveedor']) ?> — <?= e($p['nombre_empresa']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="campo">
            <label for="zona">Zona</label>
            <select id="zona" name="zona">
                <option value="">Todas las zonas</option>
                <?php foreach ($zonas as $z): ?>
                    <option value="<?= (int) $z ?>"
                        <?= $filtrosInventario['zona'] === $z ? 'selected' : '' ?>>
                        Zona <?= (int) $z ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="campo campo-boton">
            <button type="submit" class="boton-principal">Generar reporte</button>
        </div>
    </form>

    <?php if (!empty($errores['inventario'])): ?>
        <p class="mensaje-error" role="alert"><?= e($errores['inventario']) ?></p>

    <?php elseif ($resultadoInventario === null): ?>
        <p class="vacio">
            Selecciona los filtros y presiona <strong>Generar reporte</strong>.
        </p>

    <?php elseif (empty($resultadoInventario)): ?>
        <?php
            $nombreProveedor = 'el proveedor seleccionado';

            foreach ($proveedores as $p) {
                if ((int) $p['id_proveedor'] === $filtrosInventario['id_proveedor']) {
                    $nombreProveedor = $p['nombre_proveedor'] . ' (' . $p['nombre_empresa'] . ')';
                    break;
                }
            }
        ?>

        <p class="vacio" role="status">
            <?php if ($filtrosInventario['id_proveedor'] !== null && $filtrosInventario['zona'] !== null): ?>
                No se encontraron productos del proveedor
                <strong><?= e($nombreProveedor) ?></strong>
                en la <strong>zona <?= (int) $filtrosInventario['zona'] ?></strong>.

            <?php elseif ($filtrosInventario['id_proveedor'] !== null): ?>
                No se encontraron productos del proveedor
                <strong><?= e($nombreProveedor) ?></strong>.

            <?php elseif ($filtrosInventario['zona'] !== null): ?>
                No se encontraron productos en la
                <strong>zona <?= (int) $filtrosInventario['zona'] ?></strong>.

            <?php else: ?>
                No hay productos registrados en el inventario.
            <?php endif; ?>
        </p>

    <?php else: ?>
        <div class="tabla-contenedor">
            <table class="tabla-reporte">
                <thead>
                    <tr>
                        <th>Proveedor</th>
                        <th>Empresa</th>
                        <th class="num">Productos</th>
                        <th class="num">Unidades</th>
                        <th class="num">Valor</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($resultadoInventario as $fila): ?>
                        <tr>
                            <td><?= e($fila['nombre_proveedor']) ?></td>
                            <td><?= e($fila['nombre_empresa']) ?></td>
                            <td class="num"><?= number_format((int) $fila['total_productos']) ?></td>
                            <td class="num"><?= number_format((int) $fila['unidades_totales']) ?></td>
                            <td class="num">$<?= number_format((float) $fila['valor_inventario'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>

                <tfoot>
                    <tr>
                        <th colspan="2">Total</th>
                        <th class="num"><?= number_format((int) $totalesInventario['productos']) ?></th>
                        <th class="num"><?= number_format((int) $totalesInventario['unidades']) ?></th>
                        <th class="num">$<?= number_format((float) $totalesInventario['valor'], 2) ?></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/parciales/footer.php'; ?>
