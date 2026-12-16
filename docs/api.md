# API

Todas las rutas reciben y devuelven JSON. Salvo `salud` y `login`, exigen sesión. Las que no son GET exigen además el encabezado `X-CSRF-Token` con el valor que entrega `login` o `sesion`.

| Método y ruta | Roles | Cuerpo o filtros |
|---|---|---|
| GET `/api/salud` | pública | |
| POST `/api/login` | pública | `email`, `password` |
| GET `/api/sesion` | todos | |
| POST `/api/logout` | todos | |
| GET `/api/productos` | empleado, gerente | |
| POST `/api/ventas` | empleado, gerente | `items: [{producto_id, cantidad}]`, `pago` |
| POST `/api/clientes` | empleado, gerente | `venta_id` |
| GET `/api/clientes` | empleado, gerente | `desde`, `hasta` |
| GET `/api/panel` | gerente | |
| GET `/api/inventario` | gerente | |
| POST `/api/productos` | gerente | `nombre`, `categoria`, `precio`, `stock`, `stock_minimo` |
| PUT `/api/productos/{id}` | gerente | `nombre`, `categoria`, `precio`, `stock_minimo`, `activo` |
| GET `/api/ventas` | gerente | `desde`, `hasta` |
| GET y POST `/api/proveedores` | gerente | `nombre`, `telefono`, `email` |
| GET y POST `/api/solicitudes` | gerente | `proveedor_id`, `producto_id`, `cantidad`, `observaciones` |
| POST `/api/solicitudes/{id}/recibir` | gerente | `observaciones` |
| POST `/api/solicitudes/{id}/cancelar` | gerente | |
| GET `/api/cortes/pendiente` | gerente | `fecha` |
| GET y POST `/api/cortes` | gerente | `fecha`, `efectivo_contado`, `observaciones` |
| GET y POST `/api/usuarios` | gerente | `nombre`, `email`, `password`, `rol` |
| PUT `/api/usuarios/{id}/estado` | gerente | `activo` |
| GET `/api/bitacora` | gerente | |

| Código | Significado |
|---|---|
| 401 | Sin sesión, sesión vencida o datos de acceso incorrectos |
| 403 | Rol sin permiso o token CSRF inválido |
| 404 | No existe |
| 409 | Conflicto: sin existencias, registro repetido o solicitud ya atendida |
| 422 | Datos inválidos |
| 429 | Demasiados intentos de acceso |
