# Arquitectura del sistema

## Propósito y alcance

El sistema registra la operación de estacionamientos con parquímetros: clientes, vehículos, espacios, operadores, movimientos y pagos. También ofrece consultas de ocupación, historial e informes de recaudación.

Este documento describe el comportamiento implementado. Las mejoras visuales del módulo Maestros y la preparación para producción siguen pendientes.

## Estructura

```text
parquimetro/
├── app/
│   ├── Http/Controllers/  # Validación y coordinación de solicitudes
│   ├── Models/            # Modelos Eloquent y relaciones
│   └── Providers/
├── bootstrap/             # Inicio y configuración del framework
├── config/                # Configuración de Laravel
├── database/
│   ├── factories/
│   ├── migrations/        # Esquema y claves foráneas
│   └── seeders/           # Datos ficticios de demostración
├── public/                # Punto de entrada y archivos públicos
├── resources/
│   ├── css/
│   ├── js/                # Componentes Vue y entrada de Vite
│   └── views/             # Vistas Blade
├── routes/
│   └── web.php            # Páginas y operaciones autenticadas
├── storage/               # Archivos, caché y logs
└── tests/                 # Pruebas unitarias y de integración
```

La aplicación sigue la estructura MVC de Laravel. Las rutas dirigen las solicitudes a los controladores, que validan la entrada y coordinan las operaciones. Eloquent representa las entidades y sus relaciones. Las vistas Blade cargan la interfaz Vue.

## Entidades y relaciones

```text
Cliente 1 ── N Vehículo
Vehículo 1 ── N Movimiento
Operador 1 ── N Movimiento
Sector 1 ── N Ubicación
Ubicación 1 ── N Parquímetro
Ubicación 1 ── N Espacio de estacionamiento
Espacio 1 ── N Movimiento
Movimiento 1 ── 0..1 Pago
```

Relaciones principales:

- `vehiculos.cliente_id`: cliente del vehículo.
- `ubicaciones.sector_id`: sector de la ubicación.
- `parquimetros.ubicacion_id`: ubicación del parquímetro.
- `estacionamientos.ubicacion_id`: ubicación del espacio.
- `movimientos.estacionamiento_id`, `vehiculo_id`, `parquimetro_id` y `operador_id`: espacio, vehículo, parquímetro y operador del movimiento.
- `pagos.movimiento_id`: pago asociado a un movimiento; la base de datos impide más de un pago por movimiento.

## Flujos de negocio

### Ingreso

La interfaz de Movimientos permite registrar un ingreso para un vehículo, un espacio disponible, un parquímetro de la misma ubicación y un operador activo. El sistema guarda la tarifa por minuto vigente y marca el espacio como ocupado. No permite abrir dos movimientos simultáneos para el mismo espacio.

### Cierre y pago

El movimiento se cierra al pagar desde la interfaz de Pagos. En una transacción, el servidor:

1. Verifica que el movimiento no tenga ya un pago y que su tarifa sea válida.
2. Calcula el tiempo transcurrido en minutos completos, sin redondear minutos parciales al alza.
3. Guarda la hora de salida, la duración y el monto calculado.
4. Libera el espacio y crea un pago completo asociado a ese movimiento.

Si la operación falla, la transacción evita dejar el movimiento cerrado sin el pago correspondiente. Los medios aceptados son efectivo, débito y crédito. Los movimientos ya cerrados y sin pago pueden pagarse sin recalcular el cierre.

### Consultas

- El dashboard resume ocupación y pagos por fecha y sector.
- El historial filtra movimientos por fechas, patente, sector, ubicación y operador y permite exportar los resultados a CSV.
- Los informes consideran pagos pagados y agrupan por operador, sector o ubicación. El filtro cambia según la agrupación seleccionada; también admiten rangos de fecha y exportación CSV.

## Validación y seguridad

- La entrada se valida en el backend antes de persistirse. Las reglas visuales de Vue son una ayuda y no sustituyen esa validación.
- Las páginas y operaciones de negocio están protegidas por autenticación de sesión. El inicio de sesión limita intentos; no hay registro público.
- Las cuentas se crean con `php artisan app:create-user`; el seeder no crea usuarios ni contraseñas predeterminadas.
- El proyecto no implementa permisos por rol. Para producción se requiere configurar HTTPS, cookies y sesiones seguras, respaldos y políticas de acceso.

## Alcance y trabajo pendiente

- La funcionalidad de catálogos está implementada, pero la mejora visual general de Maestros se deja para una etapa posterior.
- En Informes puede mostrarse un mensaje visual de fecha inválida aunque las fechas estén seleccionadas; debe corregirse.
- Antes del uso con datos reales se deben completar pruebas de aceptación y medidas de despliegue.
