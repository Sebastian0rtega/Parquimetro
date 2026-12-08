# Parquímetro

Aplicación para administrar clientes, vehículos, espacios de estacionamiento, parquímetros, operadores, movimientos de estacionamiento y pagos.

El proyecto está en etapa inicial: ya permite gestionar operadores, clientes, vehículos y los catálogos de sectores, ubicaciones, parquímetros y espacios de estacionamiento. También permite iniciar y cerrar movimientos, y registrar un pago completo para un movimiento cerrado. Los informes y el dashboard siguen en desarrollo.

## Tecnologías

- PHP 8.3 o superior y Laravel 13.
- SQLite como base de datos local predeterminada.
- Vue 3 y Vite para la interfaz.
- Composer y Node.js/npm para dependencias.

## Preparar el entorno en Windows

Ejecuta estos comandos desde la carpeta `parquimetro`:

```powershell
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
if (-not (Test-Path database\database.sqlite)) {
    New-Item -ItemType File -Path database\database.sqlite | Out-Null
}
php artisan key:generate
php artisan migrate
php artisan app:create-user
npm install
```

Inicia la aplicación y Vite en terminales separadas:

```powershell
php artisan serve
```

```powershell
npm run dev
```

La aplicación queda disponible en `http://localhost:8000`. La base SQLite está en `database\database.sqlite` y se puede abrir desde DBeaver como una conexión SQLite.

> No subas `.env` ni `database\database.sqlite` al repositorio. `.env.example` contiene la configuración de referencia.

## Estado actual

- Las migraciones y claves foráneas definen las entidades del dominio.
- La gestión de operadores permite listar, crear, editar e inactivar/reactivar operadores.
- La gestión de clientes y vehículos permite crear, listar, editar e inactivar/reactivar registros.
- La gestión de maestros permite mantener sectores, ubicaciones, parquímetros y espacios; los registros se inactivan en vez de borrarse.
- El registro de movimientos ocupa un espacio al ingresar y lo libera al cerrar; calcula el monto con la tarifa por minuto guardada al iniciar.
- Los pagos se registran después del cierre, por el monto completo calculado, con forma de pago en efectivo, débito o crédito.
- El dashboard diario resume espacios ocupados/libres y recaudación por fecha y sector.
- El historial permite filtrar movimientos por fecha, patente, sector, ubicación y operador, y exportarlos a CSV.
- Los informes de recaudación agrupan pagos por operador, sector o ubicación y permiten exportarlos a CSV.
- Los modelos contienen campos asignables y relaciones Eloquent.
- El acceso a las pantallas y endpoints de la aplicación requiere iniciar sesión. No hay registro público; crea cada cuenta desde la consola con `php artisan app:create-user`.
- El login usa sesiones de Laravel y limita los intentos fallidos. Usa HTTPS y configura correctamente cookies y sesiones antes de desplegar la aplicación.
- La vista Vue es una demostración inicial, no una interfaz de administración.

Consulta [la guía de arquitectura](docs/arquitectura.md) para ver la estructura, las relaciones y una propuesta de flujo funcional.

## Pruebas

```powershell
php artisan test
```

Hay pruebas para operadores, clientes, vehículos, catálogos, movimientos y pagos. A medida que se implementen más flujos, se debe agregar cobertura para informes.
