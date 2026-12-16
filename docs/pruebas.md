# Pruebas

Resultado del 15 de diciembre de 2026 (PHP 8.3, MySQL 8.0, PHPUnit 10.5): **119 pruebas, 340 comprobaciones, 99.52% de líneas** (620 de 623 en `src/`). La versión anterior tenía 22 pruebas y 62.80%.

| Tipo | Carpeta | Qué revisa |
|---|---|---|
| Unitarias | `tests/Unit` | Dinero, configuración, lectura de peticiones y sesión |
| Integración | `tests/Integration` | Ruta, sesión, CSRF, rol, servicio y MySQL real |
| Extremo a extremo | `tests/E2E/flujo.php` | 22 pasos por HTTP contra la aplicación levantada |

## Pruebas clave

- **Concurrencia:** cinco procesos compran 3 piezas a la vez y solo hay 10. Entran tres ventas y queda 1 pieza.
- **Transacción:** si falla el detalle de la venta, no queda la venta ni cambia el stock.
- **Permisos:** las 18 rutas del gerente rechazan a un empleado.

## ¿Las pruebas detectan errores?

Se quitó a propósito cada protección y se volvieron a correr las pruebas. En los tres casos fallaron:

| Cambio | Resultado |
|---|---|
| Sin `FOR UPDATE` al vender | Falla la prueba de concurrencia |
| Sin verificación CSRF | Falla la prueba de token |
| Sin comprobar el pago | Falla la prueba de pago insuficiente |

## Límites

La cobertura no incluye `public/index.php`, `bin/` ni el JavaScript. `index.php` y `bin/instalar.php` se ejecutan en el flujo E2E, pero no suman al porcentaje.
