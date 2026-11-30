<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/Entrega.php';

// Detalle_Entrega no tiene PK propia: cada renglón se identifica por (id_entrega, id_producto).
// Un producto aparece una sola vez por entrega; para entregar más se modifica la cantidad.
// Los disparadores 1, 1.1 y 1.2 descuentan/devuelven el stock del producto en cada operación.
class DetalleEntrega {
    // estado_producto no tiene CHECK en la BD; se usan los mismos estados que Entrega.
    public const ESTADOS = ['Pendiente', 'Completado', 'Cancelado'];

    // Solo las entregas pendientes admiten cambios en sus productos (para no alterar el stock de entregas cerradas).
    public const ESTADO_ENTREGA_EDITABLE = 'Pendiente';

    // Entrega: "[IdEntrega - NombreCliente Domicilio (n/total)]"  ->  [8 - Jonathan Alexis Calle Sierra Leona 123 (1/2)]
    private const ENTREGA_DISPLAY = "'[' || e.id_entrega || ' - ' || dom.domicilio_display || ']'";

    // Producto: "NombreProducto [Dimensiones]"  ->  Brazo Robótico [100X200X50]
    private const PRODUCTO_DISPLAY = "p.nombre_producto || ' [' || p.dimensiones || ']'";

    // Entregas para el selector (y para buscar la seleccionada).
    private const ENTREGAS_SQL = "WITH dom AS (" . Entrega::DOMICILIOS_NUMERADOS . ")
                SELECT e.id_entrega, e.estado_entrega,
                " . self::ENTREGA_DISPLAY . " AS entrega_display
                FROM InfoLogistica.Entrega e
                INNER JOIN dom ON e.id_domicilio = dom.id_domicilio";

    public static function listarEntregas(): array {
        return conectar()->query(self::ENTREGAS_SQL . ' ORDER BY e.id_entrega DESC')->fetchAll();
    }

    public static function buscarEntrega(int $idEntrega): ?array {
        $stmt = conectar()->prepare(self::ENTREGAS_SQL . ' WHERE e.id_entrega = :id');
        $stmt->execute([':id' => $idEntrega]);

        return $stmt->fetch() ?: null;
    }

    // Productos registrados en una entrega.
    public static function listarPorEntrega(int $idEntrega): array {
        $stmt = conectar()->prepare(
            "SELECT d.id_entrega, d.id_producto, d.cantidad_entregada, d.estado_producto,
            " . self::PRODUCTO_DISPLAY . " AS producto_display
            FROM InfoLogistica.Detalle_Entrega d
            INNER JOIN InfoInventario.Producto p ON d.id_producto = p.id_producto
            WHERE d.id_entrega = :id
            ORDER BY p.nombre_producto"
        );
        $stmt->execute([':id' => $idEntrega]);

        return $stmt->fetchAll();
    }

    // Productos para el selector (el stock se usa para validar y como ayuda en el formulario).
    public static function listarProductos(): array {
        $sql = "SELECT p.id_producto, p.stock, " . self::PRODUCTO_DISPLAY . " AS producto_display
                FROM InfoInventario.Producto p
                ORDER BY p.nombre_producto";

        return conectar()->query($sql)->fetchAll();
    }

    public static function buscarProducto(int $idProducto): ?array {
        $stmt = conectar()->prepare('SELECT id_producto, stock FROM InfoInventario.Producto WHERE id_producto = :id');
        $stmt->execute([':id' => $idProducto]);

        return $stmt->fetch() ?: null;
    }

    public static function buscarDetalle(int $idEntrega, int $idProducto): ?array {
        $stmt = conectar()->prepare(
            'SELECT id_entrega, id_producto, cantidad_entregada, estado_producto
            FROM InfoLogistica.Detalle_Entrega
            WHERE id_entrega = :entrega AND id_producto = :producto'
        );
        $stmt->execute([':entrega' => $idEntrega, ':producto' => $idProducto]);

        return $stmt->fetch() ?: null;
    }

    // Registrar un producto en la entrega. El disparador trg_descontar_stock descuenta el stock.
    public static function insertar(int $idEntrega, int $idProducto, int $cantidad): void {
        $stmt = conectar()->prepare(
            "INSERT INTO InfoLogistica.Detalle_Entrega
            (id_entrega, id_producto, cantidad_entregada, estado_producto)
            VALUES (:entrega, :producto, :cantidad, 'Pendiente')"
        );
        $stmt->execute([':entrega' => $idEntrega, ':producto' => $idProducto, ':cantidad' => $cantidad]);
    }

    // Modificar un renglón (puede cambiar de producto). El disparador trg_modificar_stock_detalle
    // devuelve la cantidad anterior al producto anterior y descuenta la nueva del producto nuevo.
    public static function actualizar(
        int $idEntrega,
        int $idProductoOriginal,
        int $idProducto,
        int $cantidad,
        string $estado
    ): int {
        $stmt = conectar()->prepare(
            'UPDATE InfoLogistica.Detalle_Entrega SET
            id_producto = :producto,
            cantidad_entregada = :cantidad,
            estado_producto = :estado
            WHERE id_entrega = :entrega AND id_producto = :original'
        );
        $stmt->execute([
            ':producto' => $idProducto,
            ':cantidad' => $cantidad,
            ':estado' => $estado,
            ':entrega' => $idEntrega,
            ':original' => $idProductoOriginal
        ]);

        return $stmt->rowCount();
    }

    // Quitar un producto de la entrega. El disparador trg_eliminar_stock_detalle devuelve el stock.
    public static function eliminar(int $idEntrega, int $idProducto): int {
        $stmt = conectar()->prepare(
            'DELETE FROM InfoLogistica.Detalle_Entrega
            WHERE id_entrega = :entrega AND id_producto = :producto'
        );
        $stmt->execute([':entrega' => $idEntrega, ':producto' => $idProducto]);

        return $stmt->rowCount();
    }
}
