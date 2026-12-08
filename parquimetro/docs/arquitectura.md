# Arquitectura y estructura del proyecto

## Propósito

El sistema busca registrar y consultar la operación de estacionamientos con parquímetros: quién es el cliente, qué vehículo utiliza, dónde estaciona, qué operador atiende el movimiento y cómo se registra el pago.

Este documento distingue entre lo que ya está implementado en el repositorio y una propuesta de cómo completar el sistema. La propuesta no representa reglas de negocio ya aprobadas.

## Estructura actual

```text
parquimetro/
├── app/
│   ├── Http/Controllers/  # Controladores de recurso; por ahora, vacíos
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
│   └── web.php            # Página inicial y rutas de gestión de operadores
├── storage/               # Archivos, caché y logs generados
└── tests/                 # Pruebas iniciales de Laravel
```

Las responsabilidades siguen la estructura MVC de Laravel:

1. Las rutas reciben una solicitud y la dirigen al controlador correspondiente.
2. Los controladores validan la entrada y coordinan la operación.
3. Los modelos Eloquent consultan o actualizan las tablas y expresan sus relaciones.
4. Las vistas Blade y/o los componentes Vue presentan la información.

La gestión de operadores es el primer flujo conectado: usa rutas web, un controlador, validación de servidor y una interfaz Vue. Los controladores de las demás entidades siguen vacíos; sus flujos todavía no están conectados.

La gestión todavía no requiere autenticación ni autorización. Está pensada para desarrollo local y no debe exponerse públicamente hasta implementar controles de acceso.

## Entidades y relaciones actuales

```text
Cliente 1 ── N Vehículo 1 ── N Estacionamiento 1 ── N Movimiento 1 ── N Pago

Sector 1 ── N Ubicación 1 ── N Parquímetro 1 ── N Movimiento

Operador 1 ── N Movimiento
```

Las relaciones corresponden a las claves foráneas actuales:

- `vehiculos.cliente_id` relaciona vehículos y clientes.
- `estacionamientos.vehiculo_id` relaciona estacionamientos y vehículos.
- `ubicaciones.sector_id` relaciona ubicaciones y sectores.
- `parquimetros.ubicacion_id` relaciona parquímetros y ubicaciones.
- `movimientos.estacionamiento_id`, `parquimetro_id` y `operador_id` identifican el espacio, el parquímetro y el operador de cada movimiento.
- `pagos.movimiento_id` relaciona pagos y movimientos.

Los nombres y campos describen el esquema actual. En particular, la tabla `estacionamientos` incluye `codigo_espacio`, cantidades y estado, y cada registro referencia un vehículo; conviene confirmar que este modelo representa correctamente el concepto de negocio antes de añadir más reglas.

Las claves foráneas están configuradas con eliminación en cascada. Por eso, borrar un registro padre puede borrar también datos dependientes y, siguiendo la cadena, movimientos y pagos. Antes de habilitar eliminaciones desde la aplicación, hay que decidir si el historial debe conservarse.

## Flujo funcional propuesto

Una primera versión podría funcionar así:

1. Administrar catálogos: sectores, ubicaciones, parquímetros y espacios de estacionamiento.
2. Registrar clientes y asociarles uno o más vehículos.
3. Al iniciar una estadía, el operador identifica el vehículo y el espacio, y crea un movimiento con la hora de ingreso, el operador y el parquímetro.
4. Al finalizar, registra la hora de salida y calcula la duración y el monto.
5. Registra el pago asociado al movimiento, su fecha, forma de pago y estado.
6. Permite consultar movimientos y pagos para responder preguntas operacionales y generar reportes.

La tarifa podría partir de la tarifa de la ubicación y aplicar el ajuste del sector, pero todavía deben definirse las reglas exactas: unidad de cobro, fracciones, redondeo, tolerancias, topes y moneda. No se debe asumir una fórmula hasta confirmar esos criterios.

## Pendiente antes de implementar los flujos

- Confirmar si un movimiento puede tener varios pagos o exactamente uno. El modelo actual permite varios.
- Definir si se debe conservar el historial cuando se elimina un cliente, vehículo u otro registro relacionado.
- Confirmar el significado y las reglas de `cantidad_disponible`, `cantidad_ocupada` y `estado`.
- Definir las reglas de tarifa y el tratamiento de una estadía todavía abierta (`hora_salida` es nullable).
- Acordar qué roles pueden administrar catálogos, registrar movimientos, anular pagos y consultar reportes.
- Diseñar las rutas y validar los datos de cada operación.
- Ampliar las pruebas para relaciones, límites de disponibilidad, cálculo de duración y pagos.

## Convenciones recomendadas

- Mantener las migraciones como fuente del esquema y hacer cambios posteriores con nuevas migraciones.
- Validar los datos de entrada antes de persistirlos.
- Calcular duración y monto en una única capa de negocio para evitar resultados distintos entre pantallas.
- Proteger los movimientos y pagos como historial operacional; evitar borrados en cascada si se requiere auditoría.
- Añadir pruebas al mismo tiempo que se implementa cada flujo.
