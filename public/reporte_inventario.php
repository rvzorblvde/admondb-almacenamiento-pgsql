<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
requerirRol(ROL_GERENTE);

$tipoReporte = 'inventario';

require __DIR__ . '/../controladores/reporte_controlador.php';
