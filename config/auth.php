<?php

declare(strict_types=1);

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/conexion.php';

/*
 * ============================================================
 * auth.php
 * ------------------------------------------------------------
 * Control de acceso de la aplicación.
 *
 * No hay tabla de usuarios: el login usa los usuarios de
 * PostgreSQL y los permisos se leen de la propia BD con
 * has_table_privilege(), así que la fuente de verdad son
 * los GRANT del script SQL.
 * ============================================================
 */

// Minutos sin actividad antes de cerrar la sesión.
const MINUTOS_INACTIVIDAD = 30;

/*
 * Páginas de la aplicación:
 *  - tabla:    tabla principal (la que insertan/modifican/eliminan)
 *  - id:       campo del formulario que indica si se está editando
 *  - lee:      todo lo que la página consulta (si falta alguno, la página no se muestra)
 *  - contexto: parámetro que se conserva al regresar a la página (opcional)
 */
const PAGINAS = [
    'cliente' => [
        'tabla' => 'InfoPersona.Cliente',
        'id'    => 'id_cliente',
        'lee'   => ['InfoPersona.Cliente'],
    ],
    'domicilio' => [
        'tabla'    => 'InfoPersona.Domicilio_Cliente',
        'id'       => 'id_domicilio',
        'lee'      => ['InfoPersona.Domicilio_Cliente', 'InfoPersona.Cliente'],
        'contexto' => 'id_cliente',
    ],
    'proveedor' => [
        'tabla' => 'InfoPersona.Proveedor',
        'id'    => 'id_proveedor',
        'lee'   => ['InfoPersona.Proveedor'],
    ],
    'transportista' => [
        'tabla' => 'InfoPersona.Transportista',
        'id'    => 'id_transportista',
        'lee'   => ['InfoPersona.Transportista'],
    ],
    'transporte' => [
        'tabla' => 'InfoLogistica.Transporte',
        'id'    => 'id_transporte',
        'lee'   => ['InfoLogistica.Transporte'],
    ],
    'ruta' => [
        'tabla' => 'InfoLogistica.Ruta',
        'id'    => 'id_ruta',
        'lee'   => ['InfoLogistica.Ruta', 'InfoLogistica.Transporte', 'InfoPersona.Transportista'],
    ],
    'entrega' => [
        'tabla' => 'InfoLogistica.Entrega',
        'id'    => 'id_entrega',
        'lee'   => [
            'InfoLogistica.Entrega', 'InfoLogistica.Detalle_Entrega',
            'InfoLogistica.vw_ruta_entrega', 'InfoLogistica.vw_domicilio_entrega',
        ],
    ],
    'detalle_entrega' => [
        'tabla'    => 'InfoLogistica.Detalle_Entrega',
        'id'       => 'id_producto_original',
        'lee'      => [
            'InfoLogistica.Detalle_Entrega', 'InfoLogistica.Entrega',
            'InfoInventario.Producto', 'InfoLogistica.vw_domicilio_entrega',
        ],
        'contexto' => 'id_entrega',
    ],
    'anaquel' => [
        'tabla' => 'InfoInventario.Anaquel',
        'id'    => 'id_ubicacion',
        'lee'   => ['InfoInventario.Anaquel'],
    ],
    'producto' => [
        'tabla' => 'InfoInventario.Producto',
        'id'    => 'id_producto',
        'lee'   => ['InfoInventario.Producto', 'InfoPersona.Proveedor', 'InfoInventario.Anaquel'],
    ],
];

function haySesion(): bool
{
    iniciarSesion();
    return !empty($_SESSION['db_usuario']);
}

/** Nombre del usuario de PostgreSQL con el que se inició sesión. */
function usuarioActual(): string
{
    return (string) ($_SESSION['db_usuario'] ?? '');
}

/** Redirige al login si no hay sesión o si expiró por inactividad. */
function requerirLogin(): void
{
    if (!haySesion()) {
        redirigir('login.php');
    }

    $ultimo = (int) ($_SESSION['ultimo_acceso'] ?? 0);

    if ($ultimo > 0 && time() - $ultimo > MINUTOS_INACTIVIDAD * 60) {
        cerrarSesionUsuario();
        mensajeFlash('error', 'La sesión expiró por inactividad. Inicie sesión nuevamente.');
        redirigir('login.php');
    }

    $_SESSION['ultimo_acceso'] = time();
}

/** ¿El usuario actual tiene el privilegio indicado sobre la tabla o vista? */
function puede(string $privilegio, string $tabla): bool
{
    static $cache = [];
    $clave = $privilegio . '|' . $tabla;

    if (!isset($cache[$clave])) {
        try {
            $stmt = conectar()->prepare('SELECT has_table_privilege(:tabla, :privilegio)');
            $stmt->execute([':tabla' => $tabla, ':privilegio' => $privilegio]);
            $cache[$clave] = (bool) $stmt->fetchColumn();
        } catch (PDOException $e) {
            // La tabla no existe o no se puede consultar: se trata como "sin permiso".
            $cache[$clave] = false;
        }
    }

    return $cache[$clave];
}

/** ¿El usuario puede realizar una operación sobre una columna? */
function puedeColumna(string $privilegio, string $tabla, string $columna): bool
{
    try {
        $stmt = conectar()->prepare(
            'SELECT has_column_privilege(:tabla, :columna, :privilegio)'
        );

        $stmt->execute([
            ':tabla' => $tabla,
            ':columna' => $columna,
            ':privilegio' => $privilegio
        ]);

        return (bool) $stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log($e->getMessage());
        return false;
    }
}

/** ¿El usuario puede abrir la página? (necesita SELECT en todo lo que la página consulta) */
function puedeVerPagina(string $pagina): bool
{
    if (!isset(PAGINAS[$pagina])) {
        return false;
    }

    // Logística puede consultar productos y modificar solamente el stock.
    // No necesita acceso directo a Proveedor ni a Anaquel.
    if (
        $pagina === 'producto'
        && puede('SELECT', 'InfoInventario.Producto')
        && !puede('UPDATE', 'InfoInventario.Producto')
        && puedeColumna('UPDATE', 'InfoInventario.Producto', 'stock')
    ) {
        return true;
    }

    // Las demás páginas conservan sus verificaciones originales.
    foreach (PAGINAS[$pagina]['lee'] as $tabla) {
        if (!puede('SELECT', $tabla)) {
            return false;
        }
    }

    return true;
}

/** Qué privilegio necesita la acción enviada por el formulario. */
function privilegioDeAccion(string $accion, bool $hayId): ?string
{
    return match ($accion) {
        'eliminar'  => 'DELETE',
        'insertar'  => 'INSERT',
        'modificar' => 'UPDATE',
        'guardar'   => $hayId ? 'UPDATE' : 'INSERT',
        default     => null,
    };
}

/**
 * Protege una página: exige sesión, permiso de lectura y,
 * si se envió un formulario, el permiso de la acción solicitada.
 */
function requerirPagina(string $pagina): void
{
    requerirLogin();

    if (!puedeVerPagina($pagina)) {
        mostrarSinAcceso();
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }

    $config     = PAGINAS[$pagina];
    $hayId      = trim((string) ($_POST[$config['id']] ?? '')) !== '';
    $privilegio = privilegioDeAccion((string) ($_POST['accion'] ?? ''), $hayId);

    if ($privilegio !== null && !puede($privilegio, $config['tabla'])) {
        $textos = ['INSERT' => 'registrar', 'UPDATE' => 'modificar', 'DELETE' => 'eliminar'];

        mensajeFlash('error', 'Tu usuario no tiene permiso para ' . $textos[$privilegio] . ' en esta sección.');

        $destino = $pagina . '.php';
        $ctx = $config['contexto'] ?? null;

        if ($ctx !== null && ctype_digit((string) ($_POST[$ctx] ?? ''))) {
            $destino .= '?' . $ctx . '=' . $_POST[$ctx];
        }

        redirigir($destino);
    }
}

/*
 * ============================================================
 * Roles de grupo
 * ------------------------------------------------------------
 * Algunas secciones (como Reportes) no dependen de una tabla,
 * sino del puesto. El puesto es el rol de grupo de PostgreSQL
 * del que hereda el usuario (gerente -> rol_gerente).
 * ============================================================
 */

const ROL_GERENTE = 'rol_gerente';

/** ¿El usuario actual pertenece (directa o indirectamente) al rol de grupo indicado? */
function tieneRol(string $rol): bool
{
    static $cache = [];

    if (!isset($cache[$rol])) {
        try {
            $stmt = conectar()->prepare("SELECT pg_has_role(CAST(:rol AS name), 'MEMBER')");
            $stmt->execute([':rol' => $rol]);
            $cache[$rol] = (bool) $stmt->fetchColumn();
        } catch (PDOException $e) {
            // El rol no existe o no se puede consultar: se trata como "sin permiso".
            $cache[$rol] = false;
        }
    }

    return $cache[$rol];
}

/** Protege una página que solo puede abrir quien tenga el rol indicado. */
function requerirRol(string $rol): void
{
    requerirLogin();

    if (!tieneRol($rol)) {
        mostrarSinAcceso();
    }
}

/** Pantalla 403 para cuando se entra a una página sin permiso. */
function mostrarSinAcceso(): never
{
    http_response_code(403);
    $titulo = 'Sin acceso';
    $flash  = ['tipo' => 'error', 'texto' => 'Tu usuario no tiene permiso para ver esta sección.'];
    require __DIR__ . '/../vistas/parciales/header.php';
    echo '<div class="barra-acciones"><a class="boton-secundario" href="index.php">&larr; Volver al inicio</a></div>';
    require __DIR__ . '/../vistas/parciales/footer.php';
    exit;
}

/* Red de seguridad: un error de permisos (42501) que ningún controlador atrapó. */
set_exception_handler(function (Throwable $e): void {
    if ($e instanceof PDOException && $e->getCode() === '42501') {
        error_log('Permiso denegado: ' . $e->getMessage());
        mostrarSinAcceso();
    }

    error_log((string) $e);
    http_response_code(500);
    echo 'Ocurrió un error inesperado.';
});
