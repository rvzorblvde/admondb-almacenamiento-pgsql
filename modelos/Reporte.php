<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/conexion.php';

/**
 * Consultas de solo lectura del módulo Reportes.
 *
 * Los filtros opcionales se agregan al WHERE solo cuando el usuario los elige.
 * Es equivalente al patrón "(:param IS NULL OR columna = :param)", pero evita dos
 * problemas de PDO + PostgreSQL con ese patrón:
 *   1) "could not determine data type of parameter $1" (un NULL sin tipo).
 *   2) No se puede repetir el mismo :param dos veces con prepares nativos.
 */
class Reporte
{
    /**
     * Estados de Entrega que ya NO cuentan como pendientes
     * (ver Entrega::ESTADOS = Pendiente, Completado, Cancelado).
     * Son constantes del código, no entrada del usuario, por eso van literales.
     */
    private const SQL_ESTADOS_ENTREGA_CERRADA = "'Completado', 'Cancelado'";

    // -----------------------------------------------------------------
    // Reporte 1: Inventario por proveedor (INNER JOIN + GROUP BY + COUNT)
    // -----------------------------------------------------------------
    public static function inventarioPorProveedor(?int $idProveedor, ?int $zona): array
    {
        $filtros = [];
        $params  = [];

        if ($idProveedor !== null) {
            $filtros[] = 'pr.id_proveedor = :id_proveedor';
            $params[':id_proveedor'] = $idProveedor;
        }
        if ($zona !== null) {
            $filtros[] = 'a.zona = :zona';
            $params[':zona'] = $zona;
        }
        $where = $filtros ? 'WHERE ' . implode(' AND ', $filtros) : '';

        $sql = "
            SELECT
                pr.id_proveedor,
                pr.nombre_proveedor,
                pr.nombre_empresa,
                COUNT(p.id_producto)                          AS total_productos,
                COALESCE(SUM(p.stock), 0)                     AS unidades_totales,
                COALESCE(SUM(p.precio::numeric * p.stock), 0) AS valor_inventario
            FROM InfoPersona.Proveedor pr
            INNER JOIN InfoInventario.Producto p
                ON pr.id_proveedor = p.id_proveedor
            INNER JOIN InfoInventario.Anaquel a
                ON p.id_ubicacion = a.id_ubicacion
            $where
            GROUP BY
                pr.id_proveedor,
                pr.nombre_proveedor,
                pr.nombre_empresa
            ORDER BY
                total_productos DESC,
                pr.nombre_proveedor
        ";

        $stmt = conectar()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // -----------------------------------------------------------------
    // Reporte 2: Rutas con entregas pendientes (subconsulta EXISTS)
    // -----------------------------------------------------------------
    public static function rutasConEntregasPendientes(?string $fecha, ?int $idTransportista): array
    {
        $filtros = [];
        $params  = [];

        if ($fecha !== null) {
            $filtros[] = 'r.fecha_ruta = CAST(:fecha AS DATE)';
            $params[':fecha'] = $fecha;
        }
        if ($idTransportista !== null) {
            $filtros[] = 'r.id_transportista = :id_transportista';
            $params[':id_transportista'] = $idTransportista;
        }

        // Subconsulta: la ruta debe tener al menos una entrega sin cerrar
        $filtros[] = '
            EXISTS (
                SELECT 1
                FROM InfoLogistica.Entrega e
                WHERE e.id_ruta = r.id_ruta
                  AND e.estado_entrega NOT IN (' . self::SQL_ESTADOS_ENTREGA_CERRADA . ')
            )';

        $where = 'WHERE ' . implode(' AND ', $filtros);

        $sql = "
            SELECT
                r.id_ruta,
                r.nombre_ruta,
                r.fecha_ruta,
                r.estado_ruta,
                t.nombre_transportista,
                (
                    SELECT COUNT(*)
                    FROM InfoLogistica.Entrega e2
                    WHERE e2.id_ruta = r.id_ruta
                      AND e2.estado_entrega NOT IN (" . self::SQL_ESTADOS_ENTREGA_CERRADA . ")
                ) AS entregas_pendientes
            FROM InfoLogistica.Ruta r
            INNER JOIN InfoPersona.Transportista t
                ON r.id_transportista = t.id_transportista
            $where
            ORDER BY
                r.fecha_ruta DESC,
                r.nombre_ruta
        ";

        $stmt = conectar()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // -----------------------------------------------------------------
    // Catálogos para llenar los <select> de filtros
    // -----------------------------------------------------------------
    public static function listaProveedores(): array
    {
        return conectar()->query(
            'SELECT id_proveedor, nombre_proveedor, nombre_empresa
             FROM InfoPersona.Proveedor
             ORDER BY nombre_proveedor'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return int[] */
    public static function listaZonas(): array
    {
        $zonas = conectar()->query(
            'SELECT DISTINCT zona FROM InfoInventario.Anaquel ORDER BY zona'
        )->fetchAll(PDO::FETCH_COLUMN);

        return array_map('intval', $zonas);
    }

    public static function listaTransportistas(): array
    {
        return conectar()->query(
            'SELECT id_transportista, nombre_transportista
             FROM InfoPersona.Transportista
             ORDER BY nombre_transportista'
        )->fetchAll(PDO::FETCH_ASSOC);
    }
}
