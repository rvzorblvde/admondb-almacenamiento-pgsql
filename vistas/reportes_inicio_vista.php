<?php require __DIR__ . '/parciales/header.php'; ?>

<link rel="stylesheet" href="css/reportes.css?v=<?= @filemtime(__DIR__ . '/../public/css/reportes.css') ?: 0 ?>">

<div class="barra-acciones">
    <a class="boton-secundario" href="index.php">&larr; Volver al inicio</a>
</div>

<h2>Reportes disponibles</h2>

<div class="lista-reportes">
    <a class="tarjeta-reporte enlace-reporte" href="reporte_inventario.php">
        <h3>Inventario por proveedor</h3>
        <p>Consulta productos, unidades y valor del inventario. Filtra por proveedor y zona.</p>
    </a>

    <a class="tarjeta-reporte enlace-reporte" href="reporte_rutas.php">
        <h3>Rutas con entregas pendientes</h3>
        <p>Consulta rutas y entregas pendientes. Filtra por fecha y transportista.</p>
    </a>
</div>

<?php require __DIR__ . '/parciales/footer.php'; ?>
