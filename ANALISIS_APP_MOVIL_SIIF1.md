# ANALISIS DETALLADO: RELACION DE SIIF1 CON LA APP MOVIL

## Como la aplicacion web se conecta y comunica con una aplicacion movil

---

## INDICE

1. [Resumen ejecutivo](#1-resumen-ejecutivo)
2. [Como funciona la comunicacion web-movil](#2-como-funciona-la-comunicacion-web-movil)
3. [El sistema de autenticacion API (Login movil)](#3-el-sistema-de-autenticacion-api)
4. [Todas las rutas API (endpoints para la app movil)](#4-todas-las-rutas-api)
5. [Controladores API detallados](#5-controladores-api-detallados)
6. [El modelo de dispositivos moviles](#6-el-modelo-de-dispositivos-moviles)
7. [El controlador especifico para movil](#7-el-controlador-especifico-para-movil)
8. [GPS y coordenadas desde el movil](#8-gps-y-coordenadas-desde-el-movil)
9. [Sistema de notificaciones](#9-sistema-de-notificaciones)
10. [Configuracion de puertos y red](#10-configuracion-de-puertos-y-red)
11. [CORS (permisos de conexion cruzada)](#11-cors-permisos-de-conexion-cruzada)
12. [Broadcasting / Tiempo real](#12-broadcasting-tiempo-real)
13. [Middleware de seguridad API](#13-middleware-de-seguridad-api)
14. [Los Resources (formato de respuesta)](#14-los-resources-formato-de-respuesta)
15. [Funcionalidades habilitadas vs deshabilitadas](#15-funcionalidades-habilitadas-vs-deshabilitadas)
16. [Mapa completo de archivos relacionados](#16-mapa-completo-de-archivos-relacionados)

---

## 1. RESUMEN EJECUTIVO

La aplicacion web SIIF1 **SI tiene una API REST** disenada para que una aplicacion movil se conecte. La comunicacion funciona asi:

```
[App Movil]  <------ Internet ------>  [Servidor SIIF1 (Puerto 8000)]
                                              |
                                         [API REST]
                                         /api/login
                                         /api/actividad/...
                                         /api/orden/...
                                         /api/agenda/...
                                         /api/clientes/...
                                         /api/producto/...
                                         /api/notificacion/...
                                              |
                                       [Base de Datos MySQL (Puerto 3306)]
```

**En resumen**:
- La app movil se comunica con el servidor a traves de **peticiones HTTP** (como un navegador, pero automatizado)
- Usa **tokens de seguridad** (como llaves digitales) para identificar al usuario
- Todas las peticiones van al prefijo `/api/` seguido de la accion deseada
- El servidor responde en formato **JSON** (un formato de datos que las apps entienden)
- El servidor escucha en el **puerto 8000**
- La base de datos esta en el **puerto 3306**

---

## 2. COMO FUNCIONA LA COMUNICACION WEB-MOVIL

### El concepto basico:

Imagina que la app movil es un "cliente" que va a un "restaurante" (el servidor). El proceso es:

1. **El cliente se identifica** (Login): La app envia usuario y contrasena, el servidor devuelve un "ticket VIP" (token)
2. **El cliente hace pedidos** (Peticiones API): Cada vez que la app necesita datos, envia una peticion con su ticket VIP
3. **El restaurante responde** (Respuesta JSON): El servidor verifica el ticket, busca los datos y los devuelve en formato JSON

### El flujo tecnico completo:

```
PASO 1: LOGIN
App Movil --> POST /api/login {username: "juan", password: "123"} --> Servidor
Servidor --> Verifica credenciales --> Genera token
Servidor --> {token: "abc123...", username: "juan", nombre: "Juan Perez", idRFV: "12345"} --> App Movil

PASO 2: USAR LA API
App Movil --> GET /api/agenda/citas [Header: Authorization: Bearer abc123...] --> Servidor
Servidor --> Verifica token --> Busca citas del usuario --> Devuelve datos
Servidor --> {citas: [{cliente: "Dr. Martinez", fecha: "2024-01-15", hora: "10:00"}]} --> App Movil

PASO 3: CERRAR SESION
App Movil --> GET /api/logout [Header: Authorization: Bearer abc123...] --> Servidor
Servidor --> Revoca el token --> {data: "deslogueado"} --> App Movil
```

---

## 3. EL SISTEMA DE AUTENTICACION API

### Archivo principal: `app/Http/Controllers/Auth/LoginAPIController.php`

Este es el archivo MAS IMPORTANTE para la conexion con la app movil. Es la "puerta de entrada".

```
Ubicacion: app/Http/Controllers/Auth/LoginAPIController.php
Lineas: 117
Ruta: POST /api/login (sin autenticacion)
       GET /api/logout (con autenticacion)
```

### Que hace exactamente:

#### Funcion `login()` (lineas 24-84):

1. **Recibe** usuario y contrasena desde la app movil
2. **Valida** que ambos campos esten presentes (si falta alguno, devuelve error 400)
3. **Busca** al usuario en la tabla `t_personas` por su `username`
4. **Si no lo encuentra**: devuelve error 401 "Invalid credentials"
5. **Verifica la contrasena** usando Hash de Bcrypt (encriptacion segura)
6. **Si la contrasena es incorrecta**: devuelve error 401 "Invalid credentials"
7. **Si todo es correcto**:
   - Revoca cualquier token anterior del usuario (por seguridad)
   - Genera un nuevo token usando Laravel Passport: `$user->createToken($user->username)->accessToken`
   - Guarda el token en el campo `remember_token` de la tabla `t_personas`
   - Devuelve al movil:
     ```json
     {
       "token": "eyJ0eXAiOiJKV1QiLCJhbGci...(token largo)",
       "username": "juan_rfv",
       "nombre": "Juan Carlos Perez",
       "idRFV": "12345"
     }
     ```

#### Funcion `logout()` (lineas 86-104):

1. **Obtiene** al usuario autenticado
2. **Si no hay usuario**: devuelve null con codigo 204 (no content)
3. **Si hay usuario**:
   - Revoca el token actual: `$user->token()->revoke()`
   - Limpia el `remember_token` en la base de datos
   - Devuelve: `{"data": "deslogueado"}`

### Sistema de verificacion de tokens:

Hay DOS sistemas que verifican los tokens (uno es respaldo del otro):

#### Sistema 1: Laravel Passport (configurado en `config/auth.php`)
```
Archivo: config/auth.php (lineas 44-47)
Guard 'api' usa driver 'passport' con proveedor 'users' (modelo TPersona)
```

#### Sistema 2: Verificacion personalizada en `AuthServiceProvider.php`
```
Archivo: app/Providers/AuthServiceProvider.php (lineas 30-88)
```

Este sistema personalizado hace lo siguiente:
1. Extrae el token del header `Authorization` (formato: `Bearer <token>`)
2. Quita la palabra "Bearer " del inicio
3. Busca en la tabla `t_personas` un registro donde `remember_token` coincida con el token
4. Si encuentra un usuario, lo autentica; si no, la peticion se rechaza

**Esto es crucial porque significa que**: La app movil DEBE enviar en CADA peticion el header:
```
Authorization: Bearer <el_token_que_recibio_al_hacer_login>
```

---

## 4. TODAS LAS RUTAS API (ENDPOINTS PARA LA APP MOVIL)

### Archivo: `routes/api.php`

Todas estas rutas tienen el prefijo `/api/` automaticamente (definido en `app/Providers/RouteServiceProvider.php`, linea 68).

### Ruta publica (sin necesidad de token):

| Metodo | URL completa | Controlador | Que hace |
|--------|-------------|-------------|----------|
| POST | `/api/login` | `Auth\LoginAPIController@login` | Inicia sesion y devuelve token |

### Rutas protegidas (necesitan token Bearer):

#### Grupo: Logout
| Metodo | URL | Controlador | Que hace |
|--------|-----|-------------|----------|
| GET | `/api/logout` | `Auth\LoginAPIController@logout` | Cierra sesion y revoca token |

#### Grupo: Actividades (`/api/actividades/`)
| Metodo | URL | Controlador | Que hace |
|--------|-----|-------------|----------|
| GET | `/api/actividades/consult` | `API\Actividades\TipoActividadesController@show` | Lista todos los tipos de actividades disponibles |

#### Grupo: Incidentes
| Metodo | URL | Controlador | Que hace |
|--------|-----|-------------|----------|
| GET | `/api/incidente` | `Admin\Incidencia\incidenciacontroller@index` | Lista todos los tipos de incidentes |

#### Grupo: Ordenes (`/api/orden/`)
| Metodo | URL | Controlador | Que hace |
|--------|-----|-------------|----------|
| POST | `/api/orden/create` | `API\Ordenes\OrdenController@crear` | Crea un nuevo pedido con productos y mayoristas |
| POST | `/api/orden/consult` | `API\Ordenes\OrdenController@index_json` | Lista los ultimos 10 pedidos del usuario |
| POST | `/api/orden/productos` | `API\Ordenes\OrdenController@show` | Muestra detalle de productos de un pedido |

#### Grupo: Agenda (`/api/agenda/`)
| Metodo | URL | Controlador | Que hace |
|--------|-----|-------------|----------|
| GET | `/api/agenda/clientes` | `API\Agenda\PlanificadorController@mostrarDisponible` | Lista clientes disponibles para agendar |
| POST | `/api/agenda/crear` | `API\Agenda\PlanificadorController@create` | Crea una nueva cita con un cliente |
| GET | `/api/agenda/consultar` | `API\Agenda\PlanificadorController@index` | Lista todas las citas agendadas |
| GET | `/api/agenda/citas` | `API\Agenda\PlanificadorController@citasPendientes` | Lista citas pendientes con detalle por cliente |
| POST | `/api/agenda/update` | `API\Agenda\PlanificadorController@update` | Actualiza una cita existente |
| POST | `/api/agenda/delete` | `API\Agenda\PlanificadorController@delele` | Elimina una cita |
| POST | `/api/agenda/` | `API\Agenda\PlanificadorController@index` | (Igual que consultar pero por POST) |

#### Grupo: Actividad (`/api/actividad/`)
| Metodo | URL | Controlador | Que hace |
|--------|-----|-------------|----------|
| POST | `/api/actividad/add` | `API\Actividades\ReporteController@store` | Registra actividad desde una cita agendada |
| POST | `/api/actividad/add_new` | `API\Actividades\ReporteController@new` | Registra actividad nueva (sin cita previa) |
| POST | `/api/actividad/` | `API\Actividades\ActividadController@index` | Lista ultimas 10 actividades del usuario |
| POST | `/api/actividad/firma` | `API\Actividades\ActividadController@saveFirma` | Sube la firma digital del cliente (imagen) |
| POST | `/api/actividad/detalle` | `API\Actividades\ActividadController@detalleReporte` | Muestra detalle completo de una actividad |
| POST | `/api/actividad/reporte` | `API\Actividades\ActividadController@consultaReporte` | Consulta avanzada de reportes con filtros |

#### Grupo: Producto (`/api/producto/`)
| Metodo | URL | Controlador | Que hace |
|--------|-----|-------------|----------|
| POST | `/api/producto/consult` | `API\Producto\ProductoController@index` | Lista todos los productos disponibles |
| POST | `/api/producto/` | `API\Producto\ProductoController@index` | (Igual que consult) |
| POST | `/api/producto/crear` | `API\Producto\ProductoController@create` | Crea un nuevo producto |
| POST | `/api/producto/modificar` | `API\Producto\ProductoController@update` | Modifica un producto existente |

#### Grupo: Clientes y Personas
| Metodo | URL | Controlador | Que hace |
|--------|-----|-------------|----------|
| POST | `/api/info/cliente` | `API\Persona\ClienteController@show` | Muestra info de un cliente especifico |
| GET | `/api/representantes` | `API\Persona\RepresentastesController@index` | Lista todos los representantes RFV |
| GET | `/api/mayoristas` | `API\Persona\MayoristaController@index` | Lista todos los mayoristas/distribuidores |

#### Grupo: Clientes (`/api/clientes/`)
| Metodo | URL | Controlador | Que hace |
|--------|-----|-------------|----------|
| POST | `/api/clientes/` | `API\Persona\ClienteController@index` | Lista clientes del representante |
| POST | `/api/clientes/materiales` | `API\Persona\ClienteController@get_materiales` | Lista materiales/productos de un cliente |
| POST | `/api/clientes/count` | `API\Persona\ClienteController@muestracount` | Cuenta muestras de los clientes |
| POST | `/api/clientes/searchbyid` | `API\Persona\ClienteController@SearchByID` | Busca un cliente por su ID |
| POST | `/api/clientes/searchbyname` | `API\Persona\ClienteController@SearchByName` | Busca clientes por nombre |

#### Grupo: Notificaciones (`/api/notificacion/`)
| Metodo | URL | Controlador | Que hace |
|--------|-----|-------------|----------|
| POST | `/api/notificacion/` | `API\Notificaciones\NotificacionController@index` | Lista notificaciones del usuario |
| POST | `/api/notificacion/add` | `API\Notificaciones\NotificacionController@store` | Crea una nueva notificacion |
| POST | `/api/notificacion/update` | `API\Notificaciones\NotificacionController@update` | Actualiza una notificacion |
| POST | `/api/notificacion/delete` | `API\Notificaciones\NotificacionController@delete` | Elimina una notificacion |
| POST | `/api/notificacion/notice` | `API\Notificaciones\NotificacionController@notificar` | Marca notificacion como vista/procesada |

#### Rutas de Monitor (SIN autenticacion):
| Metodo | URL | Controlador | Que hace |
|--------|-----|-------------|----------|
| POST | `/api/Admin/Monitor/Persona` | `Admin\Persona\PersonaController@exportExcel` | Exporta personas a Excel |
| POST | `/api/Admin/Monitor/LoadPersona` | `Admin\Persona\PersonaController@LoadExcel` | Importa personas desde Excel |

**TOTAL: 48 endpoints API para la app movil**

---

## 5. CONTROLADORES API DETALLADOS

### 5.1 LoginAPIController (Autenticacion movil)
```
Archivo: app/Http/Controllers/Auth/LoginAPIController.php
Lineas: 117
```

**Metodos**:
- `login(Request)` - Autentica usuario y genera token OAuth2
- `logout()` - Revoca token y cierra sesion
- `profileUser(Request)` - Devuelve perfil del usuario (busca por idrfv)

**Datos que envia al movil al hacer login**:
```json
{
  "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9...",
  "username": "juan_rfv",
  "nombre": "Juan Carlos Perez Martinez",
  "idRFV": "V12345678"
}
```

---

### 5.2 ActividadController (Actividades de campo)
```
Archivo: app/Http/Controllers/API/Actividades/ActividadController.php
Lineas: 410
```

**Metodos**:
- `index()` - Lista ultimas 10 actividades del RFV logueado
- `show(Request)` - Detalle de actividad por cliente y fecha
- `saveFirma(Request)` - Recibe y guarda la firma digital del cliente como imagen binaria
- `loadFirma(Request)` - Carga una firma guardada (devuelve en base64)
- `detalleReporte(Request)` - Detalle completo de un reporte con datos del cliente, actividad y muestras entregadas
- `consultaReporte(Request)` - Consulta avanzada con filtros: fecha, actividad, zona, ruta, especialidad, ranking, RFV, incidente

**Datos GPS que recibe del movil**:
- `coordenadas_l` (latitud) - ej: "10.4806"
- `coordenadas_a` (longitud) - ej: "-66.9036"

---

### 5.3 ReporteController (Crear reportes de visita)
```
Archivo: app/Http/Controllers/API/Actividades/ReporteController.php
Lineas: 210
```

**Metodos**:
- `new(Request)` - Crea un reporte NUEVO (visita no planificada). Recibe:
  - `tipo`: tipo de actividad (numerico)
  - `idcliente`: ID del cliente visitado
  - `incidentes`: tipo de incidente
  - `muestras[]`: array de productos entregados con cantidades
  - `lat`, `long`: coordenadas GPS
  - `firma`: firma digital del cliente
  - `comentario`: observaciones
  - `fecha`: fecha de la actividad (opcional, si no se envia usa la fecha actual)

  Al crear un reporte nuevo, TAMBIEN crea automaticamente una entrada en la agenda (`TPlanificadore`) con estado "completado" (idestatus=2)

- `store(Request)` - Crea reporte desde una cita AGENDADA. Ademas de los datos anteriores, recibe:
  - `idagenda`: ID de la cita que se esta completando
  - `RFV`: ID del representante

  Marca la cita como completada (idestatus=2) y descuenta muestras del inventario

---

### 5.4 PlanificadorController (Agenda de visitas)
```
Archivo: app/Http/Controllers/API/Agenda/PlanificadorController.php
Lineas: 255
```

**Metodos**:
- `citasPendientes()` - Para cada cliente del RFV, muestra sus citas temporales pendientes
- `index()` - Si eres RFV: muestra TUS citas; Si eres SUP: muestra citas de tus subordinados
- `create(Request)` - Crea una cita definitiva. Recibe: cliente, fecha, hora, comentarios. Verifica que no exista duplicado
- `TMP(Request)` - Crea una cita TEMPORAL (pendiente de aprobacion). Diferente segun rol: RFV usa sus propios datos, SUP puede asignar a un RFV
- `tmpdelete(Request)` - Elimina una cita temporal
- `update(Request)` - Actualiza una cita (fecha, hora, cliente, observacion)
- `delete(Request)` - "Elimina" una cita (cambia idestatus a 0, no la borra fisicamente)
- `mostrarDisponible()` - Si eres RFV: muestra TUS clientes; Si no: muestra TODOS los clientes
- `rfvs()` - Lista los RFV supervisados por el usuario actual

---

### 5.5 OrdenController (Pedidos)
```
Archivo: app/Http/Controllers/API/Ordenes/OrdenController.php
Lineas: 348
```

**Metodos**:
- `index_json()` - Lista ultimos 10 pedidos del usuario como JSON
- `show(Request)` - Detalle completo de un pedido especifico
- `crear(Request)` - Crea un nuevo pedido. Recibe:
  - `productos[]`: array de productos con id, precio, cantidad, nombre, unidades, descuento
  - `RFV`: ID del representante
  - `costo`: costo total
  - `impuesto`: porcentaje de impuesto
  - `mayoristas[]`: array de mayoristas con id, nombre, descuento
  - `cliente`: ID del cliente que solicita
  - `lat`, `lon`: coordenadas GPS
  - `cantidad`: total de unidades
  - `comentario`: comentarios del pedido
  - `fecha`: fecha (opcional)

  Crea la orden y relaciona productos y mayoristas en sus respectivas tablas pivote.

- `consultaOrden(Request)` - Consulta avanzada de ordenes con filtros multiples
- `FilterEstatus(Request)` - Filtra ordenes por estado (registrada, en proceso, etc.)
- `destroy(Request)` - Anula un pedido (no lo borra, cambia su estado a "Anulada")

---

### 5.6 ClienteController (Gestion de clientes)
```
Archivo: app/Http/Controllers/API/Persona/ClienteController.php
Lineas: 127
```

**Metodos**:
- `index()` - Si eres RFV: lista TUS clientes; Si eres SUP: lista TODOS los clientes
- `search(Request)` - Busqueda de clientes por texto (usa Full-Text Search de MySQL)
- `show(Request)` - Muestra info basica de un cliente
- `SearchByID(Request)` - Busca un cliente por su ID exacto
- `SearchByName(Request)` - Busca clientes por nombre
- `get_materiales(Request)` - Lista que productos/muestras tiene asignado un cliente
- `muestracount()` - Cuenta total de muestras de los clientes del RFV

---

### 5.7 ProductoController (Productos)
```
Archivo: app/Http/Controllers/API/Producto/ProductoController.php
Lineas: 128
```

**Metodos**:
- `index()` - Lista todos los productos activos (excluye muestras "MUES")
- `create(Request)` - Crea un nuevo producto con todos sus datos
- `update(Request)` - Modifica cantidad, precio o descuento de un producto
- `destroy(Request)` - Desactiva un producto (cambia estatus a 0)

---

### 5.8 NotificacionController (Notificaciones)
```
Archivo: app/Http/Controllers/API/Notificaciones/NotificacionController.php
Lineas: 182
```

**Metodos**:
- `index()` - Lista notificaciones del usuario (las suyas y las de su fabricante)
- `store(Request)` - Crea una nueva notificacion (requiere descripcion)
- `notificar(Request)` - Marca una notificacion como procesada
- `update(Request)` - Actualiza la descripcion de una notificacion
- `delete(Request)` - "Elimina" una notificacion (cambia idestatus a 0)

---

### 5.9 Otros controladores API menores

#### RepresentastesController
```
Archivo: app/Http/Controllers/API/Persona/RepresentastesController.php
```
- `index()` - Lista todos los representantes de ventas (grupo "RFV") con su ID y nombre

#### MayoristaController
```
Archivo: app/Http/Controllers/API/Persona/MayoristaController.php
```
- `index()` - Lista todos los mayoristas/distribuidores

#### TipoActividadesController
```
Archivo: app/Http/Controllers/API/Actividades/TipoActividadesController.php
```
- `show()` - Lista todos los tipos de actividades disponibles

---

## 6. EL MODELO DE DISPOSITIVOS MOVILES

### Archivo: `app/modelos/TTokenDispositivousuario.php`

Este modelo es una **prueba directa** de que el sistema fue disenado para conectarse con una app movil. Define una tabla que almacena la informacion del dispositivo movil de cada usuario.

```
Tabla: t_token_dispositivo_usuarios
Llave primaria: idtokendispositivoUsuario
```

**Campos de la tabla**:

| Campo | Tipo | Que guarda |
|-------|------|-----------|
| `idOperador` | string | Identificador del operador |
| `idtokendispositivoUsuario` | string | ID unico del registro |
| `idPersona` | string | ID del usuario dueno del dispositivo |
| `ididioma` | string | Idioma configurado en el dispositivo |
| `idmoneda` | string | Moneda del usuario |
| `deviceToken` | string | **Token del dispositivo** (usado para notificaciones push via Firebase/FCM) |
| `insignia` | string | Numero de insignia/badge (el numerito rojo en el icono de la app) |
| `tipo` | string | Tipo de dispositivo (ej: "android", "ios") |
| `modo` | string | Modo del dispositivo |
| `fechaHora` | datetime | Fecha/hora de registro |
| `idestatus` | string | Estado del registro (activo/inactivo) |

**Relaciones**:
- Pertenece a una `TPersona` (el usuario dueno del dispositivo)

**NOTA IMPORTANTE**: Este modelo tiene el namespace `App\modelos` en lugar de `RTR\modelos` como el resto de los modelos. Esto sugiere que fue creado en una version diferente del proyecto o importado de otro lugar. Actualmente **no se usa activamente** en ningun controlador - la tabla existe para almacenar tokens de dispositivos para notificaciones push, pero **no hay controlador que lo gestione** activamente.

---

## 7. EL CONTROLADOR ESPECIFICO PARA MOVIL

### Archivo: `app/Http/Controllers/PlanificadorMovil/ControladorPlanificador.php`

Este controlador tiene el nombre mas explicito: **PlanificadorMovil**. Es un controlador disenado ESPECIFICAMENTE para la app movil.

```
Namespace: RTR\Http\Controllers\PlanificadorMovil
Lineas: 173
```

**Metodos**:

#### `store(Request)` (lineas 40-80)
Crea una nueva cita en la agenda. Recibe:
- `rfv`: ID del representante
- `cliente`: ID del cliente
- `fecha`: fecha de la visita
- `hora`: hora de la visita
- `brick`: ruta del brick
- `comentarios`/`descripcion`: observaciones

#### `mostrarVisitas(Request)` (lineas 88-95)
Lista todas las citas agendadas por un representante especifico.

#### `mostrarDisponible(Request)` (lineas 104-116)
Muestra los clientes disponibles de un RFV con:
- Nombre del cliente
- Horario de atencion (horaMin, horaMax)
- Dias de la semana en que esta disponible

#### `citaReporte(Request)` (lineas 126-136)
Muestra las citas organizadas por cada cliente, con sus detalles.

#### `update(Request, $id)` (lineas 145-153)
Actualiza una cita agendada existente.

#### `destroy(Request, $id)` (lineas 155-162)
Elimina una cita (soft delete, cambia idestatus a 0).

**NOTA**: Este controlador **NO tiene rutas definidas** en `routes/api.php`. Esto significa que o bien:
- Se usaba en una version anterior y fue reemplazado por `PlanificadorController` en la carpeta `API/Agenda/`
- Las rutas se perdieron o se comentaron
- Se planificaba usar pero nunca se conecto

El reemplazo activo es `API\Agenda\PlanificadorController` que SI tiene rutas activas.

---

## 8. GPS Y COORDENADAS DESDE EL MOVIL

### Como funciona:

La app movil envia las coordenadas GPS del representante al servidor cada vez que:
- Registra una actividad/visita
- Crea un pedido

### Donde se guardan:

#### En la tabla de actividades (`t_actividades_representante`):
```
ReporteController.php linea 77-78:
  'coordenadas_l' => $request->lat,   // Latitud
  'coordenadas_a' => $request->long,  // Longitud
```

#### En la tabla de ordenes (`t_ordenes`):
```
OrdenController.php linea 160-161:
  'coordenadas_l' => $request->lat,  // Latitud
  'coordenadas_a' => $request->lon,  // Longitud
```

### Como se visualizan:

La pagina web usa la libreria **Leaflet** (mapas) para mostrar las ubicaciones donde se realizaron actividades.

```
Archivo: app/Http/Controllers/Web/ConsultReporteController.php
Metodo: obtenerCoordenadas() (lineas 48-71)
```

Este metodo:
1. Recibe filtros: ID del RFV, fecha desde, fecha hasta
2. Consulta la tabla `t_actividades_representante`
3. Convierte las coordenadas a formato decimal (DECIMAL(10,7))
4. Devuelve: cliente, fecha, observaciones, nombre del cliente, especialidad, tipo de actividad, latitud y longitud
5. La web las muestra en un mapa interactivo

### Archivos de marcadores para el mapa:
```
public/marker/          <-- Iconos de marcadores para Leaflet
```

---

## 9. SISTEMA DE NOTIFICACIONES

### Notificaciones en base de datos:
```
Archivo: app/Http/Controllers/API/Notificaciones/NotificacionController.php
Modelo: app/modelos/TNotificacion.php
Tabla: t_notificaciones
```

Las notificaciones actualmente se guardan **solo en la base de datos** (no se envian push).

### Notificaciones push (PREPARADO pero NO ACTIVO):
```
Modelo: app/modelos/TTokenDispositivousuario.php
Tabla: t_token_dispositivo_usuarios
```

Existe la infraestructura para notificaciones push (el modelo guarda `deviceToken` que seria el token de Firebase/FCM), pero **NO hay codigo que envie notificaciones push** activamente. El sistema:
- Guarda los tokens de dispositivos (la tabla existe)
- Tiene el modelo definido
- PERO no tiene integracion con Firebase, FCM, OneSignal ni ningun otro servicio de push

### Notificacion Laravel:
```
Archivo: app/Notifications/rtrNotification.php
Canal: ['database']
```

Solo usa el canal `database` (guarda en la tabla de notificaciones de Laravel), no usa canales como `fcm`, `broadcast`, `mail` o `slack`.

---

## 10. CONFIGURACION DE PUERTOS Y RED

### Puerto de la aplicacion web/API: **8000**

```
Archivo: compose.yml (linea 10)
ports: "8000:8000"

Archivo: entrypoint.sh (linea 50)
php artisan serve --host=0.0.0.0 --port=8000
```

- El servidor escucha en el puerto **8000**
- El `--host=0.0.0.0` significa que acepta conexiones desde CUALQUIER IP (no solo localhost)
- Esto es necesario para que la app movil pueda conectarse

### Puerto de la base de datos: **3306**

```
Archivo: compose.yml (linea 24)
ports: 3306:3306
```

- La base de datos MySQL esta en el puerto estandar **3306**
- Esta expuesta externamente (lo cual en produccion deberia estar restringido)

### URL base para la API:

La app movil debe apuntar a:
```
http://<IP_DEL_SERVIDOR>:8000/api/
```

Ejemplo: `http://192.168.1.100:8000/api/login`

---

## 11. CORS (PERMISOS DE CONEXION CRUZADA)

### Que es CORS?

CORS (Cross-Origin Resource Sharing) es un mecanismo de seguridad de los navegadores. Cuando una app movil (o pagina web en otro dominio) intenta conectarse a un servidor, el servidor debe "dar permiso" explicitamente.

### Estado actual: **DESHABILITADO / COMENTADO**

```
Archivo: app/Http/Middleware/header.php
```

El codigo CORS esta **completamente comentado**:
```php
/*   if($request->isMethod('options'))
     {
         return response("")
             ->header('Access-Control-Allow-Origin', '*')
             ->header('Access-Control-Allow-Methods', 'POST,GET,OPTIONS,PUT,DELETE')
             ->header('Access-Control-Allow-Headers', 'Content-Type,X-XSRF-TOKEN,Authorization,X-Auth-Token,x-requested-with,X-CSRF-Token')
             ->header('Accept', 'aplication/json,application/octet-stream; charset=utf-8,multipart/form-data');
     }*/
```

**Esto significa que**:
- Las apps moviles nativas (Android/iOS) **NO necesitan CORS** para funcionar (CORS es una restriccion del navegador, no de apps nativas)
- Si se quisiera conectar desde una app web en otro dominio, habria que descomentar este codigo
- El hecho de que este comentado sugiere que la app movil es **nativa** (no una app web/PWA)

---

## 12. BROADCASTING / TIEMPO REAL

### Estado actual: **CONFIGURADO pero DESHABILITADO**

```
Archivo: config/broadcasting.php
Driver por defecto: null (segun .env.example: BROADCAST_DRIVER=null)
```

El sistema tiene soporte para:
- **Pusher** (servicio de WebSockets)
- **Redis** (para broadcasting local)
- **Log** (solo para debug)

```
Archivo: routes/channels.php
Canal definido: 'App.User.{id}' (canal privado por usuario)
```

**NOTA**: Broadcasting esta **desactivado** (driver = null). Si se activara, podria enviar notificaciones en tiempo real a la app movil via WebSockets.

---

## 13. MIDDLEWARE DE SEGURIDAD API

### Archivo: `app/Http/Kernel.php`

El grupo de middleware `api` incluye:

```php
'api' => [
    'throttle:60,1',   // Limite: 60 peticiones por minuto
    'bindings',         // Resolucion de rutas
],
```

**Throttle (limitacion de velocidad)**:
- Maximo 60 peticiones por minuto por IP/usuario
- Si se excede, devuelve error HTTP 429 "Too Many Requests"

### Middleware especifico para API autenticada:

Cada ruta API que usa `auth:api` pasa por:
1. **Authenticate**: Verifica que el token Bearer sea valido
2. Si no es valido, devuelve error 401 "Unauthenticated"

### Middleware adicional: AuthRTRMiddleware
```
Archivo: app/Http/Middleware/AuthRTRMiddleware.php
```
Middleware adicional que extrae y valida tokens Bearer. Parece ser un respaldo del sistema de autenticacion principal.

---

## 14. LOS RESOURCES (FORMATO DE RESPUESTA)

Los "Resources" son clases que transforman los datos de la base de datos al formato JSON que recibe la app movil. Hay **44+ Resources**.

### Directorio: `app/Http/Resources/`

Principales Resources para la API movil:

| Resource | Que datos formatea |
|----------|-------------------|
| `ActividadesRecurso.php` | Actividades del representante |
| `actividadResource.php` | Detalle de una actividad |
| `CitaRecurso.php` | Citas agendadas |
| `PoragendarRecurso.php` | Citas temporales por agendar |
| `OrdenRecurso.php` | Pedidos |
| `OrdenCollectionRecurso.php` | Coleccion de pedidos |
| `OrdenDetalle.php` | Detalle completo de un pedido |
| `ProductoRecurso.php` | Productos |
| `NotificacionRecurso.php` | Notificaciones |
| `MayoristaRecurso.php` | Mayoristas |
| `ReporteRecurso.php` | Reportes |
| `TipoActividadRecurso.php` | Tipos de actividades |
| `clienteResource.php` | Datos de clientes |
| `personaResource.php` | Datos de personas |
| `representanteResource.php` | Datos de representantes |
| `muestraResource.php` | Muestras medicas |

Estos Resources controlan exactamente QUE datos se envian al movil y en QUE formato, evitando enviar datos sensibles como contrasenas.

---

## 15. FUNCIONALIDADES HABILITADAS VS DESHABILITADAS

### HABILITADO y FUNCIONANDO:
- API REST completa con 48 endpoints
- Autenticacion OAuth2 con Passport (tokens Bearer)
- Registro de actividades con GPS
- Gestion de agenda/citas
- Creacion de pedidos
- Consulta de clientes, productos, representantes
- Firma digital del cliente
- Notificaciones en base de datos
- Throttling (limite de peticiones)

### PREPARADO pero NO ACTIVO:
- Notificaciones push (tabla de tokens existe pero no hay servicio de envio)
- Broadcasting / WebSockets (configurado pero driver en null)
- CORS (codigo existe pero esta comentado)
- HTTPS forzado (codigo existe pero esta comentado)
- Controlador PlanificadorMovil (existe pero no tiene rutas asignadas)

### NO EXISTE en el codigo:
- Integracion con Firebase/FCM
- Integracion con OneSignal
- Versionado de API (/v1/, /v2/)
- Documentacion de API (Swagger/OpenAPI)
- Rate limiting avanzado por usuario
- Refresh tokens (una vez expira el token, hay que hacer login de nuevo)

---

## 16. MAPA COMPLETO DE ARCHIVOS RELACIONADOS CON LA APP MOVIL

### Archivos CRITICOS (la app movil NO funciona sin estos):

```
routes/api.php                                                  --> Define TODAS las URLs de la API
app/Http/Controllers/Auth/LoginAPIController.php                --> Login/Logout para el movil
app/Providers/AuthServiceProvider.php                           --> Verifica tokens de la API
app/Providers/RouteServiceProvider.php                          --> Registra las rutas API con prefijo /api
config/auth.php                                                 --> Configura guard 'api' con Passport
app/Http/Kernel.php                                             --> Define middleware del grupo 'api'
app/modelos/TPersona.php                                        --> Modelo de usuario (usa HasApiTokens)
```

### Archivos de CONTROLADORES API (procesan las peticiones del movil):

```
app/Http/Controllers/API/Actividades/ActividadController.php     --> Actividades de campo
app/Http/Controllers/API/Actividades/ReporteController.php       --> Crear reportes de visita
app/Http/Controllers/API/Actividades/TipoActividadesController.php --> Tipos de actividades
app/Http/Controllers/API/Agenda/PlanificadorController.php       --> Agenda de visitas
app/Http/Controllers/API/Agenda/AgendaController.php             --> Agenda alternativa
app/Http/Controllers/API/Ordenes/OrdenController.php             --> Pedidos
app/Http/Controllers/API/Ordenes/FacturarController.php          --> Facturacion
app/Http/Controllers/API/Persona/ClienteController.php           --> Gestion de clientes
app/Http/Controllers/API/Persona/RepresentastesController.php    --> Lista de representantes
app/Http/Controllers/API/Persona/MayoristaController.php         --> Lista de mayoristas
app/Http/Controllers/API/Producto/ProductoController.php         --> Productos
app/Http/Controllers/API/Notificaciones/NotificacionController.php --> Notificaciones
app/Http/Controllers/API/Roles/RolesController.php               --> Roles
app/Http/Controllers/API/Estadistico/EstadisticaController.php   --> Estadisticas
```

### Archivos de MODELOS usados por la API:

```
app/modelos/TPersona.php                    --> Personas (usuario central)
app/modelos/TActividadesRepresentante.php   --> Actividades registradas
app/modelos/TPlanificadore.php              --> Citas agendadas
app/modelos/TTmpPlanificadore.php           --> Citas temporales
app/modelos/TOrdene.php                     --> Pedidos
app/modelos/TItemOrdene.php                 --> Detalle de pedidos
app/modelos/TProducto.php                   --> Productos
app/modelos/TNotificacion.php               --> Notificaciones
app/modelos/TTipoActividade.php             --> Tipos de actividad
app/modelos/TTipoIncidente.php              --> Tipos de incidentes
app/modelos/TPerfile.php                    --> Perfiles de usuario
app/modelos/TGrupopersona.php               --> Grupos de personas
app/modelos/TDiasVisita.php                 --> Dias disponibles
app/modelos/THorario.php                    --> Horarios
app/modelos/TBrickRuta.php                  --> Rutas/bricks
app/modelos/TZona.php                       --> Zonas
app/modelos/TEstatusOrdene.php              --> Estados de ordenes
app/modelos/TTokenDispositivousuario.php    --> Tokens de dispositivos moviles
```

### Archivos de RESOURCES (formateo de respuestas JSON):

```
app/Http/Resources/ActividadesRecurso.php
app/Http/Resources/actividadResource.php
app/Http/Resources/CitaRecurso.php
app/Http/Resources/PoragendarRecurso.php
app/Http/Resources/OrdenRecurso.php
app/Http/Resources/OrdenCollectionRecurso.php
app/Http/Resources/OrdenDetalle.php
app/Http/Resources/OrdenRecursoConciliar.php
app/Http/Resources/ProductoRecurso.php
app/Http/Resources/NotificacionRecurso.php
app/Http/Resources/MayoristaRecurso.php
app/Http/Resources/ReporteRecurso.php
app/Http/Resources/TipoActividadRecurso.php
app/Http/Resources/clienteResource.php
app/Http/Resources/personaResource.php
app/Http/Resources/representanteResource.php
```

### Archivos de MIDDLEWARE:

```
app/Http/Middleware/header.php              --> CORS (comentado)
app/Http/Middleware/AuthRTRMiddleware.php    --> Auth alternativa para API
app/Http/Middleware/https_force.php         --> HTTPS (comentado)
```

### Archivos de SCOPES (filtros automaticos):

```
app/Scopes/OperadorFabricante.php           --> Filtra datos por empresa
app/Scopes/Fabricante.php                   --> Filtra solo por fabricante
app/Scopes/Operador.php                     --> Filtra solo por operador
```

### Archivo ESPECIFICO para movil:

```
app/Http/Controllers/PlanificadorMovil/ControladorPlanificador.php  --> Planificador exclusivo para movil (sin rutas activas)
```

### Archivos de CONFIGURACION relevantes:

```
config/auth.php                             --> Guard 'api' con Passport
config/broadcasting.php                     --> WebSockets (desactivado)
compose.yml                                 --> Puerto 8000 (app), Puerto 3306 (db)
entrypoint.sh                               --> Servidor en 0.0.0.0:8000
Dockerfile                                  --> Imagen PHP 7.4 + Apache
```

### Archivos de ESQUEMAS de datos (Commons/):

```
Commons/clientes_schema.json                --> Esquema de validacion de clientes
Commons/materiales_schema.json              --> Esquema de materiales
Commons/productos_schema.json               --> Esquema de productos
Commons/representantes_schema.json          --> Esquema de representantes
Commons/schema_source.csv                   --> Mapeo de esquemas
```

---

## CONCLUSION

La relacion entre la web SIIF1 y la app movil se basa en una **API REST** con **48 endpoints** protegidos por **tokens OAuth2 de Laravel Passport**. La app movil se comunica con el servidor en el **puerto 8000** enviando peticiones HTTP con un token Bearer en cada solicitud.

La API permite a la app movil hacer practicamente todo lo que un representante de ventas necesita en campo: iniciar sesion, ver su agenda, registrar visitas con GPS y firma digital, hacer pedidos, consultar clientes y productos, y gestionar notificaciones.

Hay infraestructura preparada para funcionalidades avanzadas como notificaciones push y WebSockets, pero estas no estan activas actualmente.

---

*Documento generado automaticamente por analisis de codigo del repositorio SIIF1 (siif-web)*
*Fecha: 2026-02-27*
