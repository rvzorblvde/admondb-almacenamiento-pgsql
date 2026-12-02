<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
requerirRol(ROL_GERENTE);

$flash = obtenerFlash();
$titulo = 'Reportes';

require __DIR__ . '/../vistas/reportes_inicio_vista.php';
