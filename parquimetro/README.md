# Sistema de gestión de parquímetros

Aplicación web para administrar operadores, clientes, vehículos, estacionamientos, movimientos y pagos. Permite consultar la ocupación diaria, revisar el historial y analizar la recaudación.

## Alcance actual

| Módulo | Funcionalidad |
| --- | --- |
| Acceso | Inicio y cierre de sesión; las páginas y operaciones requieren autenticación. No hay registro público. |
| Operadores | Listar, crear, editar e inactivar o reactivar operadores. |
| Clientes y vehículos | Mantener clientes y asociarles vehículos. |
| Maestros | Mantener sectores, ubicaciones, parquímetros y espacios de estacionamiento. La lógica está disponible; la mejora visual general de este módulo queda pendiente. |
| Movimientos | Registrar el ingreso de un vehículo y ocupar el espacio seleccionado. |
| Pagos | Al pagar un movimiento abierto, calcular el total, cerrar el movimiento, liberar el espacio y registrar su pago. La operación se realiza de forma transaccional. |
| Dashboard | Consultar ocupación y recaudación por fecha y sector. |
| Historial | Filtrar movimientos por fecha, patente, sector, ubicación y operador; exportar los resultados a CSV. |
| Informes | Agrupar pagos por operador, sector o ubicación, filtrar por fechas y por la dimensión elegida, y exportar a CSV. |

## Reglas principales

- Un espacio ocupado no puede recibir otro movimiento abierto.
- La tarifa aplicada se guarda al ingresar y no cambia si después se modifica la tarifa de la ubicación o el ajuste del sector.
- Al pagar un movimiento abierto, el sistema calcula los minutos completos transcurridos y no redondea fracciones al alza.
- El movimiento se cierra y el espacio se libera al registrar el pago. Si falla el pago, el movimiento permanece abierto.
- Cada movimiento admite como máximo un pago completo. Los medios de pago son efectivo, débito y crédito.
- Los informes consideran pagos con estado `pagado`.
- Las validaciones del servidor son obligatorias; las validaciones de Vue ayudan al usuario, pero no reemplazan las del backend.

## Tecnologías

- PHP 8.3 o superior y Laravel 13.
- SQLite como base de datos local predeterminada.
- Vue 3 y Vite para la interfaz.
- Composer y Node.js/npm para administrar dependencias.

## Requisitos previos

Instala PHP con las extensiones requeridas por Laravel, Composer y Node.js/npm. El repositorio incluye `composer.lock` y `package-lock.json` para instalar las dependencias fijadas por el proyecto.

## Instalación en Windows

Ejecuta los comandos desde la carpeta `parquimetro`:

```powershell
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
if (-not (Test-Path database\database.sqlite)) {
    New-Item -ItemType File -Path database\database.sqlite | Out-Null
}
php artisan key:generate
php artisan migrate
php artisan db:seed
npm install
```

`php artisan key:generate` se ejecuta al preparar el entorno por primera vez. Si el proyecto ya tiene un `.env` configurado, conserva su `APP_KEY`.

El seeder carga datos ficticios: dos operadores, dos sectores, dos ubicaciones, parquímetros y espacios, un cliente con tres vehículos, seis movimientos cerrados con un pago independiente cada uno y un movimiento abierto. No crea cuentas de acceso. Es repetible para la misma fecha; como los movimientos de ejemplo usan la fecha actual, una ejecución en otro día puede agregar nuevos movimientos de demostración.

### Crear una cuenta de acceso

Las cuentas se crean manualmente desde la consola:

```powershell
php artisan app:create-user
```

El comando solicita los datos necesarios de forma interactiva. No hay usuario ni contraseña predeterminados en el seeder.

### Iniciar la aplicación

Abre dos terminales desde la carpeta `parquimetro`.

Terminal 1:

```powershell
php artisan serve
```

Terminal 2:

```powershell
npm run dev
```

La aplicación queda disponible en `http://localhost:8000`. La base de datos SQLite predeterminada está en `database\database.sqlite`; también se puede abrir desde DBeaver como una conexión SQLite.

> No subas `.env` ni `database\database.sqlite` al repositorio. `.env.example` contiene la configuración de referencia.

## Pruebas y compilación

Ejecuta las pruebas backend:

```powershell
php artisan test
```

Comprueba el estilo PHP:

```powershell
vendor\bin\pint --test
```

Compila los recursos frontend:

```powershell
npm run build
```

Las pruebas cubren autenticación, operadores, clientes, vehículos, catálogos, movimientos, pagos, seeders e informes de recaudación.

## Seguridad y despliegue

- Las rutas de la aplicación requieren una sesión autenticada. El inicio de sesión limita los intentos fallidos.
- No existe registro público ni se crean credenciales predeterminadas.
- Antes de desplegar, configura HTTPS, cookies y sesiones seguras, protege los secretos del entorno y define respaldos de la base de datos.
- El sistema aún no incorpora permisos por rol. No lo expongas en producción sin definir y revisar quién puede acceder a cada operación.

## Pendientes conocidos

- Mejorar la presentación general del módulo Maestros, pendiente para una etapa posterior.
- Corregir el mensaje visual de validación de fechas que puede aparecer en Informes aunque las fechas estén seleccionadas.
- Realizar pruebas de aceptación y configurar las medidas de despliegue antes de usarlo con datos reales.

Consulta [la guía de arquitectura](docs/arquitectura.md) para conocer las relaciones y responsabilidades de los componentes.
