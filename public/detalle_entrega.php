<?php

declare(strict_types=1);

// Punto de entrada: exige sesión y permisos antes de cargar el módulo.
require_once __DIR__ . '/../config/auth.php';
requerirPagina('detalle_entrega');

require __DIR__ . '/../controladores/detalle_entrega_controlador.php';
