<?php
require_once __DIR__ . '/env.php';
require_once __DIR__ . '/helpers.php';
cargarEnv(__DIR__ . '/../.env');

/** Abre una conexión nueva con las credenciales indicadas. Lanza PDOException si falla. */
function crearConexion(string $usuario, string $clave): PDO {
    $dsn = sprintf(
        "pgsql:host=%s;port=%s;dbname=%s",
        $_ENV['DB_HOST'], $_ENV['DB_PORT'], $_ENV['DB_NAME']
    );

    $pdo = new PDO($dsn, $usuario, $clave);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    return $pdo;
}

/** Conexión del usuario que inició sesión (se reutiliza durante toda la petición). */
function conectar(): PDO {
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    iniciarSesion();

    if (empty($_SESSION['db_usuario'])) {
        redirigir('login.php');
    }

    try {
        $pdo = crearConexion($_SESSION['db_usuario'], $_SESSION['db_clave']);

        return $pdo;
    } catch (PDOException $e) {
        // La contraseña cambió, el usuario se eliminó o el servidor no responde.
        error_log('Error de conexión: ' . $e->getMessage());
        cerrarSesionUsuario();
        mensajeFlash('error', 'No se pudo conectar con la base de datos. Inicie sesión nuevamente.');
        redirigir('login.php');
    }
}
