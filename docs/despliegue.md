# Subir al repositorio y desplegar

## 1. Subir al repositorio del equipo

Dentro de su copia de `Polarix`, en una rama nueva. Primero se quita lo que ya no se usa y después se copia el contenido de esta carpeta encima:

```bash
git switch -c fase-final
git rm -r --ignore-unmatch src config tests database public .github/workflows '*.rar' '*~'
# copia aquí TODO el contenido de la carpeta Polarix entregada, incluidos los archivos que empiezan con punto
git add .
git status          # revisa que NO aparezca .env
git commit -m "Fase final: sistema unificado, pruebas, CI/CD y despliegue"
git push -u origin fase-final
```

Abran el pull request. En **Actions** deben quedar en verde los trabajos de revisión, pruebas y contenedor. Después fusionen a `main`.

## 2. Base de datos en TiDB Cloud

1. Creen una instancia **Starter** compatible con MySQL en tidbcloud.com.
2. En el editor SQL ejecuten `CREATE DATABASE polarix;`
3. En **Connect** elijan conexión pública y copien host, puerto, usuario (con su prefijo) y contraseña.

TiDB es compatible con MySQL, pero no es MySQL. Este proyecto se probó con MySQL 8.0; hagan el flujo del paso 4 antes de presentar. Si usan otro proveedor de MySQL, solo cambian las variables `DB_*`.

## 3. Aplicación en Render

1. En render.com: **New > Blueprint** y elijan el repositorio. Render lee `render.yaml`.
2. Escriban los valores que pide: `DB_HOST`, `DB_USER`, `DB_PASS`, `ADMIN_EMAIL` y `ADMIN_PASSWORD` (mínimo 10 caracteres, que no sea una de las claves de demostración).
3. Si el puerto que les dio TiDB no es 4000, cambien `DB_PORT`.

La primera vez se crean las tablas, un catálogo de ejemplo y la cuenta del gerente. Las cuentas de demostración no se crean en producción porque su contraseña es pública.

## 4. Comprobar

- `https://su-app.onrender.com/api/salud` debe responder `{"estado":"ok"}`.
- Entren como gerente, creen un empleado, registren una venta y hagan un corte.

## Cómo funciona el CI/CD

![CI/CD](img/cicd.png)

Render publica `main` solo cuando todos los trabajos del CI terminan bien. Para volver a una versión anterior: **Render > Deploys > Rollback**, o `git revert` del cambio.

## Antes de presentar

El plan gratuito de Render duerme la aplicación tras 15 minutos sin visitas y tarda cerca de un minuto en despertar. Ábranla unos minutos antes. Lleven también `docker compose up` listo por si falla el internet.

## Si algo falla

| Síntoma | Revisen |
|---|---|
| "No se pudo preparar la base de datos" en los registros | `DB_HOST`, `DB_USER` con prefijo, `DB_PASS` y que exista la base `polarix` |
| "La contraseña debe tener entre 10 y 72 caracteres" | `ADMIN_PASSWORD` |
| Entra y regresa al inicio de sesión | `CONFIAR_PROXY` debe valer 1 en Render |
