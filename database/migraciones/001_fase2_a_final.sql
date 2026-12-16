-- Lleva una base creada en la Fase 2 al esquema final sin perder datos.
-- Ejecutar UNA sola vez, con respaldo previo:
--   mysql -u root -p polarix < database/migraciones/001_fase2_a_final.sql
--   mysql -u root -p polarix < database/schema.sql
ALTER TABLE productos
  ADD COLUMN categoria      VARCHAR(80) NOT NULL DEFAULT 'General' AFTER nombre,
  ADD COLUMN stock_minimo   INT NOT NULL DEFAULT 0 CHECK (stock_minimo >= 0) AFTER stock,
  ADD COLUMN activo         TINYINT(1) NOT NULL DEFAULT 1 AFTER stock_minimo,
  ADD COLUMN actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER activo,
  ADD UNIQUE (nombre);

CREATE TABLE cortes_caja (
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

-- La Fase 2 no guardaba el pago: se asume pago exacto en las ventas anteriores.
ALTER TABLE ventas
  ADD COLUMN pago     DECIMAL(10,2) NULL AFTER total,
  ADD COLUMN cambio   DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER pago,
  ADD COLUMN corte_id INT UNSIGNED NULL AFTER cambio,
  ADD INDEX idx_ventas_fecha (creado_en),
  ADD FOREIGN KEY (corte_id) REFERENCES cortes_caja(id);
UPDATE ventas SET pago = total WHERE pago IS NULL;
ALTER TABLE ventas MODIFY pago DECIMAL(10,2) NOT NULL, MODIFY cambio DECIMAL(10,2) NOT NULL;

ALTER TABLE bitacora ADD INDEX idx_bitacora_ip (ip, accion, creado_en);
