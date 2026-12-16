# Polarix

Sistema de ventas e inventario para una paletería. Backend en PHP 8.2+ (PDO), MySQL 8 y una interfaz en HTML, CSS y JavaScript sin frameworks.

| Módulo | Empleado | Gerente |
|---|:-:|:-:|
| Registrar venta, calcular cambio | sí | sí |
| Contar y consultar clientes atendidos | sí | sí |
| Inventario y productos | | sí |
| Proveedores y reabastecimiento | | sí |
| Corte de caja e historial de ventas | | sí |
| Usuarios y bitácora | | sí |

## Arrancar en tu computadora

### Con Docker

```bash
cp .env.example .env      # cambia DB_PASS
docker compose up --build
```

Abre http://localhost:8000

### Con XAMPP o MySQL local

1. Crea las bases y un usuario (en phpMyAdmin o en la consola de MySQL):
   ```sql
   CREATE DATABASE polarix CHARACTER SET utf8mb4;
   CREATE DATABASE polarix_test CHARACTER SET utf8mb4;
   CREATE USER 'polarix'@'localhost' IDENTIFIED BY 'cambia-esta-clave';
   GRANT ALL ON polarix.* TO 'polarix'@'localhost';
   GRANT ALL ON polarix_test.* TO 'polarix'@'localhost';
   ```
2. Copia `.env.example` como `.env` y pon tus datos (el XAMPP del equipo usa el puerto 3307).
3. Prepara la base: `php bin/instalar.php --demo`
4. Arranca: `php -S localhost:8000 -t public public/index.php`

Si ya tenías la base de la Fase 2, aplica antes `database/migraciones/001_fase2_a_final.sql`.

### Cuentas de demostración (solo desarrollo)

| Rol | Correo | Contraseña |
|---|---|---|
| Gerente | gerente@polarix.test | Gerente#2026 |
| Empleado | empleado@polarix.test | Empleado#2026 |
| Proveedor | proveedor@polarix.test | Proveedor#2026 |

## Pruebas

```bash
composer install
composer test         # unitarias y de integración, usan la base polarix_test
composer cobertura    # además exige al menos 90% (necesita PCOV o Xdebug)
POLARIX_URL=http://localhost:8000 php tests/E2E/flujo.php
```

Las pruebas borran los datos de `polarix_test`, nunca los de `polarix`.

## Arquitectura

![Arquitectura](docs/img/arquitectura.png)

| Capa | Carpeta | Responsabilidad |
|---|---|---|
| Presentación | `public/` | Páginas, estilos, JavaScript y `index.php` como entrada única |
| Aplicación | `src/Aplicacion.php`, `src/Http` | Rutas, sesión, CSRF, roles y errores |
| Controladores | `src/Controllers` | Reciben la petición y devuelven datos, sin reglas |
| Servicios | `src/Services` | Reglas del negocio y transacciones |
| Repositorios | `src/Repositories` | Único lugar con SQL |

## Documentación

- [Metas y estado](docs/metas.md)
- [Vulnerabilidades y deuda técnica](docs/seguridad_y_deuda.md)
- [Pruebas](docs/pruebas.md)
- [Modelo de datos](docs/modelo_datos.md)
- [API](docs/api.md)
- [Subir al repositorio y desplegar](docs/despliegue.md)
- [Historias de usuario](docs/historias-usuario.md)
