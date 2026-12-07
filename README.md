# Club Acerías

Prototipo web para un club de asociados: asociados, préstamos, pagos y actividades.
HTML + CSS + JavaScript en el navegador; PHP + MySQL en el servidor.

## Cómo abrirlo

1. Encender Apache y MySQL en Laragon (base de datos `club_acerias`).
2. Abrir `http://localhost/club_acerias/vista/login.html`.

Cuentas de prueba (tabla `asociados`): `laura.martinez@clubacerias.test` (admin), `andres.gomez@clubacerias.test` (asociado).

## Cómo viajan los datos

Todas las pantallas siguen el mismo camino:

```
vista/X.html            el usuario llena un formulario o pulsa un botón
   │
controladores/X.js      lee los campos y los envía con fetch() en formato JSON
   │                    (método GET = consultar, POST = crear, PUT = editar, DELETE = eliminar)
   ▼
modelo/gestionarX.php   1. revisa la sesión ($_SESSION)
   │                    2. lee el JSON con json_decode(file_get_contents('php://input'))
   │                    3. según el método llama a la clase del modelo
   ▼
modelo/X.php            clase con las consultas SQL (PDO) a MySQL
   │
   ▼
gestionarX.php          responde con echo json_encode([...])
   │
controladores/X.js      recibe la respuesta y actualiza la tabla o muestra el mensaje
```

## Archivos

| Pantalla | Controlador JS | API PHP | Clase (SQL) |
|---|---|---|---|
| `login.html` | `login.js` | `iniciarsesion.php` | `asociados.php` |
| `registro.html` | `asociados.js` | `guardarAsociado.php` | `asociados.php` |
| `dashboard.html` | `dashboard.js` | `cerrarsesion.php` | — |
| `asociados.html` (admin) | `listaAsociados.js` | `gestionarAsociados.php` | `asociados.php` |
| `prestamos.html` | `prestamos.js` | `gestionarPrestamos.php` | `prestamos.php`, `pagos.php` |
| `pagos.html` (asociado) | `pagos.js` | `gestionarPagos.php` | `pagos.php`, `prestamos.php` |
| `actividades.html` | `actividades.js` | `gestionarActividades.php`, `gestionarParticipacion.php` | `actividades.php` |

`config/conexion.php` abre la conexión a MySQL y la usan todas las clases.

## Reglas del club

- **Préstamos**: interés simple del 1% mensual. Total a pagar = valor + (valor × 1% × cuotas); cuota = total ÷ cuotas.
  Máximo 3 préstamos sin pagar y 80 millones por asociado. Estado: *Al día*, *En mora* (pagó menos cuotas de las que ya vencieron, una por mes) o *Pagado*.
- **Actividades**: el recaudo se reparte 50% para el club y 50% en partes iguales entre los participantes.
