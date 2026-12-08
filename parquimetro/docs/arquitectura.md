# Arquitectura y estructura del proyecto

## Propósito

El sistema busca registrar y consultar la operación de estacionamientos con parquímetros: quién es el cliente, qué vehículo utiliza, dónde estaciona, qué operador atiende el movimiento y cómo se registra el pago.

Este documento distingue entre lo que ya está implementado en el repositorio y una propuesta de cómo completar el sistema. La propuesta no representa reglas de negocio ya aprobadas.

## Estructura actual

```text
parquimetro/
├── app/
│   ├── Http/Controllers/  # Controladores de operadores, clientes, vehículos, catálogos, movimientos y pagos
│   ├── Models/            # Modelos Eloquent y relaciones
│   └── Providers/
├── bootstrap/             # Inicio y configuración del framework
├── config/                # Configuración de Laravel
├── database/
│   ├── factories/         # Datos de prueba
│   ├── migrations/        # Esquema de tablas
│   └── seeders/           # Carga inicial de datos
├── public/                # Punto de entrada y archivos públicos
├── resources/
│   ├── css/
│   ├── js/                # Vue y entrada de Vite
│   └── views/             # Vistas Blade
├── routes/
│   ├── console.php
│   └── web.php            # Páginas y rutas de las funciones implementadas
├── storage/               # Archivos, caché y logs generados
└── tests/                 # Pruebas iniciales de Laravel
```

Las responsabilidades siguen la estructura MVC de Laravel:

1. Las rutas reciben una solicitud y la dirigen al controlador correspondiente.
2. Los controladores validan la entrada y coordinan la operación.
3. Los modelos Eloquent consultan o actualizan las tablas y expresan sus relaciones.
4. Las vistas Blade y/o los componentes Vue presentan la información.

La gestión de operadores, clientes, vehículos y catálogos de estacionamientos está conectada mediante rutas web, controladores, validación de servidor y una interfaz Vue. Los movimientos permiten registrar ingresos y salidas, y los pagos registran el total de movimientos cerrados. El dashboard resume la ocupación y la recaudación por fecha y sector. El historial permite consultar movimientos con filtros y exportarlos a CSV. Los informes agrupan la recaudación pagada por operador, sector o ubicación.

La gestión todavía no requiere autenticación ni autorización. Está pensada para desarrollo local y no debe exponerse públicamente hasta implementar controles de acceso.

## Entidades y relaciones actuales

```text
Cliente 1 ── N Vehículo
Vehículo 1 ── N Movimiento
Ubicación 1 ── N Espacio de estacionamiento 1 ── N Movimiento 1 ── 0..1 Pago

Sector 1 ── N Ubicación 1 ── N Parquímetro 1 ── N Movimiento

Operador 1 ── N Movimiento
```

Las relaciones corresponden a las claves foráneas actuales:

- `vehiculos.cliente_id` relaciona vehículos y clientes.
- `ubicaciones.sector_id` relaciona ubicaciones y sectores.
- `parquimetros.ubicacion_id` relaciona parquímetros y ubicaciones.
- `estacionamientos.ubicacion_id` relaciona cada espacio individual con su ubicación.
- `movimientos.estacionamiento_id`, `vehiculo_id`, `parquimetro_id` y `operador_id` identifican el espacio, vehículo, parquímetro y operador de cada movimiento.
- `pagos.movimiento_id` relaciona un pago completo con un movimiento cerrado; se permite como máximo un pago por movimiento.

Las claves foráneas están configuradas con eliminación en cascada. Por eso, borrar un registro padre puede borrar también datos dependientes y, siguiendo la cadena, movimientos y pagos. Antes de habilitar eliminaciones desde la aplicación, hay que decidir si el historial debe conservarse.

## Flujo funcional propuesto

Una primera versión podría funcionar así:

1. Administrar catálogos: sectores, ubicaciones, parquímetros y espacios de estacionamiento.
2. Registrar clientes y asociarles uno o más vehículos.
3. Al iniciar una estadía, el operador identifica el vehículo y el espacio, y crea un movimiento con la fecha y hora de ingreso, el operador y el parquímetro. El sistema guarda la tarifa por minuto vigente de la ubicación, ajustada por el signo y monto adicional del sector.
4. Al finalizar, registra la fecha y hora de salida. El sistema calcula los minutos completos transcurridos y multiplica por la tarifa guardada al inicio, sin redondear minutos incompletos al alza. El espacio queda libre.
5. Después del cierre, registra un pago completo asociado al movimiento, con su fecha y forma de pago. Si todavía no hay un pago asociado, el movimiento aparece como pendiente de pago.
6. Permite consultar movimientos y pagos para responder preguntas operacionales y generar reportes.

La tarifa se configura como datos de ubicación y sector; los valores de ejemplo no están hardcodeados. Una tarifa ajustada negativa se rechaza. No se descuentan minutos gratis.

## Pendiente antes de implementar los flujos

- El modelo actual admite un pago completo por movimiento cerrado.
- Definir si se debe conservar el historial cuando se elimina un cliente, vehículo u otro registro relacionado.
- Confirmar si existen topes de cobro o reglas especiales por horario.
- Acordar qué roles pueden administrar catálogos, registrar movimientos, anular pagos y consultar reportes.
- Diseñar las rutas y validar los datos de cada operación.
- Ampliar las pruebas para relaciones, límites de disponibilidad, cálculo de duración y reportes.

## Convenciones recomendadas

- Mantener las migraciones como fuente del esquema y hacer cambios posteriores con nuevas migraciones.
- Validar los datos de entrada antes de persistirlos.
- Calcular duración y monto en una única capa de negocio para evitar resultados distintos entre pantallas.
- Proteger los movimientos y pagos como historial operacional; evitar borrados en cascada si se requiere auditoría.
- Añadir pruebas al mismo tiempo que se implementa cada flujo.
