<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../modelos/Reporte.php';

// El acceso (sesión + rol_gerente) ya se validó en la página pública del reporte.
iniciarSesion();

/*
 * ============================================================
 * LECTURA DE FILTROS
 * Los reportes solo consultan, por eso usan GET (sin CSRF).
 * ============================================================
 */
function enteroOpcional(mixed $valor): ?int
{
    $id = filter_var($valor ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    return $id === false ? null : $id;
}

function fechaOpcional(mixed $valor): ?string
{
    $texto = trim((string) ($valor ?? ''));
    if ($texto === '') {
        return null;
    }
    $fecha = DateTime::createFromFormat('!Y-m-d', $texto);
    return ($fecha && $fecha->format('Y-m-d') === $texto) ? $texto : null;
}

/*
 * ============================================================
 * CATÁLOGOS PARA LOS FILTROS
 * ============================================================
 */
$errores = [];
$proveedores = $zonas = $transportistas = [];

try {
    if ($tipoReporte === 'inventario') {
        $proveedores = Reporte::listaProveedores();
        $zonas       = Reporte::listaZonas();
    } else {
        $transportistas = Reporte::listaTransportistas();
    }
} catch (PDOException $e) {
    error_log('Error al cargar catálogos de reportes: ' . $e->getMessage());
    $errores['general'] = 'No se pudieron cargar los filtros. Inténtalo de nuevo.';
}

/*
 * ============================================================
 * FILTROS SELECCIONADOS (se conservan en el formulario)
 * ============================================================
 */
$reporte = isset($_GET['generar']) ? $tipoReporte : '';

$zonaTexto = trim((string) ($_GET['zona'] ?? ''));
$zona      = enteroOpcional($zonaTexto);

$filtrosInventario = [
    'id_proveedor' => enteroOpcional($_GET['id_proveedor'] ?? null),
    'zona'         => ($zona !== null && in_array($zona, $zonas, true)) ? $zona : null,
];

$fechaTexto = trim((string) ($_GET['fecha'] ?? ''));

$filtrosRutas = [
    'fecha'            => fechaOpcional($fechaTexto),
    'id_transportista' => enteroOpcional($_GET['id_transportista'] ?? null),
];

// null = aún no se genera; [] = se generó sin resultados
$resultadoInventario = null;
$resultadoRutas      = null;
$totalesInventario   = null;

/*
 * ============================================================
 * GENERAR EL REPORTE SOLICITADO
 * ============================================================
 */
if ($reporte === 'inventario' && empty($errores['general'])) {
    if ($zonaTexto !== '' && $filtrosInventario['zona'] === null) {
        $errores['inventario'] = 'La zona seleccionada no es válida.';
    } else {
        try {
            $resultadoInventario = Reporte::inventarioPorProveedor(
                $filtrosInventario['id_proveedor'],
                $filtrosInventario['zona']
            );

            $totalesInventario = [
                'productos' => array_sum(array_map('intval', array_column($resultadoInventario, 'total_productos'))),
                'unidades'  => array_sum(array_map('intval', array_column($resultadoInventario, 'unidades_totales'))),
                'valor'     => array_sum(array_map('floatval', array_column($resultadoInventario, 'valor_inventario'))),
            ];
        } catch (PDOException $e) {
            error_log('Error en reporte de inventario: ' . $e->getMessage());
            $errores['inventario'] = 'No se pudo generar el reporte de inventario.';
        }
    }
}

if ($reporte === 'rutas' && empty($errores['general'])) {
    if ($fechaTexto !== '' && $filtrosRutas['fecha'] === null) {
        $errores['rutas'] = 'La fecha seleccionada no es válida.';
    } else {
        try {
            $resultadoRutas = Reporte::rutasConEntregasPendientes(
                $filtrosRutas['fecha'],
                $filtrosRutas['id_transportista']
            );
        } catch (PDOException $e) {
            error_log('Error en reporte de rutas: ' . $e->getMessage());
            $errores['rutas'] = 'No se pudo generar el reporte de rutas.';
        }
    }
}

$flash = obtenerFlash();

$titulo = $tipoReporte === 'inventario'
    ? 'Reporte de inventario por proveedor'
    : 'Reporte de rutas con entregas pendientes';

require __DIR__ . '/../vistas/'
    . ($tipoReporte === 'inventario'
        ? 'reporte_inventario_vista.php'
        : 'reporte_rutas_vista.php');
