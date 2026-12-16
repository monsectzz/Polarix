# Vulnerabilidades y deuda técnica

## Vulnerabilidades corregidas

| # | Problema encontrado | Riesgo | Corrección | Prueba |
|---|---|---|---|---|
| 1 | La API anterior seguía pública en `/api/*.php`, sin CSRF ni bloqueo por intentos | Alto | Se eliminó; hay una sola entrada y cada ruta declara sus roles | `SeguridadApiTest`, E2E |
| 2 | XSS almacenado: `app.js` insertaba nombres con `innerHTML` | Alto | Solo se usa `textContent`, más una CSP que bloquea scripts ajenos | Revisión en navegador |
| 3 | Errores SQL enviados al cliente en productos y reabastecimiento | Medio | Mensaje genérico; el detalle va al registro del servidor | `test_error_interno_no_revela_detalles` |
| 4 | Un empleado podía leer cortes de caja y proveedores en el panel | Medio | Rutas exclusivas del gerente; los rechazos quedan en la bitácora | `test_empleado_no_entra_a_rutas_de_gerente` |
| 5 | El aviso de "cuenta bloqueada" revelaba qué correos existen | Medio | Un solo mensaje para todos los casos | `test_el_mensaje_no_revela…` |
| 6 | Sin freno al probar muchas cuentas desde una conexión | Medio | 20 fallos en 15 minutos frenan esa IP | `test_muchos_fallos_desde_una_ip…` |
| 7 | La sesión no expiraba y una cuenta desactivada seguía dentro | Medio | Expira a los 30 minutos y la cuenta se verifica en cada petición | `SeguridadApiTest` |
| 8 | Precios y existencias negativos, y efectivo con letras tomado como cero | Medio | `Validador` y restricciones `CHECK` | `CatalogoApiTest`, `CajaApiTest` |
| 9 | Contraseñas nuevas sin longitud mínima | Medio | De 10 a 72 caracteres | `UsuariosApiTest` |
| 10 | Conexión por defecto como `root` sin contraseña | Alto | La app no arranca sin credenciales configuradas | `ConfigTest` |
| 11 | Las páginas HTML salían sin cabeceras de seguridad | Bajo | CSP, `nosniff` y `X-Frame-Options` también en archivos estáticos | E2E |

## Deuda técnica pagada

| Deuda | Solución |
|---|---|
| Dos sistemas mezclados, en inglés y en español, con esquemas incompatibles | Un solo sistema y un solo esquema |
| Dos formas de configurar (`DB_*` y `POLARIX_DB_*`); el `.env` no se leía | Solo `DB_*`, leído por `Config` |
| El CI fallaba al cargar el esquema y nunca corría PHPUnit | CI nuevo con pruebas, cobertura mínima y contenedor |
| Dinero calculado con decimales de punto flotante | Centavos enteros con `Dinero` |
| La fecha se tomaba en UTC: por la tarde ya era "mañana" | Hora de Aguascalientes en PHP, MySQL y navegador |
| La tabla `inventory` solo guardaba una fecha, uno a uno con producto | Columna `actualizado_en` en `productos` |
| Sin versiones fijas de dependencias | `composer.lock` |

## Deuda que queda

- No hay clases Entity: los repositorios devuelven arreglos.
- El rol proveedor puede entrar, pero no tiene módulos.
- Una venta confirmada no se puede cancelar desde el sistema.
- El JavaScript no tiene pruebas automáticas; el 90% de cobertura se mide sobre el PHP de `src/`.
- Con `CONFIAR_PROXY=1` la IP sale de `X-Forwarded-For`, que un atacante puede falsear. El bloqueo por cuenta no depende de ella.
- No hay respaldos automáticos de la base.
