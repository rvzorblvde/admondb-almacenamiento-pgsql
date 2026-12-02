<?php

declare(strict_types=1);

// Punto de entrada: exige sesión y permisos antes de cargar el módulo.
require_once __DIR__ . '/../config/auth.php';
requerirPagina('cliente');

require __DIR__ . '/../controladores/cliente_controlador.php';
