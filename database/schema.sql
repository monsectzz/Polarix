-- Polarix: esquema completo (MySQL 8, MariaDB 10.4+ y TiDB Cloud).
-- Se puede ejecutar varias veces sin borrar datos.
CREATE TABLE IF NOT EXISTS usuarios (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre            VARCHAR(100) NOT NULL,
  email             VARCHAR(150) NOT NULL UNIQUE,
  password_hash     VARCHAR(255) NOT NULL,
  rol               ENUM('gerente','empleado','proveedor') NOT NULL,
  activo            TINYINT(1) NOT NULL DEFAULT 1,
  intentos_fallidos INT UNSIGNED NOT NULL DEFAULT 0,
  bloqueado_hasta   DATETIME NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS productos (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre         VARCHAR(100) NOT NULL UNIQUE,
  categoria      VARCHAR(80) NOT NULL DEFAULT 'General',
  precio         DECIMAL(10,2) NOT NULL CHECK (precio > 0),
  stock          INT NOT NULL DEFAULT 0 CHECK (stock >= 0),
  stock_minimo   INT NOT NULL DEFAULT 0 CHECK (stock_minimo >= 0),
  activo         TINYINT(1) NOT NULL DEFAULT 1,
  actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cortes_caja (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id       INT UNSIGNED NOT NULL,
  fecha            DATE NOT NULL UNIQUE,
  num_ventas       INT UNSIGNED NOT NULL,
  total_ventas     DECIMAL(12,2) NOT NULL,
  efectivo_contado DECIMAL(12,2) NOT NULL,
  diferencia       DECIMAL(12,2) NOT NULL,
  observaciones    TEXT NULL,
  creado_en        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ventas (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED NOT NULL,
  total      DECIMAL(10,2) NOT NULL,
  pago       DECIMAL(10,2) NOT NULL,
  cambio     DECIMAL(10,2) NOT NULL,
  corte_id   INT UNSIGNED NULL,
  creado_en  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_ventas_fecha (creado_en),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
  FOREIGN KEY (corte_id)   REFERENCES cortes_caja(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS detalle_venta (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  venta_id        INT UNSIGNED NOT NULL,
  producto_id     INT UNSIGNED NOT NULL,
  cantidad        INT UNSIGNED NOT NULL CHECK (cantidad > 0),
  precio_unitario DECIMAL(10,2) NOT NULL,
  subtotal        DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (venta_id)    REFERENCES ventas(id),
  FOREIGN KEY (producto_id) REFERENCES productos(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS clientes_atendidos (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  venta_id   INT UNSIGNED NOT NULL UNIQUE,
  usuario_id INT UNSIGNED NOT NULL,
  creado_en  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_clientes_fecha (creado_en),
  FOREIGN KEY (venta_id)   REFERENCES ventas(id),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS proveedores (
  id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre   VARCHAR(120) NOT NULL UNIQUE,
  telefono VARCHAR(25) NOT NULL,
  email    VARCHAR(150) NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS solicitudes_proveedor (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  proveedor_id  INT UNSIGNED NOT NULL,
  producto_id   INT UNSIGNED NOT NULL,
  usuario_id    INT UNSIGNED NOT NULL,
  cantidad      INT UNSIGNED NOT NULL CHECK (cantidad > 0),
  estado        ENUM('pendiente','recibida','cancelada') NOT NULL DEFAULT 'pendiente',
  observaciones TEXT NULL,
  creado_en     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (proveedor_id) REFERENCES proveedores(id),
  FOREIGN KEY (producto_id)  REFERENCES productos(id),
  FOREIGN KEY (usuario_id)   REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS entradas_producto (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  solicitud_id  INT UNSIGNED NOT NULL UNIQUE,
  producto_id   INT UNSIGNED NOT NULL,
  usuario_id    INT UNSIGNED NOT NULL,
  cantidad      INT UNSIGNED NOT NULL CHECK (cantidad > 0),
  observaciones TEXT NULL,
  creado_en     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (solicitud_id) REFERENCES solicitudes_proveedor(id),
  FOREIGN KEY (producto_id)  REFERENCES productos(id),
  FOREIGN KEY (usuario_id)   REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bitacora (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED NULL,
  accion     VARCHAR(50) NOT NULL,
  detalle    VARCHAR(500) NULL,
  ip         VARCHAR(45) NULL,
  creado_en  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_bitacora_ip (ip, accion, creado_en)
) ENGINE=InnoDB;
