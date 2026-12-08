# Parquímetro

Aplicación para administrar clientes, vehículos, espacios de estacionamiento, parquímetros, operadores, movimientos de estacionamiento y pagos.

El proyecto está en etapa inicial: el primer flujo funcional es la gestión de operadores. El resto de los controladores y procesos de negocio todavía está en desarrollo.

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
- Los modelos contienen campos asignables y relaciones Eloquent.
- Los controladores de las otras entidades siguen como esqueletos.
- El resto de los flujos del sistema aún no está implementado.
- No hay autenticación ni autorización; úsalo solo en desarrollo local, no lo expongas públicamente.
- La vista Vue es una demostración inicial, no una interfaz de administración.

Consulta [la guía de arquitectura](docs/arquitectura.md) para ver la estructura, las relaciones y una propuesta de flujo funcional.

## Pruebas

```powershell
php artisan test
```

Hay pruebas para cargar la gestión de operadores, crear, editar e inactivar operadores, y rechazar RUT duplicados. A medida que se implementen más flujos, se debe agregar cobertura para disponibilidad, tarifas, movimientos y pagos.
