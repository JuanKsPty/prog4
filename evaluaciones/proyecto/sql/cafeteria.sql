CREATE DATABASE IF NOT EXISTS cafeteria CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cafeteria;

CREATE TABLE rol (
  id_rol   TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre   VARCHAR(20) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE usuario (
  id_usuario    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_rol        TINYINT UNSIGNED NULL,
  username      VARCHAR(30)  NOT NULL UNIQUE,
  nombre        VARCHAR(50)  NOT NULL,
  apellido      VARCHAR(50)  NOT NULL,
  email         VARCHAR(100) NOT NULL UNIQUE,
  telefono      VARCHAR(15)  NULL,
  password_hash VARCHAR(255) NOT NULL,
  idioma        CHAR(2)      NOT NULL DEFAULT 'es',
  estado        ENUM('activo','inactivo') NOT NULL DEFAULT 'activo',
  creado_en     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_usuario_rol FOREIGN KEY (id_rol) REFERENCES rol(id_rol) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE categoria (
  id_categoria SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre       VARCHAR(40) NOT NULL UNIQUE,
  orden        TINYINT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE producto (
  id_producto          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_categoria         SMALLINT UNSIGNED NOT NULL,
  nombre               VARCHAR(60)  NOT NULL,
  descripcion          VARCHAR(255) NULL,
  imagen               VARCHAR(100) NULL,
  precio               DECIMAL(8,2) NOT NULL CHECK (precio >= 0),
  requiere_preparacion TINYINT(1)   NOT NULL DEFAULT 1,
  canjeable            TINYINT(1)   NOT NULL DEFAULT 0,
  activo               TINYINT(1)   NOT NULL DEFAULT 1,
  CONSTRAINT fk_producto_categoria FOREIGN KEY (id_categoria) REFERENCES categoria(id_categoria)
) ENGINE=InnoDB;

CREATE TABLE insumo (
  id_insumo      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre         VARCHAR(60) NOT NULL UNIQUE,
  unidad         ENUM('g','ml','unidad') NOT NULL,
  stock_actual   DECIMAL(10,2) NOT NULL DEFAULT 0,
  stock_minimo   DECIMAL(10,2) NOT NULL DEFAULT 0,
  costo_unitario DECIMAL(10,4) NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE receta (
  id_producto INT UNSIGNED NOT NULL,
  id_insumo   INT UNSIGNED NOT NULL,
  cantidad    DECIMAL(10,2) NOT NULL CHECK (cantidad > 0),
  PRIMARY KEY (id_producto, id_insumo),
  CONSTRAINT fk_receta_producto FOREIGN KEY (id_producto) REFERENCES producto(id_producto) ON DELETE CASCADE,
  CONSTRAINT fk_receta_insumo   FOREIGN KEY (id_insumo)   REFERENCES insumo(id_insumo)
) ENGINE=InnoDB;

CREATE TABLE grupo_opcion (
  id_grupo    SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre      VARCHAR(40) NOT NULL UNIQUE,
  seleccion   ENUM('una','varias') NOT NULL DEFAULT 'una',
  obligatorio TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE opcion (
  id_opcion       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_grupo        SMALLINT UNSIGNED NOT NULL,
  nombre          VARCHAR(40)  NOT NULL,
  precio_extra    DECIMAL(8,2)  NOT NULL DEFAULT 0,
  id_insumo       INT UNSIGNED  NULL,
  cantidad_insumo DECIMAL(10,2) NULL,
  incluida_en_canje TINYINT(1)  NOT NULL DEFAULT 0,
  activo          TINYINT(1)    NOT NULL DEFAULT 1,
  UNIQUE KEY uq_opcion_grupo (id_grupo, nombre),
  CONSTRAINT fk_opcion_grupo  FOREIGN KEY (id_grupo)  REFERENCES grupo_opcion(id_grupo) ON DELETE CASCADE,
  CONSTRAINT fk_opcion_insumo FOREIGN KEY (id_insumo) REFERENCES insumo(id_insumo)
) ENGINE=InnoDB;

CREATE TABLE producto_grupo (
  id_producto INT UNSIGNED NOT NULL,
  id_grupo    SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY (id_producto, id_grupo),
  CONSTRAINT fk_pg_producto FOREIGN KEY (id_producto) REFERENCES producto(id_producto) ON DELETE CASCADE,
  CONSTRAINT fk_pg_grupo    FOREIGN KEY (id_grupo)    REFERENCES grupo_opcion(id_grupo) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE pedido (
  id_pedido      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_cajero      INT UNSIGNED NULL,
  id_cliente     INT UNSIGNED NULL,
  origen         ENUM('caja','app') NOT NULL DEFAULT 'caja',
  nombre_cliente VARCHAR(40) NULL,
  tipo_entrega   ENUM('mostrador','carro') NOT NULL DEFAULT 'mostrador',
  datos_carro    VARCHAR(60) NULL,
  estado         ENUM('recibido','en_preparacion','listo','entregado','cancelado') NOT NULL DEFAULT 'recibido',
  metodo_pago    ENUM('efectivo','tarjeta','yappy') NOT NULL,
  creado_en      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_pedido_cola  (estado, creado_en),
  INDEX idx_pedido_fecha (creado_en),
  CONSTRAINT chk_pedido_origen CHECK (origen = 'app' OR nombre_cliente IS NOT NULL),
  CONSTRAINT chk_pedido_carro  CHECK (tipo_entrega = 'mostrador' OR datos_carro IS NOT NULL),
  CONSTRAINT fk_pedido_cajero  FOREIGN KEY (id_cajero)  REFERENCES usuario(id_usuario) ON DELETE SET NULL,
  CONSTRAINT fk_pedido_cliente FOREIGN KEY (id_cliente) REFERENCES usuario(id_usuario) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE detalle_pedido (
  id_detalle      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_pedido       INT UNSIGNED NOT NULL,
  id_producto     INT UNSIGNED NOT NULL,
  cantidad        SMALLINT UNSIGNED NOT NULL CHECK (cantidad > 0),
  precio_unitario DECIMAL(8,2)  NOT NULL,
  costo_unitario  DECIMAL(10,4) NOT NULL DEFAULT 0,
  es_canje        TINYINT(1)    NOT NULL DEFAULT 0,
  nota            VARCHAR(120) NULL,
  CONSTRAINT fk_detalle_pedido   FOREIGN KEY (id_pedido)   REFERENCES pedido(id_pedido) ON DELETE CASCADE,
  CONSTRAINT fk_detalle_producto FOREIGN KEY (id_producto) REFERENCES producto(id_producto)
) ENGINE=InnoDB;

CREATE TABLE detalle_opcion (
  id_detalle   INT UNSIGNED NOT NULL,
  id_opcion    INT UNSIGNED NOT NULL,
  precio_extra DECIMAL(8,2)  NOT NULL DEFAULT 0,
  costo_extra  DECIMAL(10,4) NOT NULL DEFAULT 0,
  PRIMARY KEY (id_detalle, id_opcion),
  CONSTRAINT fk_dop_detalle FOREIGN KEY (id_detalle) REFERENCES detalle_pedido(id_detalle) ON DELETE CASCADE,
  CONSTRAINT fk_dop_opcion  FOREIGN KEY (id_opcion)  REFERENCES opcion(id_opcion)
) ENGINE=InnoDB;

CREATE TABLE historial_estado (
  id_historial INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_pedido    INT UNSIGNED NOT NULL,
  estado       ENUM('recibido','en_preparacion','listo','entregado','cancelado') NOT NULL,
  id_usuario   INT UNSIGNED NULL,
  fecha        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_hist_pedido  FOREIGN KEY (id_pedido)  REFERENCES pedido(id_pedido) ON DELETE CASCADE,
  CONSTRAINT fk_hist_usuario FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE movimiento_inventario (
  id_movimiento INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_insumo     INT UNSIGNED NOT NULL,
  id_usuario    INT UNSIGNED NULL,
  id_pedido     INT UNSIGNED NULL,
  tipo          ENUM('entrada','venta','cancelacion','ajuste','merma') NOT NULL,
  cantidad      DECIMAL(10,2) NOT NULL,
  nota          VARCHAR(120) NULL,
  fecha         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_mov_insumo (id_insumo, fecha),
  CONSTRAINT fk_mov_insumo  FOREIGN KEY (id_insumo)  REFERENCES insumo(id_insumo),
  CONSTRAINT fk_mov_usuario FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario) ON DELETE SET NULL,
  CONSTRAINT fk_mov_pedido  FOREIGN KEY (id_pedido)  REFERENCES pedido(id_pedido) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE movimiento_puntos (
  id_mov_puntos INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_cliente    INT UNSIGNED NOT NULL,
  id_pedido     INT UNSIGNED NULL,
  tipo          ENUM('ganado','canjeado','devuelto','ajuste') NOT NULL,
  puntos        SMALLINT NOT NULL,
  fecha         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_puntos_cliente (id_cliente, fecha),
  CONSTRAINT fk_puntos_cliente FOREIGN KEY (id_cliente) REFERENCES usuario(id_usuario) ON DELETE CASCADE,
  CONSTRAINT fk_puntos_pedido  FOREIGN KEY (id_pedido)  REFERENCES pedido(id_pedido) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Vistas: el total del pedido y el saldo de puntos se calculan, no se guardan
CREATE VIEW v_detalle_extra AS
  SELECT id_detalle, SUM(precio_extra) AS precio_extra, SUM(costo_extra) AS costo_extra
  FROM detalle_opcion GROUP BY id_detalle;

CREATE VIEW v_pedido_total AS
  SELECT p.id_pedido, p.creado_en, p.estado, p.origen, p.metodo_pago, p.id_cajero,
         SUM(d.cantidad * (d.precio_unitario + COALESCE(x.precio_extra, 0))) AS total,
         SUM(d.cantidad * (d.costo_unitario  + COALESCE(x.costo_extra,  0))) AS costo
  FROM pedido p
  JOIN detalle_pedido d       ON d.id_pedido  = p.id_pedido
  LEFT JOIN v_detalle_extra x ON x.id_detalle = d.id_detalle
  GROUP BY p.id_pedido, p.creado_en, p.estado, p.origen, p.metodo_pago, p.id_cajero;

CREATE VIEW v_saldo_puntos AS
  SELECT id_cliente, SUM(puntos) AS saldo
  FROM movimiento_puntos GROUP BY id_cliente;

-- Datos base (el usuario admin se crea con seed.php para cifrar adminX1473 con password_hash)
INSERT INTO rol (nombre) VALUES ('Dueño'), ('Encargado'), ('Cajero'), ('Barista'), ('Cliente');
INSERT INTO categoria (nombre, orden) VALUES
  ('Café caliente', 1), ('Café frío', 2), ('Frappés', 3), ('Matcha', 4), ('Repostería', 5);
INSERT INTO grupo_opcion (nombre, seleccion, obligatorio) VALUES
  ('Tamaño', 'una', 1), ('Tamaño frío', 'una', 1), ('Leche', 'una', 1), ('Extras', 'varias', 0);

DELIMITER //

-- Descuenta receta + opciones de un pedido recién creado
CREATE PROCEDURE sp_descontar_inventario(IN p_id_pedido INT UNSIGNED, IN p_id_usuario INT UNSIGNED)
BEGIN
  INSERT INTO movimiento_inventario (id_insumo, id_usuario, id_pedido, tipo, cantidad)
  SELECT r.id_insumo, p_id_usuario, p_id_pedido, 'venta', -SUM(r.cantidad * d.cantidad)
  FROM detalle_pedido d
  JOIN receta r ON r.id_producto = d.id_producto
  WHERE d.id_pedido = p_id_pedido
  GROUP BY r.id_insumo;

  INSERT INTO movimiento_inventario (id_insumo, id_usuario, id_pedido, tipo, cantidad)
  SELECT o.id_insumo, p_id_usuario, p_id_pedido, 'venta', -SUM(o.cantidad_insumo * d.cantidad)
  FROM detalle_pedido d
  JOIN detalle_opcion dop ON dop.id_detalle = d.id_detalle
  JOIN opcion o           ON o.id_opcion    = dop.id_opcion
  WHERE d.id_pedido = p_id_pedido AND o.id_insumo IS NOT NULL
  GROUP BY o.id_insumo;

  UPDATE insumo i
  JOIN (SELECT id_insumo, SUM(cantidad) AS c
        FROM movimiento_inventario
        WHERE id_pedido = p_id_pedido AND tipo = 'venta'
        GROUP BY id_insumo) m ON m.id_insumo = i.id_insumo
  SET i.stock_actual = i.stock_actual + m.c;
END //

-- Valida la transición, guarda historial y repone inventario si se cancela
CREATE PROCEDURE sp_cambiar_estado_pedido(IN p_id_pedido INT UNSIGNED, IN p_nuevo VARCHAR(20), IN p_id_usuario INT UNSIGNED)
BEGIN
  DECLARE v_actual VARCHAR(20);
  SELECT estado INTO v_actual FROM pedido WHERE id_pedido = p_id_pedido FOR UPDATE;

  IF NOT ( (v_actual = 'recibido'       AND p_nuevo IN ('en_preparacion', 'cancelado'))
        OR (v_actual = 'en_preparacion' AND p_nuevo = 'listo')
        OR (v_actual = 'listo'          AND p_nuevo = 'entregado') ) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Transición de estado no permitida';
  END IF;

  UPDATE pedido SET estado = p_nuevo WHERE id_pedido = p_id_pedido;
  INSERT INTO historial_estado (id_pedido, estado, id_usuario) VALUES (p_id_pedido, p_nuevo, p_id_usuario);

  IF p_nuevo = 'cancelado' THEN
    INSERT INTO movimiento_inventario (id_insumo, id_usuario, id_pedido, tipo, cantidad)
    SELECT id_insumo, p_id_usuario, p_id_pedido, 'cancelacion', -SUM(cantidad)
    FROM movimiento_inventario
    WHERE id_pedido = p_id_pedido AND tipo = 'venta'
    GROUP BY id_insumo;

    UPDATE insumo i
    JOIN (SELECT id_insumo, SUM(cantidad) AS c
          FROM movimiento_inventario
          WHERE id_pedido = p_id_pedido AND tipo = 'cancelacion'
          GROUP BY id_insumo) m ON m.id_insumo = i.id_insumo
    SET i.stock_actual = i.stock_actual + m.c;

    -- Devuelve los puntos canjeados en este pedido
    INSERT INTO movimiento_puntos (id_cliente, id_pedido, tipo, puntos)
    SELECT id_cliente, p_id_pedido, 'devuelto', -SUM(puntos)
    FROM movimiento_puntos
    WHERE id_pedido = p_id_pedido AND tipo = 'canjeado'
    GROUP BY id_cliente;
  END IF;

  -- Al entregar: 1 punto por bebida pagada si el pedido es de un cliente
  IF p_nuevo = 'entregado' THEN
    INSERT INTO movimiento_puntos (id_cliente, id_pedido, tipo, puntos)
    SELECT p.id_cliente, p.id_pedido, 'ganado', SUM(d.cantidad)
    FROM pedido p
    JOIN detalle_pedido d ON d.id_pedido   = p.id_pedido
    JOIN producto pr      ON pr.id_producto = d.id_producto
    WHERE p.id_pedido = p_id_pedido AND p.id_cliente IS NOT NULL
      AND pr.requiere_preparacion = 1 AND d.es_canje = 0
    GROUP BY p.id_cliente, p.id_pedido;
  END IF;
END //

-- Descuenta los puntos de un canje; falla si el saldo no alcanza
CREATE PROCEDURE sp_registrar_canje(IN p_id_pedido INT UNSIGNED, IN p_id_cliente INT UNSIGNED, IN p_puntos_requeridos SMALLINT)
BEGIN
  DECLARE v_saldo INT DEFAULT 0;
  SELECT COALESCE(SUM(puntos), 0) INTO v_saldo
  FROM movimiento_puntos WHERE id_cliente = p_id_cliente FOR UPDATE;

  IF v_saldo < p_puntos_requeridos THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Puntos insuficientes para el canje';
  END IF;

  INSERT INTO movimiento_puntos (id_cliente, id_pedido, tipo, puntos)
  VALUES (p_id_cliente, p_id_pedido, 'canjeado', -p_puntos_requeridos);
END //

-- Indicadores del panel del Dueño para un rango de fechas
CREATE PROCEDURE sp_reporte_ventas(IN p_desde DATE, IN p_hasta DATE)
BEGIN
  SELECT COUNT(*)                        AS pedidos,
         COALESCE(SUM(total), 0)         AS ventas,
         COALESCE(SUM(costo), 0)         AS costo,
         COALESCE(SUM(total - costo), 0) AS ganancia,
         COALESCE(AVG(total), 0)         AS ticket_promedio
  FROM v_pedido_total
  WHERE estado <> 'cancelado'
    AND creado_en >= p_desde
    AND creado_en <  p_hasta + INTERVAL 1 DAY;
END //

-- Elimina un usuario; protege a admin y a quien hace la solicitud
CREATE PROCEDURE sp_eliminar_usuario(IN p_id_usuario INT UNSIGNED, IN p_id_solicitante INT UNSIGNED)
BEGIN
  IF p_id_usuario = p_id_solicitante
     OR (SELECT username FROM usuario WHERE id_usuario = p_id_usuario) = 'admin' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Este usuario no se puede eliminar';
  END IF;
  DELETE FROM usuario WHERE id_usuario = p_id_usuario;
END //

DELIMITER ;
