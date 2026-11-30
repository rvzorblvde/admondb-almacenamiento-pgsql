<?php require __DIR__ . '/parciales/header.php'; ?>

<!-- Reutiliza el layout de dos columnas de Cliente -->
<link rel="stylesheet" href="css/cliente-layout.css?v=<?= @filemtime(__DIR__ . '/../public/css/cliente-layout.css') ?: 0 ?>">

<div class="barra-acciones">
    <a class="boton-secundario" href="index.html">&larr; Volver al inicio</a>
    <a class="boton-secundario" href="entrega.php">&larr; Volver a entregas</a>
</div>

<!-- Selector de entrega: al cambiarlo se recarga la página con sus productos -->
<form id="form-seleccion" class="selector-cliente" action="detalle_entrega.php" method="GET">
    <label for="id_entrega_select">Entrega seleccionada</label>
    <div class="selector-fila">
        <select id="id_entrega_select" name="id_entrega">
            <option value="">-- Selecciona una entrega --</option>
            <?php foreach ($entregas as $e): ?>
                <option value="<?= (int) $e['id_entrega'] ?>"
                    <?= $entrega !== null && (int) $entrega['id_entrega'] === (int) $e['id_entrega'] ? 'selected' : '' ?>>
                    <?= e($e['entrega_display']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <!-- Solo se usa si JavaScript está desactivado -->
        <noscript><button type="submit" class="boton-secundario">Ver</button></noscript>
    </div>
</form>

<?php if ($entrega === null): ?>

    <p class="vacio">
        <?= empty($entregas)
            ? 'No hay entregas registradas. Registra una en la sección de Entregas.'
            : 'Selecciona una entrega para ver y administrar sus productos.' ?>
    </p>

<?php else: ?>

<div class="panel-doble">

    <!-- Izquierda -> Formulario -->
    <section class="panel-formulario">
        <h2 id="titulo-formulario"><?= $esEdicion ? 'Editar producto' : 'Agregar producto' ?></h2>

        <?php if (!$editable): ?>
            <p class="vacio">
                La entrega tiene estado <?= e($entrega['estado_entrega']) ?>; sus productos solo se pueden consultar.
            </p>
        <?php else: ?>

            <?php if (!empty($errores['general'])): ?>
                <p class="mensaje-error" role="alert"><?= e($errores['general']) ?></p>
            <?php endif; ?>

            <form id="form-detalle" action="detalle_entrega.php" method="POST">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <!-- El producto se guarda en la entrega elegida en el selector -->
                <input type="hidden" name="id_entrega" value="<?= (int) $entrega['id_entrega'] ?>">
                <!-- Producto del renglón seleccionado (identifica el registro junto con la entrega) -->
                <input type="hidden" name="id_producto_original" value="<?= e($datos['id_producto_original']) ?>">

                <!-- Producto -->
                <label for="id_producto">Producto seleccionado</label>
                <select id="id_producto" name="id_producto" required>
                    <option value="">Seleccione un producto</option>

                    <?php foreach ($productos as $producto): ?>
                        <option value="<?= (int) $producto['id_producto'] ?>"
                                data-stock="<?= (int) $producto['stock'] ?>"
                            <?= (string) $datos['id_producto'] === (string) $producto['id_producto'] ? 'selected' : '' ?>>
                            <?= e($producto['producto_display']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <span class="contador" id="stock-disponible"></span>

                <?php if (!empty($errores['id_producto'])): ?>
                    <span class="texto-error"><?= e($errores['id_producto']) ?></span>
                <?php endif; ?>

                <!-- Cantidad -->
                <label for="cantidad_entregada">Cantidad de producto(s)</label>
                <input type="number" id="cantidad_entregada" name="cantidad_entregada"
                       value="<?= e($datos['cantidad_entregada']) ?>"
                       min="1" step="1" required>

                <?php if (!empty($errores['cantidad_entregada'])): ?>
                    <span class="texto-error"><?= e($errores['cantidad_entregada']) ?></span>
                <?php endif; ?>

                <!-- Estado: solo al modificar -->
                <div id="contenedor-estado" <?= $esEdicion ? '' : 'hidden' ?>>
                    <label for="estado_producto">Estado del producto</label>
                    <select id="estado_producto" name="estado_producto" <?= $esEdicion ? '' : 'disabled' ?>>
                        <?php foreach ($estados as $estado): ?>
                            <option value="<?= e($estado) ?>"
                                <?= $datos['estado_producto'] === $estado ? 'selected' : '' ?>>
                                <?= e($estado) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <?php if (!empty($errores['estado_producto'])): ?>
                        <span class="texto-error"><?= e($errores['estado_producto']) ?></span>
                    <?php endif; ?>
                </div>

                <!-- Acciones -->
                <div class="barra-acciones">
                    <button type="submit" name="accion" value="guardar"
                            id="btn-guardar" class="boton-principal">
                        <?= $esEdicion ? 'Guardar cambios' : 'Registrar' ?>
                    </button>

                    <button type="submit" name="accion" value="eliminar"
                            id="btn-eliminar" class="boton-peligro"
                            formnovalidate <?= $esEdicion ? '' : 'hidden' ?>>
                        Eliminar
                    </button>

                    <button type="button" id="btn-cancelar" class="boton-secundario"
                            <?= $esEdicion ? '' : 'hidden' ?>>
                        Cancelar
                    </button>
                </div>
            </form>

        <?php endif; ?>
    </section>

    <!-- Derecha -> Tabla de productos de la entrega elegida -->
    <section class="panel-lista">
        <h2>Productos de la entrega <?= e($entrega['entrega_display']) ?></h2>
        <p class="ayuda">
            <?= $editable ? 'Selecciona un registro para modificarlo o eliminarlo.' : 'Estado de la entrega: ' . e($entrega['estado_entrega']) . '.' ?>
        </p>

        <?php if (empty($detalles)): ?>
            <p class="vacio">Esta entrega todavía no tiene productos registrados.</p>
        <?php else: ?>
            <div class="tabla-contenedor">
                <table id="tabla-detalles" class="<?= $editable ? 'tabla-seleccionable' : '' ?>">
                    <thead>
                        <tr>
                            <th>Entrega</th>
                            <th>Producto y dimensiones</th>
                            <th>Cantidad</th>
                            <th>Estado</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($detalles as $detalle): ?>
                            <tr <?= $editable ? 'tabindex="0"' : '' ?>
                                class="<?= (string) $datos['id_producto_original'] === (string) $detalle['id_producto'] ? 'fila-seleccionada' : '' ?>"
                                data-id="<?= (int) $detalle['id_producto'] ?>"
                                data-cantidad="<?= (int) $detalle['cantidad_entregada'] ?>"
                                data-estado="<?= e($detalle['estado_producto']) ?>">

                                <td><?= e($entrega['entrega_display']) ?></td>
                                <td><?= e($detalle['producto_display']) ?></td>
                                <td><?= e($detalle['cantidad_entregada']) ?></td>
                                <td><?= e($detalle['estado_producto']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

</div>

<?php endif; ?>

<script src="js/detalle_entrega.js?v=<?= @filemtime(__DIR__ . '/../public/js/detalle_entrega.js') ?: 0 ?>" defer></script>

<?php require __DIR__ . '/parciales/footer.php'; ?>
