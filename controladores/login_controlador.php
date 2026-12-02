<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/conexion.php';

/*
 * ============================================================
 * login_controlador.php
 * ------------------------------------------------------------
 * No hay tabla de usuarios: se intenta abrir una conexión a
 * PostgreSQL con el usuario y la contraseña escritos.
 * Si PostgreSQL la acepta, las credenciales son válidas y se
 * guardan en la sesión (del lado del servidor) para que cada
 * consulta se ejecute con los permisos de ese usuario.
 * ============================================================
 */

iniciarSesion();

// Si ya hay sesión, no tiene caso mostrar el login.
if (!empty($_SESSION['db_usuario'])) {
    redirigir('index.php');
}

$usuario = '';
$error   = null;
$flash   = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim((string) ($_POST['usuario'] ?? ''));
    $clave   = (string) ($_POST['clave'] ?? '');

    if (!csrfValido((string) ($_POST['csrf'] ?? ''))) {
        $error = 'La sesión expiró. Vuelva a intentarlo.';
    } elseif ($usuario === '' || $clave === '') {
        $error = 'Escriba su usuario y contraseña.';
    } elseif (mb_strlen($usuario) > 63) {
        $error = 'Usuario o contraseña incorrectos.';
    } else {
        try {
            $pdo = crearConexion($usuario, $clave);

            // Nombre real del rol tal como lo reconoce PostgreSQL.
            $nombre = (string) $pdo->query('SELECT current_user')->fetchColumn();
            $pdo = null;

            // Nuevo ID de sesión para evitar fijación de sesión.
            session_regenerate_id(true);

            $_SESSION['db_usuario']    = $nombre;
            $_SESSION['db_clave']      = $clave;
            $_SESSION['ultimo_acceso'] = time();
            unset($_SESSION['csrf']);

            redirigir('index.php');
        } catch (PDOException $e) {
            $mensaje = $e->getMessage();
            error_log('Login fallido para "' . $usuario . '": ' . $mensaje);

            // Identificar errores de autenticación sin distinguir
            // si el usuario o la contraseña son incorrectos.
            $esCredencial =
                str_contains($mensaje, 'authentication failed')
                || str_contains($mensaje, 'password authentication failed')
                || str_contains($mensaje, 'no existe el rol')
                || str_contains($mensaje, 'does not exist')
                || str_contains($mensaje, 'autenticación')
                || str_contains($mensaje, 'contraseña')
                || str_contains($mensaje, 'password')
                || str_contains($mensaje, 'pg_hba.conf')
                || str_contains($mensaje, 'permission denied for database')
                || str_contains($mensaje, 'not permitted to log in');

            $error = $esCredencial
                ? 'Usuario o contraseña incorrectos.'
                : 'No se pudo conectar con el servidor de base de datos.';

            // Mantener la pausa para limitar intentos de autenticación.
            usleep(500000);

            // Mostrar el error una sola vez después de redirigir.
            mensajeFlash('error', $error);
            redirigir('login.php');
        }
    }
    // Si no se inició sesión, limpiar el formulario.
    $usuario = '';
    $clave = '';
} else {
    $flash = obtenerFlash();
}

$csrf = tokenCsrf();

require __DIR__ . '/../vistas/login_vista.php';
