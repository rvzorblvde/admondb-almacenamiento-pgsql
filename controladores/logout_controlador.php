<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/helpers.php';

iniciarSesion();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrfValido((string) ($_POST['csrf'] ?? ''))) {
    redirigir('index.php');
}

cerrarSesionUsuario();

mensajeFlash('exito', 'Sesión cerrada correctamente.');
redirigir('login.php');
