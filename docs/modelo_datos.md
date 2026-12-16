# Modelo de datos

Generado desde el esquema instalado (`database/schema.sql`).

![Modelo entidad-relación](img/modelo_er.png)

## usuarios

Cuentas, rol y control de intentos fallidos.

| Campo | Tipo | Nulo | Llave | Defecto |
|---|---|---|---|---|
| id | INT UNSIGNED | no | Primaria |  |
| nombre | VARCHAR(100) | no |  |  |
| email | VARCHAR(150) | no | Única |  |
| password_hash | VARCHAR(255) | no |  |  |
| rol | enum('gerente','empleado','proveedor') | no |  |  |
| activo | TINYINT(1) | no |  | 1 |
| intentos_fallidos | INT UNSIGNED | no |  | 0 |
| bloqueado_hasta | DATETIME | sí |  |  |

## productos

Catálogo, precio, existencia y nivel mínimo.

| Campo | Tipo | Nulo | Llave | Defecto |
|---|---|---|---|---|
| id | INT UNSIGNED | no | Primaria |  |
| nombre | VARCHAR(100) | no | Única |  |
| categoria | VARCHAR(80) | no |  | General |
| precio | DECIMAL(10,2) | no |  |  |
| stock | INT | no |  | 0 |
| stock_minimo | INT | no |  | 0 |
| activo | TINYINT(1) | no |  | 1 |
| actualizado_en | DATETIME | no |  | CURRENT_TIMESTAMP |

## ventas

Encabezado de la venta con pago, cambio y corte.

| Campo | Tipo | Nulo | Llave | Defecto |
|---|---|---|---|---|
| id | INT UNSIGNED | no | Primaria |  |
| usuario_id | INT UNSIGNED | no | Índice |  |
| total | DECIMAL(10,2) | no |  |  |
| pago | DECIMAL(10,2) | no |  |  |
| cambio | DECIMAL(10,2) | no |  |  |
| corte_id | INT UNSIGNED | sí | Índice |  |
| creado_en | DATETIME | no | Índice | CURRENT_TIMESTAMP |

## detalle_venta

Productos de cada venta con el precio de ese momento.

| Campo | Tipo | Nulo | Llave | Defecto |
|---|---|---|---|---|
| id | INT UNSIGNED | no | Primaria |  |
| venta_id | INT UNSIGNED | no | Índice |  |
| producto_id | INT UNSIGNED | no | Índice |  |
| cantidad | INT UNSIGNED | no |  |  |
| precio_unitario | DECIMAL(10,2) | no |  |  |
| subtotal | DECIMAL(10,2) | no |  |  |

## clientes_atendidos

Un registro por venta atendida.

| Campo | Tipo | Nulo | Llave | Defecto |
|---|---|---|---|---|
| id | INT UNSIGNED | no | Primaria |  |
| venta_id | INT UNSIGNED | no | Única |  |
| usuario_id | INT UNSIGNED | no | Índice |  |
| creado_en | DATETIME | no | Índice | CURRENT_TIMESTAMP |

## cortes_caja

Un corte por fecha con su diferencia.

| Campo | Tipo | Nulo | Llave | Defecto |
|---|---|---|---|---|
| id | INT UNSIGNED | no | Primaria |  |
| usuario_id | INT UNSIGNED | no | Índice |  |
| fecha | DATE | no | Única |  |
| num_ventas | INT UNSIGNED | no |  |  |
| total_ventas | DECIMAL(12,2) | no |  |  |
| efectivo_contado | DECIMAL(12,2) | no |  |  |
| diferencia | DECIMAL(12,2) | no |  |  |
| observaciones | TEXT | sí |  |  |
| creado_en | DATETIME | no |  | CURRENT_TIMESTAMP |

## proveedores

Datos de contacto.

| Campo | Tipo | Nulo | Llave | Defecto |
|---|---|---|---|---|
| id | INT UNSIGNED | no | Primaria |  |
| nombre | VARCHAR(120) | no | Única |  |
| telefono | VARCHAR(25) | no |  |  |
| email | VARCHAR(150) | sí |  |  |

## solicitudes_proveedor

Pedidos: pendiente, recibida o cancelada.

| Campo | Tipo | Nulo | Llave | Defecto |
|---|---|---|---|---|
| id | INT UNSIGNED | no | Primaria |  |
| proveedor_id | INT UNSIGNED | no | Índice |  |
| producto_id | INT UNSIGNED | no | Índice |  |
| usuario_id | INT UNSIGNED | no | Índice |  |
| cantidad | INT UNSIGNED | no |  |  |
| estado | enum('pendiente','recibida','cancelada') | no |  | pendiente |
| observaciones | TEXT | sí |  |  |
| creado_en | DATETIME | no |  | CURRENT_TIMESTAMP |

## entradas_producto

Mercancía recibida, una por solicitud.

| Campo | Tipo | Nulo | Llave | Defecto |
|---|---|---|---|---|
| id | INT UNSIGNED | no | Primaria |  |
| solicitud_id | INT UNSIGNED | no | Única |  |
| producto_id | INT UNSIGNED | no | Índice |  |
| usuario_id | INT UNSIGNED | no | Índice |  |
| cantidad | INT UNSIGNED | no |  |  |
| observaciones | TEXT | sí |  |  |
| creado_en | DATETIME | no |  | CURRENT_TIMESTAMP |

## bitacora

Accesos y movimientos. Sin llave foránea a propósito: registra también intentos de correos desconocidos.

| Campo | Tipo | Nulo | Llave | Defecto |
|---|---|---|---|---|
| id | INT UNSIGNED | no | Primaria |  |
| usuario_id | INT UNSIGNED | sí |  |  |
| accion | VARCHAR(50) | no |  |  |
| detalle | VARCHAR(500) | sí |  |  |
| ip | VARCHAR(45) | sí | Índice |  |
| creado_en | DATETIME | no |  | CURRENT_TIMESTAMP |
