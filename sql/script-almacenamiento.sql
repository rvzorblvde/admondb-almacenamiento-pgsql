-- Creación de la Base de Datos
CREATE DATABASE "DB_Almacen"
    WITH
    OWNER = postgres
    ENCODING = 'UTF8'
    LOCALE_PROVIDER = 'libc'
    CONNECTION LIMIT = -1
    IS_TEMPLATE = False;

-- ESQUEMAS
CREATE SCHEMA InfoPersona;
CREATE SCHEMA InfoLogistica;
CREATE SCHEMA InfoInventario;


-- ESQUEMA: InfoPersona

-- ====== TABLA: Cliente =====
CREATE TABLE InfoPersona.Cliente (
	id_cliente BIGSERIAL NOT NULL,
	nombre_cliente VARCHAR(255) NOT NULL,
	telefono_cliente VARCHAR(10) NOT NULL,
	correo_electronico VARCHAR(255) NOT NULL,
	fecha_registro DATE DEFAULT CURRENT_DATE NOT NULL,
	estado VARCHAR(15) DEFAULT 'Activo' NOT NULL,

	CONSTRAINT pk_cliente PRIMARY KEY (id_cliente)
);

-- Correo electrónico y número único
ALTER TABLE InfoPersona.Cliente
	ADD CONSTRAINT uq_cliente_correo UNIQUE (correo_electronico),
	ADD CONSTRAINT uq_cliente_telefono UNIQUE (telefono_cliente);

-- Validaciones de datos
ALTER TABLE InfoPersona.Cliente
	ADD CONSTRAINT chk_cliente_estado CHECK (estado IN ('Activo', 'Inactivo')),
	ADD CONSTRAINT chk_cliente_telefono CHECK (telefono_cliente ~ '^[0-9]{10}$');


-- ====== TABLA: Domicilio Cliente =====
CREATE TABLE InfoPersona.Domicilio_Cliente (
	id_domicilio BIGSERIAL NOT NULL,
	id_cliente BIGINT NOT NULL,
	domicilio VARCHAR(200) NOT NULL,

	CONSTRAINT pk_domicilio PRIMARY KEY (id_domicilio),
	CONSTRAINT fk_domicilio_cliente FOREIGN KEY (id_cliente)
		REFERENCES InfoPersona.Cliente(id_cliente)
);


-- ===== TABLA: Proveedor =====
CREATE TABLE InfoPersona.Proveedor (
	id_proveedor BIGSERIAL NOT NULL,
	nombre_proveedor VARCHAR(200) NOT NULL,
	nombre_empresa VARCHAR(200) NOT NULL,
	telefono_proveedor VARCHAR(10) NOT NULL,
	correo_empresa VARCHAR(255) NOT NULL,

	CONSTRAINT pk_proveedor PRIMARY KEY (id_proveedor)
);

-- Correo electrónico y número único
ALTER TABLE InfoPersona.Proveedor
	ADD CONSTRAINT uq_proveedor_correo UNIQUE (correo_empresa),
	ADD CONSTRAINT uq_proveedor_telefono UNIQUE (telefono_proveedor);

-- Validaciones de datos
ALTER TABLE InfoPersona.Proveedor
	ADD CONSTRAINT chk_proveedor_telefono CHECK (telefono_proveedor ~ '^[0-9]{10}$');


-- ===== TABLA: Transportista =====
CREATE TABLE InfoPersona.Transportista (
	id_transportista BIGSERIAL NOT NULL,
	nombre_transportista VARCHAR(200) NOT NULL,
	telefono_transportista VARCHAR(10) NOT NULL,
	correo_transportista VARCHAR(255) NOT NULL,
	estado VARCHAR(15) DEFAULT 'Disponible' NOT NULL,
	fecha_contratacion DATE NOT NULL,

	CONSTRAINT pk_transportista PRIMARY KEY (id_transportista)
);

-- Correo electrónico y número único
ALTER TABLE InfoPersona.Transportista
	ADD CONSTRAINT uq_transportista_correo UNIQUE (correo_transportista),
	ADD CONSTRAINT uq_transportista_telefono UNIQUE (telefono_transportista);

-- Validaciones de datos
ALTER TABLE InfoPersona.Transportista
	ADD CONSTRAINT chk_transportista_estado CHECK (estado IN ('Disponible', 'En servicio')),
	ADD CONSTRAINT chk_transportista_telefono CHECK (telefono_transportista ~ '^[0-9]{10}$');


-- ESQUEMA: InfoLogistica

-- ===== TABLA: Transporte =====
CREATE TABLE InfoLogistica.Transporte (
	id_transporte BIGSERIAL NOT NULL,
	placa VARCHAR(10) NOT NULL,
	tipo_unidad VARCHAR(200) NOT NULL,
	marca VARCHAR(100) NOT NULL,
	modelo VARCHAR(100) NOT NULL,
	estado VARCHAR(20) DEFAULT 'Disponible' NOT NULL,

	CONSTRAINT pk_transporte PRIMARY KEY (id_transporte)
);

-- Placa única
ALTER TABLE InfoLogistica.Transporte
	ADD CONSTRAINT uq_transporte_placa UNIQUE (placa);

-- Validaciones de datos (sustituyen a las reglas de SQL Server)
ALTER TABLE InfoLogistica.Transporte
	ADD CONSTRAINT chk_transporte_tipo_unidad CHECK (tipo_unidad IN
		('Tractocamión', 'Camión de Caja Cerrada', 'Van de Carga', 'Furgoneta Compacta', 'Camioneta Pick-Up')),
	ADD CONSTRAINT chk_transporte_marca CHECK (marca IN
		('Freightliner', 'Isuzu', 'Ford', 'Peugeot', 'Toyota')),
	ADD CONSTRAINT chk_transporte_modelo CHECK (modelo IN
		('Cascadia', 'ELF 600', 'Transit', 'Partner', 'Hilux')),
	ADD CONSTRAINT chk_transporte_estado CHECK (estado IN
		('Disponible', 'En tránsito', 'Mantenimiento'));


-- ===== TABLA: Ruta =====
CREATE TABLE InfoLogistica.Ruta (
	id_ruta BIGSERIAL NOT NULL,
	id_transporte BIGINT NOT NULL,
	id_transportista BIGINT NOT NULL,
	hora_salida TIME NOT NULL,
	hora_estimada_llegada TIME NOT NULL,
	zona_ruta VARCHAR(200) NOT NULL,
	distancia_estimada DECIMAL(10, 2) NOT NULL,
	estado_ruta VARCHAR(200) NOT NULL,
	nombre_ruta VARCHAR(200) NOT NULL,
	fecha_ruta DATE NOT NULL,

	CONSTRAINT pk_ruta PRIMARY KEY (id_ruta),
	CONSTRAINT fk_ruta_transporte FOREIGN KEY (id_transporte)
		REFERENCES InfoLogistica.Transporte(id_transporte),
	CONSTRAINT fk_ruta_transportista FOREIGN KEY (id_transportista)
		REFERENCES InfoPersona.Transportista(id_transportista)
);

-- Validaciones de datos
ALTER TABLE InfoLogistica.Ruta
	ADD CONSTRAINT chk_ruta_estado CHECK (estado_ruta IN
		('Programada', 'En curso', 'Completada', 'Cancelada'));


-- ===== TABLA: Entrega =====
CREATE TABLE InfoLogistica.Entrega (
	id_entrega BIGSERIAL NOT NULL,
	id_ruta BIGINT NOT NULL,
	id_domicilio BIGINT NOT NULL,
	fecha_programada DATE NOT NULL,
	hora_programada TIME NOT NULL,
	fecha_entrega_real DATE NULL,
	hora_entrega_real TIME NULL,
	estado_entrega VARCHAR(200) NOT NULL,

	CONSTRAINT pk_entrega PRIMARY KEY (id_entrega),
	CONSTRAINT fk_entrega_ruta FOREIGN KEY (id_ruta)
		REFERENCES InfoLogistica.Ruta(id_ruta),
	CONSTRAINT fk_entrega_domicilio FOREIGN KEY (id_domicilio)
		REFERENCES InfoPersona.Domicilio_Cliente(id_domicilio)
);


-- ESQUEMA: InfoInventario

-- ===== TABLA: Anaquel =====
CREATE TABLE InfoInventario.Anaquel (
	id_ubicacion BIGSERIAL NOT NULL,
	zona INT NOT NULL,
	pasillo INT NOT NULL,
	rack INT NOT NULL,
	nivel INT NOT NULL,
	estado VARCHAR(200) NOT NULL,

	CONSTRAINT pk_ubicacion PRIMARY KEY (id_ubicacion)
);


-- ===== TABLA: Producto =====
CREATE TABLE InfoInventario.Producto (
	id_producto BIGSERIAL NOT NULL,
	id_proveedor BIGINT NOT NULL,
	id_ubicacion BIGINT NOT NULL,
	nombre_producto VARCHAR(200) NOT NULL,
	precio DECIMAL(10, 2) NOT NULL,
	peso DECIMAL(10, 2) NOT NULL,
	dimensiones VARCHAR(200) NOT NULL, -- anchoXaltoXlargo
	stock INT NOT NULL,

	CONSTRAINT pk_producto PRIMARY KEY (id_producto),
	CONSTRAINT fk_producto_proveedor FOREIGN KEY (id_proveedor)
		REFERENCES InfoPersona.Proveedor(id_proveedor),
	CONSTRAINT fk_producto_ubicacion FOREIGN KEY (id_ubicacion)
		REFERENCES InfoInventario.Anaquel(id_ubicacion)
);

ALTER TABLE InfoInventario.Anaquel
ADD CONSTRAINT uq_anaquel_zona
UNIQUE (zona);

ALTER TABLE InfoInventario.Producto
ADD CONSTRAINT uq_producto_ubicacion
UNIQUE (id_ubicacion);

-- Validaciones de datos
ALTER TABLE InfoInventario.Producto
	ADD CONSTRAINT chk_producto_stock CHECK (stock >= 0);


-- ESQUEMA: InfoLogistica

-- ===== TABLA: Detalle Entrega =====
CREATE TABLE InfoLogistica.Detalle_Entrega (
	id_entrega BIGINT NOT NULL,
	id_producto BIGINT NOT NULL,
	cantidad_entregada INT NOT NULL,
	estado_producto VARCHAR(200) NOT NULL,

	CONSTRAINT fk_detalle_entrega FOREIGN KEY (id_entrega)
		REFERENCES InfoLogistica.Entrega(id_entrega),
	CONSTRAINT fk_detalle_producto FOREIGN KEY (id_producto)
		REFERENCES InfoInventario.Producto(id_producto)
);

-- Llave primaria compuesta: un producto aparece una sola vez por entrega
-- (para entregar más piezas se modifica cantidad_entregada).
ALTER TABLE InfoLogistica.Detalle_Entrega
	ADD CONSTRAINT pk_detalle_entrega PRIMARY KEY (id_entrega, id_producto);

-- Validaciones de datos
ALTER TABLE InfoLogistica.Detalle_Entrega
	ADD CONSTRAINT chk_detalle_cantidad CHECK (cantidad_entregada > 0);


-- Disparadores

-- ============================================== --
--         DISPARADOR 1: Descontar Stock          --
-- Descripción: Al insertar un DETALLE ENTREGA, se descontará
-- la cantidad entregada del stock correspondiente en
-- la tabla PRODUCTO
-- ============================================== --

-- Disparador 1: Descontar Stock

CREATE OR REPLACE FUNCTION InfoLogistica.fn_descontar_stock()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
	UPDATE InfoInventario.Producto
	SET stock = stock - NEW.cantidad_entregada
	WHERE id_producto = NEW.id_producto;

	RETURN NEW;
END;
$$;

CREATE TRIGGER trg_descontar_stock
AFTER INSERT
ON InfoLogistica.Detalle_Entrega
FOR EACH ROW
EXECUTE FUNCTION InfoLogistica.fn_descontar_stock();


-- DISPARADOR 1.1: Manejar las Modificaciones
-- Descripción: Al modificar un DETALLE ENTREGA, se
-- devolverá la cantidad anterior al stock y se
-- descontará la nueva cantidad entregada.

CREATE OR REPLACE FUNCTION InfoLogistica.fn_modificar_stock_detalle()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
	UPDATE InfoInventario.Producto
	SET stock = stock + OLD.cantidad_entregada
	WHERE id_producto = OLD.id_producto;

	UPDATE InfoInventario.Producto
	SET stock = stock - NEW.cantidad_entregada
	WHERE id_producto = NEW.id_producto;

	RETURN NEW;
END;
$$;

CREATE TRIGGER trg_modificar_stock_detalle
AFTER UPDATE
ON InfoLogistica.Detalle_Entrega
FOR EACH ROW
EXECUTE FUNCTION InfoLogistica.fn_modificar_stock_detalle();


-- DISPARADOR 1.2: Manejar las Eliminaciones
-- Descripción: Al eliminar un DETALLE ENTREGA, se
-- devolverá la cantidad entregada al stock del
-- producto correspondiente.

CREATE OR REPLACE FUNCTION InfoLogistica.fn_eliminar_stock_detalle()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
	UPDATE InfoInventario.Producto
	SET stock = stock + OLD.cantidad_entregada
	WHERE id_producto = OLD.id_producto;

	RETURN OLD;
END;
$$;

CREATE TRIGGER trg_eliminar_stock_detalle
AFTER DELETE
ON InfoLogistica.Detalle_Entrega
FOR EACH ROW
EXECUTE FUNCTION InfoLogistica.fn_eliminar_stock_detalle();


-- ============================================== --
--         DISPARADOR 2: Completar Entrega        --
-- Descripción: Se actualizará el estado entrega de
-- la tabla ENTREGA a completado se actualizará fecha
-- entrega real y hora entrega real con la información
-- del sistema
-- ============================================== --

-- Disparador 2: Completar Entrega

CREATE OR REPLACE FUNCTION InfoLogistica.fn_completar_entrega()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
	IF NEW.estado_entrega = 'Completado'
		AND OLD.estado_entrega IS DISTINCT FROM NEW.estado_entrega
	THEN
		NEW.fecha_entrega_real := CURRENT_DATE;
		NEW.hora_entrega_real := LOCALTIME;
	END IF;

	RETURN NEW;
END;
$$;

CREATE TRIGGER trg_completar_entrega
BEFORE UPDATE OF estado_entrega
ON InfoLogistica.Entrega
FOR EACH ROW
EXECUTE FUNCTION InfoLogistica.fn_completar_entrega();


-- ============================================== --
--         DISPARADOR 3: Estado de Transporte     --
--
-- Descripción: Se vinculará un id transporte a un
-- nuevo registro dentro de la tabla RUTA un evento
-- modificará el estado en la tabla TRANSPORTE para
-- reflejar que la unidad se encuentra en tránsito
-- ============================================== --

-- Disparador 3: Estado de Transporte

CREATE OR REPLACE FUNCTION InfoLogistica.fn_estado_transporte()
RETURNS TRIGGER AS $$
BEGIN
    -- Al eliminar una ruta, recalcular el transporte anterior.
    IF TG_OP = 'DELETE' THEN
        UPDATE InfoLogistica.Transporte t
        SET estado = CASE
            WHEN t.estado = 'Mantenimiento' THEN 'Mantenimiento'
            WHEN EXISTS (
                SELECT 1
                FROM InfoLogistica.Ruta r
                WHERE r.id_transporte = OLD.id_transporte
                  AND r.estado_ruta IN ('Programada', 'En curso')
            ) THEN 'En tránsito'
            ELSE 'Disponible'
        END
        WHERE t.id_transporte = OLD.id_transporte;

        RETURN OLD;
    END IF;

    -- Al reasignar una ruta, liberar el transporte anterior
    -- únicamente si ya no tiene otras rutas activas.
    IF TG_OP = 'UPDATE' THEN
        IF OLD.id_transporte IS DISTINCT FROM NEW.id_transporte THEN
            UPDATE InfoLogistica.Transporte t
            SET estado = CASE
                WHEN t.estado = 'Mantenimiento' THEN 'Mantenimiento'
                WHEN EXISTS (
                    SELECT 1
                    FROM InfoLogistica.Ruta r
                    WHERE r.id_transporte = OLD.id_transporte
                      AND r.estado_ruta IN ('Programada', 'En curso')
                ) THEN 'En tránsito'
                ELSE 'Disponible'
            END
            WHERE t.id_transporte = OLD.id_transporte;
        END IF;
    END IF;

    -- Al insertar o actualizar, recalcular el transporte nuevo.
    UPDATE InfoLogistica.Transporte t
    SET estado = CASE
        WHEN t.estado = 'Mantenimiento' THEN 'Mantenimiento'
        WHEN EXISTS (
            SELECT 1
            FROM InfoLogistica.Ruta r
            WHERE r.id_transporte = NEW.id_transporte
              AND r.estado_ruta IN ('Programada', 'En curso')
        ) THEN 'En tránsito'
        ELSE 'Disponible'
    END
    WHERE t.id_transporte = NEW.id_transporte;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;


CREATE TRIGGER trg_estado_transporte
AFTER INSERT OR UPDATE OR DELETE
ON InfoLogistica.Ruta
FOR EACH ROW
EXECUTE FUNCTION InfoLogistica.fn_estado_transporte();


-- ============================================== --
--         DISPARADOR 4: Estado de Transportista  --
--
-- Descripción: Se asignará id transportista a una
-- RUTA, la base de datos cambiará el valor del campo
-- estado en la tabla TRANSPORTISTA que indicará que
-- el conductor está en servicio y no disponible
-- para otras rutas
-- ============================================== --

-- Disparador 4: Estado de Transportista

CREATE OR REPLACE FUNCTION InfoLogistica.fn_estado_transportista()
RETURNS TRIGGER AS $$
BEGIN
    -- Al eliminar una ruta, recalcular el transportista anterior.
    IF TG_OP = 'DELETE' THEN
        UPDATE InfoPersona.Transportista tr
        SET estado = CASE
            WHEN EXISTS (
                SELECT 1
                FROM InfoLogistica.Ruta r
                WHERE r.id_transportista = OLD.id_transportista
                  AND r.estado_ruta IN ('Programada', 'En curso')
            ) THEN 'En servicio'
            ELSE 'Disponible'
        END
        WHERE tr.id_transportista = OLD.id_transportista;

        RETURN OLD;
    END IF;

    -- Al reasignar una ruta, recalcular el transportista anterior.
    IF TG_OP = 'UPDATE' THEN
        IF OLD.id_transportista IS DISTINCT FROM NEW.id_transportista THEN
            UPDATE InfoPersona.Transportista tr
            SET estado = CASE
                WHEN EXISTS (
                    SELECT 1
                    FROM InfoLogistica.Ruta r
                    WHERE r.id_transportista = OLD.id_transportista
                      AND r.estado_ruta IN ('Programada', 'En curso')
                ) THEN 'En servicio'
                ELSE 'Disponible'
            END
            WHERE tr.id_transportista = OLD.id_transportista;
        END IF;
    END IF;

    -- Al insertar o actualizar, recalcular el transportista nuevo.
    UPDATE InfoPersona.Transportista tr
    SET estado = CASE
        WHEN EXISTS (
            SELECT 1
            FROM InfoLogistica.Ruta r
            WHERE r.id_transportista = NEW.id_transportista
              AND r.estado_ruta IN ('Programada', 'En curso')
        ) THEN 'En servicio'
        ELSE 'Disponible'
    END
    WHERE tr.id_transportista = NEW.id_transportista;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;


CREATE TRIGGER trg_estado_transportista
AFTER INSERT OR UPDATE OR DELETE
ON InfoLogistica.Ruta
FOR EACH ROW
EXECUTE FUNCTION InfoLogistica.fn_estado_transportista();


-- ============================================== --
--         DISPARADOR 5: Ocupar Anaquel           --
--
-- Descripción: Al asignar un id ubicacion de un
-- registro de la tabla PRODUCTO actualizará la tabla
-- ANAQUEL que indicará que el atributo estado pasará
-- a estar ocupado
-- ============================================== --

-- Disparador 5: Ocupar Anaquel

CREATE OR REPLACE FUNCTION InfoInventario.fn_ocupar_anaquel()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
	IF TG_OP = 'INSERT' OR TG_OP = 'UPDATE' THEN

		UPDATE InfoInventario.Anaquel
		SET estado = 'Ocupado'
		WHERE id_ubicacion = NEW.id_ubicacion;

	END IF;

	IF TG_OP = 'UPDATE' OR TG_OP = 'DELETE' THEN

		UPDATE InfoInventario.Anaquel a
		SET estado = 'Disponible'
		WHERE a.id_ubicacion = OLD.id_ubicacion
		AND NOT EXISTS (
			SELECT 1
			FROM InfoInventario.Producto p
			WHERE p.id_ubicacion = a.id_ubicacion
		);

	END IF;

	IF TG_OP = 'DELETE' THEN
		RETURN OLD;
	END IF;

	RETURN NEW;
END;
$$;

CREATE TRIGGER trg_ocupar_anaquel
AFTER INSERT OR UPDATE OR DELETE
ON InfoInventario.Producto
FOR EACH ROW
EXECUTE FUNCTION InfoInventario.fn_ocupar_anaquel();


-- ============================================== --
--         DISPARADOR 6: Cancelar Entrega         --
--
-- Descripción: Al cambiar el estado entrega de la
-- tabla ENTREGA por cancelado se actualizará el
-- estado ruta de la tabla RUTA a cancelada
-- ============================================== --

-- Disparador 6: Cancelar Entrega

CREATE OR REPLACE FUNCTION InfoLogistica.fn_cancelar_entrega()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
	IF NEW.estado_entrega = 'Cancelado'
		AND OLD.estado_entrega IS DISTINCT FROM NEW.estado_entrega
	THEN
		UPDATE InfoLogistica.Ruta
		SET estado_ruta = 'Cancelada'
		WHERE id_ruta = NEW.id_ruta;
	END IF;

	RETURN NEW;
END;
$$;

CREATE TRIGGER trg_cancelar_entrega
AFTER UPDATE OF estado_entrega
ON InfoLogistica.Entrega
FOR EACH ROW
EXECUTE FUNCTION InfoLogistica.fn_cancelar_entrega();

-- PRUEBAS / CONSULTAS
SELECT * FROM InfoPersona.Cliente;

SELECT * FROM InfoLogistica.Ruta;

SELECT * FROM InfoPersona.Transportista;

SELECT * FROM InfoLogistica.Transporte;

SELECT R.id_ruta, R.nombre_ruta,
	T.id_transportista, T.nombre_transportista, T.estado,
	Tr.id_transporte, Tr.estado
FROM InfoLogistica.Ruta R
INNER JOIN InfoLogistica.Transporte Tr
ON Tr.id_transporte = R.id_transporte
INNER JOIN InfoPersona.Transportista T
ON T.id_transportista = R.id_transportista;


SELECT tgname, tgenabled, pg_get_triggerdef(oid) AS definicion
FROM pg_trigger
WHERE tgrelid = 'InfoLogistica.Ruta'::regclass
AND NOT tgisinternal;

SELECT
    tgname AS nombre_disparador,
    CASE tgenabled
        WHEN 'O' THEN 'Habilitado'
        WHEN 'D' THEN 'Deshabilitado'
        ELSE tgenabled::text
    END AS estado,
    pg_get_triggerdef(oid) AS definicion
FROM pg_trigger
WHERE tgrelid = 'InfoLogistica.Ruta'::regclass
AND NOT tgisinternal;

UPDATE InfoLogistica.Ruta
SET estado_ruta = estado_ruta
WHERE estado_ruta IN ('Programada', 'En curso');

SELECT
    r.id_ruta,
    r.estado_ruta,
    t.placa,
    t.estado AS estado_transporte,
    tr.nombre_transportista,
    tr.estado AS estado_transportista
FROM InfoLogistica.Ruta r
INNER JOIN InfoLogistica.Transporte t
    ON r.id_transporte = t.id_transporte
INNER JOIN InfoPersona.Transportista tr
    ON r.id_transportista = tr.id_transportista
ORDER BY r.id_ruta;

SELECT
    tgname AS disparador,
    tgenabled AS estado
FROM pg_trigger
WHERE tgrelid = 'InfoLogistica.Ruta'::regclass
AND NOT tgisinternal;

SELECT id_ruta, id_transporte, id_transportista, estado_ruta
FROM InfoLogistica.Ruta
WHERE id_ruta = 6;

BEGIN; -- Reasignación de transporte/transportista

UPDATE InfoLogistica.Ruta
SET id_transporte = 3,
    id_transportista = 4
WHERE id_ruta = 6;

SELECT id_transporte, placa, estado
FROM InfoLogistica.Transporte
WHERE id_transporte IN (3, 7)
ORDER BY id_transporte;

SELECT id_transportista, nombre_transportista, estado
FROM InfoPersona.Transportista
WHERE id_transportista IN (4, 8)
ORDER BY id_transportista;

ROLLBACK;

SELECT id_ruta, id_transporte, id_transportista, estado_ruta
FROM InfoLogistica.Ruta
WHERE id_ruta = 6;

SELECT id_ruta, id_transporte, id_transportista, estado_ruta
FROM InfoLogistica.Ruta
WHERE (id_transporte = 7 OR id_transportista = 8)
AND estado_ruta IN ('Programada', 'En curso')
ORDER BY id_ruta;

BEGIN; -- Eliminación de ruta, liberando transportista/transporte

DELETE FROM InfoLogistica.Ruta
WHERE id_ruta = 6
RETURNING id_ruta, id_transporte, id_transportista;

SELECT id_transporte, placa, estado
FROM InfoLogistica.Transporte
WHERE id_transporte = 7;

SELECT id_transportista, nombre_transportista, estado
FROM InfoPersona.Transportista
WHERE id_transportista = 8;

ROLLBACK;

SELECT id_transporte, placa, estado
FROM InfoLogistica.Transporte
WHERE estado = 'Disponible'
ORDER BY id_transporte;

SELECT id_transportista, nombre_transportista, estado
FROM InfoPersona.Transportista
WHERE estado = 'Disponible'
ORDER BY id_transportista;

BEGIN; -- Creación de una nueva ruta

INSERT INTO InfoLogistica.Ruta (
    id_transporte,
    id_transportista,
    hora_salida,
    hora_estimada_llegada,
    zona_ruta,
    distancia_estimada,
    estado_ruta,
    nombre_ruta,
    fecha_ruta
)
VALUES (
    4,
    14,
    '09:00',
    '12:00',
    'San Luis Potosí',
    35.50,
    'Programada',
    'Prueba de inserción',
    '2026-11-25'
)
RETURNING id_ruta, id_transporte, id_transportista, estado_ruta;

SELECT
    r.id_ruta,
    r.nombre_ruta,
    r.estado_ruta,
    t.placa,
    t.estado AS estado_transporte,
    tr.nombre_transportista,
    tr.estado AS estado_transportista
FROM InfoLogistica.Ruta r
INNER JOIN InfoLogistica.Transporte t
    ON r.id_transporte = t.id_transporte
INNER JOIN InfoPersona.Transportista tr
    ON r.id_transportista = tr.id_transportista
WHERE r.nombre_ruta = 'Prueba de inserción';

ROLLBACK;

SELECT id_ruta, nombre_ruta
FROM InfoLogistica.Ruta
WHERE nombre_ruta = 'Prueba de inserción';

BEGIN; -- Establecer el estado de la ruta como 'Completada'

UPDATE InfoLogistica.Ruta
SET estado_ruta = 'Completada'
WHERE id_ruta = 6;

SELECT
    r.id_ruta,
    r.estado_ruta,
    t.placa,
    t.estado AS estado_transporte,
    tr.nombre_transportista,
    tr.estado AS estado_transportista
FROM InfoLogistica.Ruta r
INNER JOIN InfoLogistica.Transporte t
    ON r.id_transporte = t.id_transporte
INNER JOIN InfoPersona.Transportista tr
    ON r.id_transportista = tr.id_transportista
WHERE r.id_ruta = 6;

ROLLBACK;

SELECT id_ruta, id_transporte, id_transportista, estado_ruta
FROM InfoLogistica.Ruta
WHERE id_ruta = 6;

BEGIN; -- Establecer el estado de la ruta como 'Cancelada'

UPDATE InfoLogistica.Ruta
SET estado_ruta = 'Cancelada'
WHERE id_ruta = 6;

SELECT
    r.id_ruta,
    r.estado_ruta,
    t.placa,
    t.estado AS estado_transporte,
    tr.nombre_transportista,
    tr.estado AS estado_transportista
FROM InfoLogistica.Ruta r
INNER JOIN InfoLogistica.Transporte t
    ON r.id_transporte = t.id_transporte
INNER JOIN InfoPersona.Transportista tr
    ON r.id_transportista = tr.id_transportista
WHERE r.id_ruta = 6;

ROLLBACK;

SELECT
    r.id_ruta,
    r.nombre_ruta,
    r.estado_ruta,
    t.placa,
    t.estado AS estado_transporte,
    tr.nombre_transportista,
    tr.estado AS estado_transportista
FROM InfoLogistica.Ruta r
INNER JOIN InfoLogistica.Transporte t
    ON r.id_transporte = t.id_transporte
INNER JOIN InfoPersona.Transportista tr
    ON r.id_transportista = tr.id_transportista
ORDER BY r.id_ruta;

-- Permisos
CREATE OR REPLACE VIEW InfoLogistica.vw_ruta_entrega AS
SELECT
	r.id_ruta,
	r.fecha_ruta,
	r.hora_salida,
	r.hora_estimada_llegada,
	r.estado_ruta,
	TO_CHAR(r.hora_salida, 'HH24:MI') || ' [' || TO_CHAR(r.fecha_ruta, 'DD/MM') || '] - ' || r.nombre_ruta AS ruta_display
FROM InfoLogistica.Ruta r;

-- Domicilio: "NombreCliente Domicilio (n/total)"  ->  Brenda Niño Artillero (1/1)
-- n = posición del domicilio entre los del mismo cliente; total = domicilios del cliente.
CREATE OR REPLACE VIEW InfoLogistica.vw_domicilio_entrega AS
SELECT
	d.id_domicilio,
	c.nombre_cliente || ' ' || d.domicilio
		|| ' (' || ROW_NUMBER() OVER (PARTITION BY d.id_cliente ORDER BY d.id_domicilio)
		|| '/'  || COUNT(*)     OVER (PARTITION BY d.id_cliente) || ')' AS domicilio_display,
	c.nombre_cliente
FROM InfoPersona.Domicilio_Cliente d
INNER JOIN InfoPersona.Cliente c ON d.id_cliente = c.id_cliente;

-- ============================================================ --
--                 SEGURIDAD: ROLES, USUARIOS Y PERMISOS         --
--
-- La aplicación no tiene tabla de usuarios: cada persona
-- inicia sesión con su propio usuario de PostgreSQL.
--
-- Se separan ROLES de grupo (NOLOGIN, tienen los permisos)
-- y USUARIOS (LOGIN, con contraseña, heredan del rol):
--
--   Usuario                 Rol              Puesto
--   gerente                 rol_gerente      Gerente
--   encargado_inventario    rol_inventario   Encargado de inventario
--   coordinador_logistica   rol_logistica    Coordinador de logística
--
-- Los roles son GLOBALES al servidor (no se borran con la BD),
-- por eso se crean solo si no existen.
-- ============================================================ --

-- ===== Roles de grupo y usuarios =====
DO $$
BEGIN
	IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'rol_gerente') THEN
		CREATE ROLE rol_gerente NOLOGIN;
	END IF;
	IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'rol_inventario') THEN
		CREATE ROLE rol_inventario NOLOGIN;
	END IF;
	IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'rol_logistica') THEN
		CREATE ROLE rol_logistica NOLOGIN;
	END IF;

	IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'gerente') THEN
		CREATE ROLE gerente LOGIN;
	END IF;
	IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'encargado_inventario') THEN
		CREATE ROLE encargado_inventario LOGIN;
	END IF;
	IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'coordinador_logistica') THEN
		CREATE ROLE coordinador_logistica LOGIN;
	END IF;
END
$$;

-- Contraseñas (cámbienlas antes de entregar/desplegar)
ALTER ROLE gerente               WITH LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE INHERIT PASSWORD 'Gerente2026!';
ALTER ROLE encargado_inventario  WITH LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE INHERIT PASSWORD 'Inventario2026!';
ALTER ROLE coordinador_logistica WITH LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE INHERIT PASSWORD 'Logistica2026!';

GRANT rol_gerente    TO gerente;
GRANT rol_inventario TO encargado_inventario;
GRANT rol_logistica  TO coordinador_logistica;


-- ===== Quitar los permisos por defecto de PUBLIC =====
-- Sin esto cualquier usuario del servidor podría conectarse a la BD
-- y ejecutar las funciones.
REVOKE ALL ON DATABASE "DB_Almacen" FROM PUBLIC;
REVOKE ALL ON SCHEMA public FROM PUBLIC;
REVOKE ALL ON SCHEMA InfoPersona, InfoLogistica, InfoInventario FROM PUBLIC;
REVOKE ALL ON ALL FUNCTIONS IN SCHEMA InfoPersona, InfoLogistica, InfoInventario FROM PUBLIC;
ALTER DEFAULT PRIVILEGES REVOKE EXECUTE ON FUNCTIONS FROM PUBLIC;


-- ===== Funciones de los disparadores: SECURITY DEFINER =====
-- Los disparadores actualizan tablas a las que el usuario quizá no tiene
-- acceso (ej. al cancelar una Entrega se modifica la Ruta). Con SECURITY
-- DEFINER se ejecutan con los permisos del dueño (postgres), así la
-- integridad de los datos no depende de los permisos de quien hace el cambio.

ALTER FUNCTION InfoLogistica.fn_descontar_stock() SECURITY DEFINER SET search_path = pg_catalog, pg_temp;
ALTER FUNCTION InfoLogistica.fn_modificar_stock_detalle() SECURITY DEFINER SET search_path = pg_catalog, pg_temp;
ALTER FUNCTION InfoLogistica.fn_eliminar_stock_detalle() SECURITY DEFINER SET search_path = pg_catalog, pg_temp;
ALTER FUNCTION InfoLogistica.fn_completar_entrega() SECURITY DEFINER SET search_path = pg_catalog, pg_temp;
ALTER FUNCTION InfoLogistica.fn_estado_transporte() SECURITY DEFINER SET search_path = pg_catalog, pg_temp;
ALTER FUNCTION InfoLogistica.fn_estado_transportista() SECURITY DEFINER SET search_path = pg_catalog, pg_temp;
ALTER FUNCTION InfoInventario.fn_ocupar_anaquel() SECURITY DEFINER SET search_path = pg_catalog, pg_temp;
ALTER FUNCTION InfoLogistica.fn_cancelar_entrega() SECURITY DEFINER SET search_path = pg_catalog, pg_temp;

-- Recalcular automáticamente el estado de Ruta al modificar Entrega.
-- Inventario puede modificar Entrega sin tener acceso directo a Ruta.
ALTER FUNCTION InfoLogistica.fn_actualizar_ruta_entrega() SECURITY DEFINER SET search_path = pg_catalog, pg_temp;


-- ============================================================
-- GERENTE: acceso total (SIUD en todo + secuencias, funciones,
-- CREATE en los esquemas y objetos futuros)
-- ============================================================
GRANT ALL ON DATABASE "DB_Almacen" TO rol_gerente;
GRANT ALL ON SCHEMA InfoPersona, InfoLogistica, InfoInventario TO rol_gerente;

GRANT ALL ON ALL TABLES    IN SCHEMA InfoPersona, InfoLogistica, InfoInventario TO rol_gerente;
GRANT ALL ON ALL SEQUENCES IN SCHEMA InfoPersona, InfoLogistica, InfoInventario TO rol_gerente;
GRANT EXECUTE ON ALL FUNCTIONS IN SCHEMA InfoPersona, InfoLogistica, InfoInventario TO rol_gerente;

-- Objetos futuros creados por postgres
ALTER DEFAULT PRIVILEGES IN SCHEMA InfoPersona, InfoLogistica, InfoInventario
	GRANT ALL ON TABLES TO rol_gerente;
ALTER DEFAULT PRIVILEGES IN SCHEMA InfoPersona, InfoLogistica, InfoInventario
	GRANT ALL ON SEQUENCES TO rol_gerente;
ALTER DEFAULT PRIVILEGES IN SCHEMA InfoPersona, InfoLogistica, InfoInventario
	GRANT EXECUTE ON FUNCTIONS TO rol_gerente;


-- ============================================================
-- ENCARGADO DE INVENTARIO
--   Proveedor ............ SELECT, INSERT
--   Anaquel, Producto .... SELECT, INSERT, UPDATE, DELETE
--   Entrega, Detalle ..... SELECT, INSERT, UPDATE, DELETE
--   Vistas de apoyo ...... SELECT
-- ============================================================
GRANT CONNECT ON DATABASE "DB_Almacen" TO rol_inventario;
GRANT USAGE ON SCHEMA InfoPersona, InfoLogistica, InfoInventario TO rol_inventario;

GRANT SELECT, INSERT ON InfoPersona.Proveedor TO rol_inventario;

GRANT SELECT, INSERT, UPDATE, DELETE ON
	InfoInventario.Anaquel,
	InfoInventario.Producto,
	InfoLogistica.Entrega,
	InfoLogistica.Detalle_Entrega
TO rol_inventario;

GRANT SELECT ON InfoLogistica.vw_ruta_entrega, InfoLogistica.vw_domicilio_entrega TO rol_inventario;

-- Secuencias solo de sus tablas (necesarias para el BIGSERIAL al insertar)
GRANT USAGE, SELECT ON SEQUENCE
	InfoPersona.proveedor_id_proveedor_seq,
	InfoInventario.anaquel_id_ubicacion_seq,
	InfoInventario.producto_id_producto_seq,
	InfoLogistica.entrega_id_entrega_seq
TO rol_inventario;

-- Funciones solo de sus tablas
GRANT EXECUTE ON FUNCTION
	InfoInventario.fn_ocupar_anaquel(),
	InfoLogistica.fn_descontar_stock(),
	InfoLogistica.fn_modificar_stock_detalle(),
	InfoLogistica.fn_eliminar_stock_detalle(),
	InfoLogistica.fn_completar_entrega(),
	InfoLogistica.fn_cancelar_entrega()
TO rol_inventario;

-- ============================================================
-- COORDINADOR DE LOGÍSTICA
--   Cliente ............... SELECT, INSERT, UPDATE        (REVOKE DELETE)
--   Domicilio_Cliente ..... SELECT, INSERT, UPDATE, DELETE
--   Transportista ......... SELECT, INSERT, UPDATE        (REVOKE DELETE)
--   Transporte ............ SELECT, UPDATE                (REVOKE INSERT, DELETE)
--   Ruta, Entrega, Detalle  SELECT, INSERT, UPDATE, DELETE
--   Producto .............. SELECT + UPDATE solo en la columna stock
--   Vistas de apoyo ....... SELECT
-- ============================================================
GRANT CONNECT ON DATABASE "DB_Almacen" TO rol_logistica;
GRANT USAGE ON SCHEMA InfoPersona, InfoLogistica, InfoInventario TO rol_logistica;

GRANT SELECT, INSERT, UPDATE ON
	InfoPersona.Cliente,
	InfoPersona.Transportista
TO rol_logistica;

GRANT SELECT, UPDATE ON InfoLogistica.Transporte TO rol_logistica;

GRANT SELECT, INSERT, UPDATE, DELETE ON
	InfoPersona.Domicilio_Cliente,
	InfoLogistica.Ruta,
	InfoLogistica.Entrega,
	InfoLogistica.Detalle_Entrega
TO rol_logistica;

GRANT SELECT ON InfoInventario.Producto TO rol_logistica;
GRANT UPDATE (stock) ON InfoInventario.Producto TO rol_logistica;

GRANT SELECT ON InfoLogistica.vw_ruta_entrega, InfoLogistica.vw_domicilio_entrega TO rol_logistica;

-- Secuencias solo de sus tablas (Transporte no: no puede insertar)
GRANT USAGE, SELECT ON SEQUENCE
	InfoPersona.cliente_id_cliente_seq,
	InfoPersona.domicilio_cliente_id_domicilio_seq,
	InfoPersona.transportista_id_transportista_seq,
	InfoLogistica.ruta_id_ruta_seq,
	InfoLogistica.entrega_id_entrega_seq
TO rol_logistica;

-- Funciones solo de sus tablas
GRANT EXECUTE ON FUNCTION
	InfoLogistica.fn_estado_transporte(),
	InfoLogistica.fn_estado_transportista(),
	InfoLogistica.fn_descontar_stock(),
	InfoLogistica.fn_modificar_stock_detalle(),
	InfoLogistica.fn_eliminar_stock_detalle(),
	InfoLogistica.fn_completar_entrega(),
	InfoLogistica.fn_cancelar_entrega()
TO rol_logistica;


-- ===== Verificación de la matriz de permisos =====
SELECT
	u.usuario,
	t.tabla,
	CONCAT_WS(' ',
		CASE WHEN has_table_privilege(u.usuario, t.tabla, 'SELECT') THEN 'S' END,
		CASE WHEN has_table_privilege(u.usuario, t.tabla, 'INSERT') THEN 'I' END,
		CASE WHEN has_table_privilege(u.usuario, t.tabla, 'UPDATE') THEN 'U' END,
		CASE WHEN has_table_privilege(u.usuario, t.tabla, 'DELETE') THEN 'D' END,
		CASE WHEN t.tabla = 'InfoInventario.Producto' THEN
			CASE WHEN NOT has_table_privilege(u.usuario, t.tabla, 'UPDATE')
				AND has_column_privilege(u.usuario, t.tabla, 'stock', 'UPDATE') THEN 'u(stock)' END
		END
	) AS permisos
FROM (VALUES ('gerente'), ('encargado_inventario'), ('coordinador_logistica')) AS u(usuario)
CROSS JOIN (VALUES
	('InfoPersona.Cliente'), ('InfoPersona.Domicilio_Cliente'), ('InfoPersona.Proveedor'),
	('InfoPersona.Transportista'), ('InfoLogistica.Transporte'), ('InfoLogistica.Ruta'),
	('InfoLogistica.Entrega'), ('InfoLogistica.Detalle_Entrega'),
	('InfoInventario.Anaquel'), ('InfoInventario.Producto')
) AS t(tabla)
ORDER BY t.tabla, u.usuario;


-- ===== Comprobación: postgres sigue intacto =====
SELECT
	r.rolname                              AS usuario,
	r.rolsuper                             AS es_superusuario,
	r.rolcanlogin                          AS puede_iniciar_sesion,
	pg_get_userbyid(d.datdba)              AS dueno_de_db_almacen
FROM pg_roles r
CROSS JOIN pg_database d
WHERE r.rolname = 'postgres'
  AND d.datname = 'DB_Almacen';


SELECT
    has_table_privilege(
        'encargado_inventario',
        'InfoLogistica.Entrega',
        'UPDATE'
    ) AS inventario_modifica_entrega,

    has_table_privilege(
        'coordinador_logistica',
        'InfoInventario.Producto',
        'SELECT'
    ) AS logistica_consulta_producto,

    has_column_privilege(
        'coordinador_logistica',
        'InfoInventario.Producto',
        'stock',
        'UPDATE'
    ) AS logistica_modifica_stock;