# Diagramas de secuencia — Polarix

Los diagramas representan los dos flujos funcionales implementados en el proyecto.

## 1. Inicio de sesión

```mermaid
sequenceDiagram
    actor Usuario
    participant Interfaz as Interfaz web
    participant Login as API login.php
    participant Auth as AuthService
    participant DB as Base de datos
    Usuario->>Interfaz: Captura correo y contraseña
    Interfaz->>Login: POST /api/login.php
    Login->>Auth: login(email, password)
    Auth->>DB: Busca usuario activo por correo
    DB-->>Auth: Datos del usuario
    Auth->>Auth: Verifica contraseña hash
    alt Credenciales válidas
        Auth-->>Login: Usuario autenticado
        Login-->>Interfaz: 200 + datos del usuario
        Interfaz-->>Usuario: Muestra formulario de venta
    else Credenciales inválidas
        Auth-->>Login: Error de autenticación
        Login-->>Interfaz: 401 + mensaje de error
        Interfaz-->>Usuario: Muestra error
    end
```

## 2. Registro de venta y actualización de inventario

```mermaid
sequenceDiagram
    actor Empleado
    participant Interfaz as Interfaz web
    participant Sales as API sales.php
    participant Service as SaleService
    participant DB as Base de datos
    Empleado->>Interfaz: Selecciona producto, cantidad y pago
    Interfaz->>Sales: POST /api/sales.php
    Sales->>Sales: Verifica sesión activa
    Sales->>Service: register(user_id, items, payment)
    Service->>DB: Consulta productos y existencias
    DB-->>Service: Precios y stock disponibles
    Service->>Service: Calcula total, cambio y subtotales
    alt Stock suficiente y pago válido
        Service->>DB: Inserta venta y detalles
        Service->>DB: Disminuye el stock
        DB-->>Service: Transacción confirmada
        Service-->>Sales: Identificador de venta
        Sales-->>Interfaz: 201 + sale_id
        Interfaz-->>Empleado: Muestra venta registrada
    else Datos inválidos
        Service-->>Sales: Error de validación
        Sales-->>Interfaz: 422 + mensaje de error
        Interfaz-->>Empleado: Muestra error
    end
```
