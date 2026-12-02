# Diccionario de datos completo — Polarix

Este diccionario describe el modelo completo derivado del flujo del negocio y del diagrama entidad-relación. Las tablas de `database/schema.sql` son una primera implementación parcial; las demás entidades quedan documentadas antes de ampliar la base de datos.

`VARCHAR` se reserva para texto corto controlado. `observaciones` siempre es `TEXT`, nunca `VARCHAR`.

## Usuario

| Campo | Tipo | Restricciones | Descripción |
|---|---|---|---|
| id_usuario | INT | PK, autoincremental | Identificador. |
| nombre | VARCHAR(100) | NOT NULL | Nombre completo. |
| correo | VARCHAR(150) | NOT NULL, UNIQUE | Correo de acceso. |
| contrasena | VARCHAR(255) | NOT NULL | Contraseña como hash. |
| rol | ENUM('empleado','gerente') | NOT NULL | Permisos. |
| activo | BOOLEAN | NOT NULL, DEFAULT TRUE | Acceso habilitado. |

Gerente y Empleado son especializaciones de Usuario; no requieren tablas independientes.

## Venta

| Campo | Tipo | Restricciones | Descripción |
|---|---|---|---|
| id_venta | BIGINT | PK, autoincremental | Identificador. |
| id_usuario | INT | FK → Usuario | Empleado que registra. |
| fecha | DATE | NOT NULL | Fecha. |
| hora | TIME | NOT NULL | Hora. |
| total | DECIMAL(10,2) | NOT NULL, >= 0 | Importe total. |
| pago_recibido | DECIMAL(10,2) | NOT NULL, >= total | Pago recibido. |
| cambio | DECIMAL(10,2) | NOT NULL, >= 0 | Cambio entregado. |

## DetalleVenta

| Campo | Tipo | Restricciones | Descripción |
|---|---|---|---|
| id_detalle | BIGINT | PK, autoincremental | Identificador. |
| id_venta | BIGINT | FK → Venta | Venta perteneciente. |
| id_producto | INT | FK → Producto | Producto vendido. |
| cantidad | INT | NOT NULL, > 0 | Unidades. |
| precio_unitario | DECIMAL(10,2) | NOT NULL, >= 0 | Precio aplicado. |
| subtotal | DECIMAL(10,2) | NOT NULL, >= 0 | Cantidad × precio. |

## ClienteAtendido

| Campo | Tipo | Restricciones | Descripción |
|---|---|---|---|
| id_registro | BIGINT | PK, autoincremental | Identificador. |
| id_venta | BIGINT | FK → Venta, NOT NULL | Venta que originó la atención. |
| fecha | DATE | NOT NULL | Día contabilizado. |

## Producto

| Campo | Tipo | Restricciones | Descripción |
|---|---|---|---|
| id_producto | INT | PK, autoincremental | Identificador. |
| nombre | VARCHAR(120) | NOT NULL | Nombre comercial. |
| precio | DECIMAL(10,2) | NOT NULL, >= 0 | Precio de venta. |
| categoria | VARCHAR(80) | NOT NULL | Categoría. |
| existencia | INT | NOT NULL, >= 0 | Stock disponible. |
| nivel_minimo | INT | NOT NULL, >= 0 | Nivel de reposición. |
| activo | BOOLEAN | NOT NULL, DEFAULT TRUE | Disponible para vender. |

## Inventario

| Campo | Tipo | Restricciones | Descripción |
|---|---|---|---|
| id_inventario | INT | PK, autoincremental | Identificador. |
| id_producto | INT | FK → Producto, UNIQUE | Producto controlado. |
| fecha_actualizacion | DATE | NOT NULL | Última actualización. |

## Proveedor

| Campo | Tipo | Restricciones | Descripción |
|---|---|---|---|
| id_proveedor | INT | PK, autoincremental | Identificador. |
| nombre | VARCHAR(120) | NOT NULL | Nombre o razón social. |
| telefono | VARCHAR(25) | NOT NULL | Teléfono. |
| correo | VARCHAR(150) | NULL | Correo de contacto. |

## SolicitudProveedor

| Campo | Tipo | Restricciones | Descripción |
|---|---|---|---|
| id_solicitud | INT | PK, autoincremental | Identificador. |
| id_proveedor | INT | FK → Proveedor | Proveedor solicitado. |
| id_producto | INT | FK → Producto | Producto requerido. |
| fecha | DATE | NOT NULL | Fecha. |
| estado | ENUM('pendiente','recibida','cancelada') | NOT NULL | Seguimiento. |
| cantidad_solicitada | INT | NOT NULL, > 0 | Cantidad. |
| observaciones | TEXT | NULL | Comentarios. No usar `VARCHAR`. |

## EntradaProducto

| Campo | Tipo | Restricciones | Descripción |
|---|---|---|---|
| id_entrada | INT | PK, autoincremental | Identificador. |
| id_solicitud | INT | FK → SolicitudProveedor | Solicitud de origen. |
| id_producto | INT | FK → Producto | Producto recibido. |
| fecha | DATE | NOT NULL | Fecha de recepción. |
| cantidad | INT | NOT NULL, > 0 | Unidades recibidas. |
| observaciones | TEXT | NULL | Incidencias. No usar `VARCHAR`. |

## CorteCaja

| Campo | Tipo | Restricciones | Descripción |
|---|---|---|---|
| id_corte | INT | PK, autoincremental | Identificador. |
| id_usuario | INT | FK → Usuario | Gerente responsable. |
| fecha | DATE | NOT NULL | Fecha del corte. |
| total_ventas | DECIMAL(10,2) | NOT NULL, >= 0 | Total esperado. |
| efectivo_contado | DECIMAL(10,2) | NOT NULL, >= 0 | Efectivo físico. |
| diferencia | DECIMAL(10,2) | NOT NULL | Diferencia calculada. |
| observaciones | TEXT | NULL | Comentarios. No usar `VARCHAR`. |

## Relaciones

- Usuario 1:N Venta y Usuario 1:N CorteCaja.
- Venta 1:N DetalleVenta y Producto 1:N DetalleVenta.
- Venta 1:1 ClienteAtendido por cada atención contabilizada.
- Producto 1:1 Inventario.
- Proveedor 1:N SolicitudProveedor.
- SolicitudProveedor 1:N EntradaProducto.
- Producto 1:N EntradaProducto.
