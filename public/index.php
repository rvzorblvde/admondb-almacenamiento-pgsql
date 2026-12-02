<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
requerirLogin();

/*
 * Tarjetas del inicio agrupadas por esquema.
 * Solo se muestran las páginas que el usuario puede abrir
 * según sus permisos en PostgreSQL.
 */
$grupos = [
    ['id' => 'g-personas', 'titulo' => 'Personas', 'clase' => 'c-personas', 'tarjetas' => [
        ['pagina' => 'cliente',       'icono' => 'i-clientes',      'titulo' => 'Clientes',       'desc' => 'Registro y estado de clientes'],
        ['pagina' => 'proveedor',     'icono' => 'i-proveedor',     'titulo' => 'Proveedores',    'desc' => 'Empresas que surten productos'],
        ['pagina' => 'transportista', 'icono' => 'i-transportista', 'titulo' => 'Transportistas', 'desc' => 'Choferes y sus datos'],
    ]],
    ['id' => 'g-logistica', 'titulo' => 'Logística', 'clase' => 'c-logistica', 'tarjetas' => [
        ['pagina' => 'transporte', 'icono' => 'i-transporte', 'titulo' => 'Transporte', 'desc' => 'Vehículos de la flota'],
        ['pagina' => 'ruta', 'icono' => 'i-ruta', 'titulo' => 'Rutas', 'desc' => 'Recorridos de entrega'],
        ['pagina' => 'entrega', 'icono' => 'i-entrega', 'titulo' => 'Entregas', 'desc' => 'Envíos programados'],
    ]],
    ['id' => 'g-inventario', 'titulo' => 'Inventario', 'clase' => 'c-inventario', 'tarjetas' => [
        ['pagina' => 'anaquel', 'icono' => 'i-anaquel', 'titulo' => 'Anaqueles', 'desc' => 'Ubicaciones del almacén'],
        ['pagina' => 'producto', 'icono' => 'i-producto', 'titulo' => 'Productos', 'desc' => 'Catálogo y existencias'],
    ]],
];

foreach ($grupos as &$grupo) {
    $grupo['tarjetas'] = array_filter(
        $grupo['tarjetas'],
        fn ($t) => puedeVerPagina($t['pagina'])
    );
}

unset($grupo);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inicio | Almacenamiento</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/inicio.css">
</head>
<body>

    <!-- Íconos SVG reutilizables (estilo trazo, 24x24) -->
    <svg xmlns="http://www.w3.org/2000/svg" width="0" height="0" style="position:absolute" aria-hidden="true">
        <symbol id="i-clientes" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></symbol>

        <symbol id="i-domicilio" viewBox="0 0 24 24"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9v12h14V9"/><path d="M10 21v-6h4v6"/></symbol>

        <symbol id="i-proveedor" viewBox="0 0 24 24"><path d="M2 21V10l6 4V10l6 4V6l8 4v11z"/><path d="M6 17h2M11 17h2M16 17h2"/></symbol>

        <symbol id="i-transportista" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="11" r="2.5"/><path d="M5.5 17a3.5 3.5 0 0 1 7 0"/><path d="M15 10h3M15 14h3"/></symbol>

        <symbol id="i-transporte" viewBox="0 0 24 24"><path d="M1 6h13v10H1z"/><path d="M14 9h4l3 3v4h-7"/><circle cx="5.5" cy="17.5" r="2"/><circle cx="17.5" cy="17.5" r="2"/></symbol>

        <symbol id="i-ruta" viewBox="0 0 24 24"><circle cx="6" cy="19" r="2.5"/><circle cx="18" cy="5" r="2.5"/><path d="M8.5 19H17a3.5 3.5 0 0 0 0-7H7a3.5 3.5 0 0 1 0-7h8.5"/></symbol>

        <symbol id="i-entrega" viewBox="0 0 24 24"><path d="M21 8 12 3 3 8v8l9 5 9-5z"/><path d="M3 8l9 5 9-5"/><path d="M12 13v8"/></symbol>

        <symbol id="i-detalle" viewBox="0 0 24 24"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 3v2h6V3"/><path d="M9 10h6M9 14h6M9 18h3"/></symbol>

        <symbol id="i-anaquel" viewBox="0 0 24 24"><path d="M4 3v18M20 3v18"/><path d="M4 8h16M4 14h16M4 20h16"/><rect x="7" y="4.5" width="3" height="3.5"/><rect x="12" y="10.5" width="4" height="3.5"/></symbol>

        <symbol id="i-producto" viewBox="0 0 24 24"><rect x="3" y="7" width="18" height="14" rx="1"/><path d="M3 7l2-4h14l2 4"/><path d="M10 11h4"/></symbol>

        <symbol id="i-reportes" viewBox="0 0 24 24"><path d="M3 3v18h18"/><path d="M8 17v-5M13 17V8M18 17v-8"/></symbol>
    </svg>

    <?php require __DIR__ . '/../vistas/parciales/barra_sesion.php'; ?>

    <div class="contenedor inicio">
        <header class="inicio-encabezado">
            <h1>Almacenamiento</h1>
        </header>

        <?php foreach ($grupos as $grupo): ?>
            <?php if (empty($grupo['tarjetas'])) continue; ?>

            <section class="grupo" aria-labelledby="<?= e($grupo['id']) ?>">
                <h2 id="<?= e($grupo['id']) ?>"><?= e($grupo['titulo']) ?></h2>

                <div class="tarjetas">
                    <?php foreach ($grupo['tarjetas'] as $t): ?>
                        <a class="tarjeta <?= e($grupo['clase']) ?>" href="<?= e($t['pagina']) ?>.php">
                            <svg class="icono" aria-hidden="true">
                                <use href="#<?= e($t['icono']) ?>"/>
                            </svg>
                            <span class="tarjeta-titulo"><?= e($t['titulo']) ?></span>
                            <span class="tarjeta-desc"><?= e($t['desc']) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>

        <?php if (tieneRol(ROL_GERENTE)): ?>
            <section class="grupo" aria-labelledby="g-reportes">
                <h2 id="g-reportes">Reportes</h2>

                <div class="tarjetas">
                    <a class="tarjeta c-reportes" href="reporte_inventario.php">
                        <svg class="icono" aria-hidden="true">
                            <use href="#i-reportes"/>
                        </svg>
                        <span class="tarjeta-titulo">Inventario por proveedor</span>
                        <span class="tarjeta-desc">Productos, existencias y valor por proveedor</span>
                    </a>

                    <a class="tarjeta c-reportes" href="reporte_rutas.php">
                        <svg class="icono" aria-hidden="true">
                            <use href="#i-reportes"/>
                        </svg>
                        <span class="tarjeta-titulo">Rutas pendientes</span>
                        <span class="tarjeta-desc">Rutas con entregas por completar</span>
                    </a>
                </div>
            </section>
        <?php endif; ?>
    </div>
</body>
</html>
