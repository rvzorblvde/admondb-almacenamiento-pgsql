<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../modelos/DetalleEntrega.php';

iniciarSesion();

function idDetalleValido(mixed $valor): ?int {
    $id = filter_var($valor ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $id === false ? null : $id;
}

// Obtener los datos enviados por el formulario.
function obtenerDatosDetalle(): array {
    return [
        'id_producto_original' => trim((string) ($_POST['id_producto_original'] ?? '')),
        'id_producto' => trim((string) ($_POST['id_producto'] ?? '')),
        'cantidad_entregada' => trim((string) ($_POST['cantidad_entregada'] ?? '')),
        'estado_producto' => trim((string) ($_POST['estado_producto'] ?? 'Pendiente'))
    ];
}

// Validar los datos del formulario contra el producto y el stock disponible.
function validarDetalle(int $idEntrega, array $datos, ?array $detalleActual): array {
    $idProducto = idDetalleValido($datos['id_producto']);

    if ($idProducto === null)
        return ['id_producto' => 'Seleccione un producto.'];

    if (!ctype_digit($datos['cantidad_entregada']) || (int) $datos['cantidad_entregada'] <= 0)
        return ['cantidad_entregada' => 'Ingrese una cantidad mayor a 0.'];

    if ($detalleActual !== null && !in_array($datos['estado_producto'], DetalleEntrega::ESTADOS, true))
        return ['estado_producto' => 'Seleccione un estado válido.'];

    $producto = DetalleEntrega::buscarProducto($idProducto);

    if ($producto === null)
        return ['id_producto' => 'El producto seleccionado no existe.'];

    // Un producto solo puede aparecer una vez por entrega.
    $mismoProducto = $detalleActual !== null && (int) $detalleActual['id_producto'] === $idProducto;

    if (!$mismoProducto && DetalleEntrega::buscarDetalle($idEntrega, $idProducto) !== null)
        return ['general' => 'Ese producto ya está en la entrega. Selecciónelo en la tabla para modificar su cantidad.'];

    // Si se conserva el producto, la cantidad anterior vuelve al stock antes de descontar la nueva.
    $disponible = (int) $producto['stock'] + ($mismoProducto ? (int) $detalleActual['cantidad_entregada'] : 0);

    if ((int) $datos['cantidad_entregada'] > $disponible)
        return ['cantidad_entregada' => "Stock insuficiente: solo hay $disponible pieza(s) disponibles."];

    return [];
}

// Registrar o modificar un producto de la entrega.
function guardarDetalle(int $idEntrega, array $datos): array {
    $detalleActual = null;

    if ($datos['id_producto_original'] !== '') {
        $idOriginal = idDetalleValido($datos['id_producto_original']);

        if ($idOriginal === null)
            return ['general' => 'El producto que intenta modificar no es válido.'];

        $detalleActual = DetalleEntrega::buscarDetalle($idEntrega, $idOriginal);

        if ($detalleActual === null)
            return ['general' => 'El producto que intenta modificar ya no está en la entrega.'];
    }

    try {
        $errores = validarDetalle($idEntrega, $datos, $detalleActual);

        if ($errores)
            return $errores;

        if ($detalleActual !== null) {
            $filas = DetalleEntrega::actualizar(
                $idEntrega,
                (int) $detalleActual['id_producto'],
                (int) $datos['id_producto'],
                (int) $datos['cantidad_entregada'],
                $datos['estado_producto']
            );

            if ($filas === 0)
                return ['general' => 'No se encontró el producto para actualizar.'];

            mensajeFlash('exito', 'Producto de la entrega actualizado correctamente.');
        } else {
            DetalleEntrega::insertar($idEntrega, (int) $datos['id_producto'], (int) $datos['cantidad_entregada']);
            mensajeFlash('exito', 'Producto agregado a la entrega correctamente.');
        }

    } catch (PDOException $e) {
        error_log('Error al guardar detalle de entrega: ' . $e->getMessage());

        // 23514 = chk_producto_stock (el disparador dejaría el stock en negativo)
        if ($e->getCode() === '23514')
            return ['cantidad_entregada' => 'Stock insuficiente para la cantidad solicitada.'];

        // 23505 = llave primaria (id_entrega, id_producto) duplicada
        if ($e->getCode() === '23505')
            return ['general' => 'Ese producto ya está en la entrega.'];

        // 23503 = la entrega o el producto ya no existen
        if ($e->getCode() === '23503')
            return ['general' => 'La entrega o el producto ya no existen.'];

        return ['general' => 'No se pudo guardar el producto. Revise los datos e inténtelo nuevamente.'];
    }

    redirigir('detalle_entrega.php?id_entrega=' . $idEntrega);
}

// Quitar un producto de la entrega.
function eliminarDetalle(int $idEntrega, ?int $idProducto): never {
    if ($idProducto === null) {
        mensajeFlash('error', 'Seleccione un producto válido para eliminar.');
    } else {
        try {
            if (DetalleEntrega::eliminar($idEntrega, $idProducto) === 0)
                mensajeFlash('error', 'El producto no está en la entrega o ya fue eliminado.');
            else
                mensajeFlash('exito', 'Producto eliminado de la entrega correctamente.');
        } catch (PDOException $e) {
            error_log('Error al eliminar detalle de entrega: ' . $e->getMessage());
            mensajeFlash('error', 'No se pudo eliminar el producto de la entrega.');
        }
    }

    redirigir('detalle_entrega.php?id_entrega=' . $idEntrega);
}


/* ===== Entrega seleccionada: llega por GET (ver) o por POST (guardar/eliminar) ===== */
$esPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$valorId = $esPost ? ($_POST['id_entrega'] ?? null) : ($_GET['id_entrega'] ?? null);
$idEntrega = idDetalleValido($valorId);
$entrega = $idEntrega === null ? null : DetalleEntrega::buscarEntrega($idEntrega);

// Se mandó una entrega pero no existe (o al guardar no se eligió ninguna).
if ($entrega === null && ($esPost || ($valorId !== null && $valorId !== ''))) {
    mensajeFlash('error', 'Seleccione una entrega válida.');
    redirigir('detalle_entrega.php');
}

$editable = $entrega !== null && $entrega['estado_entrega'] === DetalleEntrega::ESTADO_ENTREGA_EDITABLE;
$errores = [];
$datos = ['id_producto_original' => '', 'id_producto' => '', 'cantidad_entregada' => '1', 'estado_producto' => 'Pendiente'];
$flash = null;

if ($esPost) {
    if (!csrfValido((string) ($_POST['csrf'] ?? ''))) {
        mensajeFlash('error', 'La sesión expiró. Vuelva a intentarlo.');
        redirigir('detalle_entrega.php?id_entrega=' . $idEntrega);
    }

    if (!$editable) {
        mensajeFlash('error', 'La entrega tiene estado ' . $entrega['estado_entrega'] . '; sus productos ya no se pueden modificar.');
        redirigir('detalle_entrega.php?id_entrega=' . $idEntrega);
    }

    $accion = (string) ($_POST['accion'] ?? '');
    $datos = obtenerDatosDetalle();

    if ($accion === 'eliminar')
        eliminarDetalle($idEntrega, idDetalleValido($datos['id_producto_original']));

    if ($accion === 'guardar')
        $errores = guardarDetalle($idEntrega, $datos);
    else
        redirigir('detalle_entrega.php?id_entrega=' . $idEntrega);
} else {
    $flash = obtenerFlash();
}

// Consultar los datos necesarios para la vista.
$esEdicion = $datos['id_producto_original'] !== '';
$csrf = tokenCsrf();
$estados = DetalleEntrega::ESTADOS;
$entregas = DetalleEntrega::listarEntregas();
$productos = $entrega === null ? [] : DetalleEntrega::listarProductos();
$detalles = $entrega === null ? [] : DetalleEntrega::listarPorEntrega($idEntrega);
$titulo = 'Detalle de entrega';

require __DIR__ . '/../vistas/detalle_entrega_vista.php';
