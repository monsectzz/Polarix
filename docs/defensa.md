# Guía para la defensa

Todos deben poder contestar cualquier pregunta: abran el archivo que se indica y léanlo antes.

## Demostración (5 minutos)

1. Entrar como empleado: solo ve Vender y Clientes.
2. Vender 2 de fresa y 1 de mango pagando con $100. Cambio: $52. Contar el cliente.
3. Intentar una venta con pago insuficiente: la rechaza.
4. Entrar como gerente: Resumen muestra qué falta reabastecer.
5. Pedir 25 paletas de zarzamora y recibirlas: sube la existencia.
6. Hacer el corte con menos dinero del esperado: muestra el faltante.
7. Bitácora: quedó registrado todo lo anterior.
8. GitHub Actions en verde con el porcentaje de cobertura.

## Preguntas probables

**¿Qué pasa si dos cajas venden la última paleta al mismo tiempo?**
`SELECT … FOR UPDATE` bloquea el producto hasta terminar la venta; la segunda espera y ve el stock ya actualizado. Se prueba con cinco procesos reales. `src/Services/VentaService.php`

**¿Por qué el dinero se maneja en centavos?**
Los decimales de punto flotante acumulan errores: 0.1 + 0.2 no da exactamente 0.3. `src/Dinero.php`

**¿Cómo evitan la inyección SQL y el XSS?**
Consultas preparadas reales para SQL. En la interfaz solo `textContent`, más una política CSP. `src/Database.php`, `public/js/panel.js`

**¿Qué es CSRF y cómo lo evitan?**
Que otro sitio use tu sesión para mandar peticiones. Se exige un token secreto, la cookie es SameSite y solo se acepta JSON. `src/Aplicacion.php`

**¿El 90% de cobertura significa que no hay errores?**
No. Significa que las pruebas ejecutan esas líneas. Por eso también quitamos protecciones a propósito y vimos que las pruebas fallaran.

**¿Qué no cubren sus pruebas?**
El JavaScript no tiene pruebas automáticas. La cobertura se mide sobre el PHP de `src/`.

**¿Por qué cambió el diagrama entidad-relación?**
La tabla de inventario solo guardaba una fecha, uno a uno con producto, así que pasó a ser una columna. Se agregó la bitácora y cada venta guarda su corte.

**¿Qué pasa con una venta hecha después del corte?**
Entra en el corte siguiente; ninguna queda sin cuadrar. `src/Services/CorteService.php`

**¿Por qué un monolito y no microservicios?**
Es una paletería: una sola base permite que la venta y el stock cambien en la misma transacción, con menos que operar.

**¿Dónde están las contraseñas?**
Las de usuarios, como hash bcrypt. Las de la base, en variables de entorno; nunca en el código.

**¿Qué mejorarían?**
Cancelar ventas con autorización, módulo para proveedores, respaldos automáticos y pruebas del JavaScript.
