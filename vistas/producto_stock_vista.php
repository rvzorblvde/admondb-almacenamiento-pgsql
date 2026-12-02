<?php
// Título de la página para el encabezado compartido.
$titulo = 'Control de stock';

require __DIR__ . '/parciales/header.php';
?>

<link rel="stylesheet" href="css/cliente-layout.css?v=<?= @filemtime(__DIR__ . '/../public/css/cliente-layout.css') ?: 0 ?>">

<div class="barra-acciones">
    <a class="boton-secundario" href="index.php">&larr; Volver al inicio</a>
</div>

<div class="panel-doble">

    <!-- Formulario de actualización de stock -->
    <section class="panel-formulario">
        <h2>Actualizar stock</h2>

        <p class="ayuda">
            Seleccione un producto para modificar sus existencias.
        </p>

        <?php if (!empty($erroresStock['general'])): ?>
            <p class="mensaje-error" role="alert">
                <?= e($erroresStock['general']) ?>
            </p>
        <?php endif; ?>

        <form id="form-producto-stock" action="producto.php" method="POST">

            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="id_producto" id="id_producto">

            <!-- Producto seleccionado -->
            <label for="nombre_producto">Producto</label>
            <input
                type="text"
                id="nombre_producto"
                placeholder="Seleccione un producto de la tabla"
                readonly
            >

            <!-- Stock -->
            <label for="stock">Stock</label>
            <input
                type="number"
                id="stock"
                name="stock"
                min="0"
                step="1"
                required
            >

            <!-- Acciones -->
            <div class="barra-acciones">
                <button
                    type="submit"
                    name="accion"
                    value="actualizar_stock"
                    id="btn-guardar"
                    class="boton-principal"
                >
                    Guardar cambios
                </button>

                <button
                    type="button"
                    id="btn-cancelar"
                    class="boton-secundario"
                >
                    Cancelar
                </button>
            </div>

        </form>
    </section>

    <!-- Tabla de productos -->
    <section class="panel-lista">
        <h2>Lista de productos</h2>

        <p class="ayuda">
            Seleccione un registro para actualizar su stock.
        </p>

        <?php if (empty($productos)): ?>
            <p class="vacio">Todavía no hay productos registrados.</p>
        <?php else: ?>

            <div class="tabla-contenedor">
                <table id="tabla-productos-stock" class="tabla-seleccionable">
                    <thead>
                        <tr>
                            <th>ID Producto</th>
                            <th>Nombre del producto</th>
                            <th>Stock</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($productos as $producto): ?>
                            <tr
                                tabindex="0"
                                data-id="<?= e($producto['id_producto']) ?>"
                                data-nombre="<?= e($producto['nombre_producto']) ?>"
                                data-stock="<?= e($producto['stock']) ?>"
                            >
                                <td><?= e($producto['id_producto']) ?></td>
                                <td><?= e($producto['nombre_producto']) ?></td>
                                <td><?= e($producto['stock']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php endif; ?>
    </section>

</div>

<script src="js/producto-stock.js?v=<?= @filemtime(__DIR__ . '/../public/js/producto-stock.js') ?: 0 ?>" defer></script>

<?php require __DIR__ . '/parciales/footer.php'; ?>
