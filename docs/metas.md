# Metas y estado

Las metas salen de las historias de usuario (`docs/historias-usuario.md`) y de los casos CU-13 y CU-14.
"Antes" es la versión recibida al empezar la fase final.

| Meta | Antes | Ahora | Prueba que lo demuestra |
|---|---|---|---|
| US-01 Entrar y acceso por rol | Sin cierre por inactividad | Completa: expira a los 30 minutos | `SeguridadApiTest` |
| US-02 Administrar productos | No funcionaba: usaba tablas que ya no existían | Completa: crear, editar, desactivar | `CatalogoApiTest` |
| US-03 Registrar venta | Sin pago recibido ni cambio | Completa: pago, cambio y stock | `VentaIntegrationTest` |
| US-04 Consultar inventario | No funcionaba | Completa: marca los productos en su mínimo | `CatalogoApiTest` |
| US-05 Reabastecer | No funcionaba y no se podía cancelar | Completa: pedir, recibir, cancelar | `AbastecimientoApiTest` |
| US-06 Corte de caja | No funcionaba | Completa: diferencia e historial | `CajaApiTest` |
| CU-13 y CU-14 Clientes atendidos | No funcionaba y no se filtraba por fecha | Completa: conteo y consulta por periodo | `CajaApiTest` |

## Observaciones atendidas

Provienen de `clasificacion_capas_polarix.txt` (8 de diciembre de 2026).

| Observación | Cómo se atendió |
|---|---|
| El SQL estaba repartido en los endpoints | Todo el SQL está en `src/Repositories` |
| Las reglas de cortes y reabastecimiento estaban en los endpoints | Pasaron a `CorteService` y `SolicitudService` |
| No se sabía qué ventas incluía cada corte | Cada venta guarda su `corte_id` |
| No existen clases Entity | Pendiente: los datos viajan como arreglos. Ver deuda restante |
