# Club Acerías (adso-login)

Prototipo web para un club de asociados: registro de asociados, préstamos, actividades y pagos.
Front-end en HTML, CSS y JavaScript; los datos se guardan en MySQL con PHP (PDO).

## Cómo abrirlo

1. Copiar el proyecto en `C:\laragon\www\club_acerias` y encender Apache y MySQL en Laragon (base `club_acerias`).
2. Abrir `http://localhost/club_acerias/vista/login.html`.

Si ya había una sesión abierta antes de esta versión, hay que cerrar sesión y volver a entrar: el login ahora guarda también el `idAsociado`.

## Cuentas de prueba

Están en la tabla `asociados`. La contraseña es la que se puso al registrarlas; el admin puede cambiarla desde **Asociados → editar**.

| Email | Rol |
|---|---|
| laura.martinez@clubacerias.test | admin |
| andres.gomez@clubacerias.test | asociado |
| sofia.rincon@clubacerias.test | asociado |
| camilo.torres@clubacerias.test | asociado |

## Pantallas

| Archivo | Rol | Descripción |
|---|---|---|
| `vista/login.html` | todos | Inicio de sesión |
| `vista/registro.html` | todos | Registro de asociados |
| `vista/dashboard.html` | todos | Panel principal (las tarjetas dependen del rol) |
| `vista/asociados.html` | admin | CRUD de asociados con búsqueda por cédula, género y ciudad (no se elimina a quien tiene préstamos ni a uno mismo) |
| `vista/prestamos.html` | ambos | Admin: CRUD de préstamos (máximo 3 activos y 80 millones por asociado; solo se editan o eliminan los que no tienen pagos) con búsqueda por cédula y fechas. Ambos: ver los pagos de cada préstamo |
| `vista/actividades.html` | ambos | Admin: crear, editar y eliminar. Ambos: participar o retirarse, ver el reparto (50% club, 50% entre participantes) y buscar por nombre, municipio y año |
| `vista/pagos.html` | asociado | Elegir un préstamo de la tabla y registrarle un abono (efectivo, transferencia o PSE) |

## Préstamos

- Tasa de interés fija del **1% mensual**, con interés simple:
  - Total a pagar = valor + (valor × 1% × número de cuotas).
  - Cuota = total ÷ número de cuotas.
- Estados:
  - **Al día**: lo pagado alcanza para las cuotas vencidas.
  - **En mora**: lo pagado es menor que las cuotas vencidas (vence una cuota por cada mes desde la fecha del préstamo).
  - **Pagado**: saldo en 0.

## Estructura

```
vista/          pantallas
controladores/  JS de cada pantalla (cada uno llama a su modelo/gestionarX.php con fetch)
assets/css/     estilos.css (login y registro) y panel.css (páginas con Bootstrap)
config/         conexion.php
modelo/         clases con las consultas (actividades.php, prestamos.php, pagos.php, asociados.php)
                y APIs que validan sesión y rol (gestionarActividades.php, gestionarPrestamos.php,
                gestionarPagos.php, gestionarAsociados.php, gestionarParticipacion.php); asociado.php y
                guardarAsociado.php para el registro; iniciarsesion.php y cerrarsesion.php para la sesión
.htaccess       pide al navegador revisar si hay versión nueva de HTML, JS y CSS (evita ver páginas viejas)
```

## Pendiente

- Vista de pagos para el administrador.
