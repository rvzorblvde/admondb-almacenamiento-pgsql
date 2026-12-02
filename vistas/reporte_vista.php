<?php require __DIR__ . '/parciales/header.php'; ?>

        <link rel="stylesheet" href="css/reportes.css?v=<?= @filemtime(__DIR__ . '/../public/css/reportes.css') ?: 0 ?>">

        <div class="barra-acciones">
            <a class="boton-secundario" href="index.php">&larr; Volver al inicio</a>
        </div>

        <?php if (!empty($errores['general'])): ?>
            <p class="mensaje-error" role="alert"><?= e($errores['general']) ?></p>
        <?php endif; ?>

        <!-- ============================================================
             REPORTE 1: Inventario por proveedor
             ============================================================ -->
        <section class="tarjeta-reporte" id="reporte-inventario">
            <h2>Reporte de inventario por Proveedor</h2>
            <p class="ayuda">Obtiene la cantidad de Productos distintos que tiene cada Proveedor, sus Unidades disponibles con Valor total del inventario. Permite filtrar por Proveedor y Zona de almacenamiento.</p>
            <form class="form-reporte" action="reportes.php#reporte-inventario" method="GET">
                <input type="hidden" name="reporte" value="inventario">

                <div class="campo">
                    <label for="id_proveedor">Proveedor</label>
                    <select id="id_proveedor" name="id_proveedor">
                        <option value="">Todos los Proveedores</option>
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
                        <option value="">Todas las Zonas</option>
                        <?php foreach ($zonas as $z): ?>
                            <option value="<?= (int) $z ?>" <?= $filtrosInventario['zona'] === $z ? 'selected' : '' ?>>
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
                <p class="vacio">Selecciona los filtros y presiona <strong>Generar reporte</strong>.</p>
            <?php elseif (is_array($resultadoInventario) && count($resultadoInventario) === 0): ?>
            <?php
                $nombreProveedor = '';

                foreach ($proveedores as $p) {
                    if ((int) $p['id_proveedor'] === $filtrosInventario['id_proveedor']) {
                        $nombreProveedor = $p['nombre_proveedor'];
                        break;
                    }
                }
            ?>

            <p class="mensaje-inventario-vacio" role="status">
                <?php if ($filtrosInventario['id_proveedor'] !== null && $filtrosInventario['zona'] !== null): ?>
                    No se encontraron productos del proveedor
                    <strong><?= e($nombreProveedor) ?></strong>
                    en la zona
                    <strong><?= (int) $filtrosInventario['zona'] ?></strong>.

                <?php elseif ($filtrosInventario['id_proveedor'] !== null): ?>
                    No se encontraron productos del proveedor
                    <strong><?= e($nombreProveedor) ?></strong>.

                <?php elseif ($filtrosInventario['zona'] !== null): ?>
                    No se encontraron productos en la zona
                    <strong><?= (int) $filtrosInventario['zona'] ?></strong>.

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

        <!-- ============================================================
             REPORTE 2: Rutas con entregas pendientes
             ============================================================ -->
        <section class="tarjeta-reporte" id="reporte-rutas">
            <h2>Reporte de rutas con entregas pendientes</h2>
            <p class="ayuda">Obtiene las Rutas con al menos una Entrega pendiente, indicando su Fecha, Transportista asignado, Estado y cantidad de Entregas sin completar ni cancelar. Permite filtrar por Fecha de Ruta y Transportista.</p>

            <form class="form-reporte" action="reportes.php#reporte-rutas" method="GET">
                <input type="hidden" name="reporte" value="rutas">

                <div class="campo">
                    <label for="fecha">Fecha de ruta</label>
                    <input type="date" id="fecha" name="fecha" value="<?= e($filtrosRutas['fecha'] ?? '') ?>">
                </div>

                <div class="campo">
                    <label for="id_transportista">Transportista</label>
                    <select id="id_transportista" name="id_transportista">
                        <option value="">Todos los transportistas</option>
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
                <p class="vacio">Selecciona los filtros y presiona <strong>Generar reporte</strong>.</p>
            <?php elseif (empty($resultadoRutas)): ?>
                <p class="vacio">No hay rutas con entregas pendientes para los filtros seleccionados.</p>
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
