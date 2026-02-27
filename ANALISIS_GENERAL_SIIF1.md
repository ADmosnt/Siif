# ANALISIS COMPLETO DEL SISTEMA SIIF1 (siif-web)

## Explicado paso a paso para personas sin conocimiento tecnico en programacion

---

## INDICE

1. [Que es SIIF?](#1-que-es-siif)
2. [Como esta organizado el proyecto?](#2-como-esta-organizado-el-proyecto)
3. [Con que tecnologias fue construido?](#3-con-que-tecnologias-fue-construido)
4. [Como se ejecuta la aplicacion?](#4-como-se-ejecuta-la-aplicacion)
5. [La Base de Datos](#5-la-base-de-datos)
6. [Como funciona la seguridad y autenticacion?](#6-como-funciona-la-seguridad-y-autenticacion)
7. [Los Modulos funcionales de la aplicacion](#7-los-modulos-funcionales-de-la-aplicacion)
8. [La interfaz visual (lo que ve el usuario)](#8-la-interfaz-visual)
9. [Los Roles de usuario](#9-los-roles-de-usuario)
10. [Flujo completo de uso](#10-flujo-completo-de-uso)
11. [Listado completo de archivos importantes](#11-listado-completo-de-archivos-importantes)

---

## 1. QUE ES SIIF?

SIIF (Sistema Integrado de Informacion Farmaceutica - segun el contexto del codigo) es una **aplicacion web de gestion empresarial** disenada especificamente para el **sector farmaceutico**. Su proposito principal es:

- **Gestionar representantes de ventas** (llamados "RFV" - Representantes de Fuerza de Ventas) que visitan clientes (medicos, farmacias, etc.)
- **Controlar productos farmaceuticos** (medicamentos, muestras medicas)
- **Manejar pedidos y facturacion** entre fabricantes, mayoristas y clientes
- **Planificar agendas de visitas** a clientes
- **Generar reportes de actividades** de los representantes
- **Administrar multiples empresas** (es multiempresarial, un solo "Operador" puede manejar varios "Fabricantes")

Piensa en SIIF como un **programa de oficina digital** donde una empresa farmaceutica puede:
- Saber que hace cada uno de sus vendedores en el campo
- Controlar que productos tienen y cuales entregan como muestras
- Hacer pedidos a mayoristas (distribuidores grandes)
- Ver reportes y estadisticas de ventas
- Administrar toda su informacion de clientes, productos y empleados

---

## 2. COMO ESTA ORGANIZADO EL PROYECTO?

Imagina el proyecto como un edificio con varios pisos. Cada piso (carpeta) tiene una funcion especifica:

```
Siif/                          <-- La carpeta principal (el edificio completo)
|
|-- app/                       <-- El "cerebro" de la aplicacion (toda la logica)
|   |-- modelos/               <-- Las "plantillas" de datos (85+ archivos)
|   |-- Http/
|   |   |-- Controllers/       <-- Los "encargados" que procesan peticiones (146 archivos)
|   |   |   |-- API/           <-- Encargados para la app movil
|   |   |   |-- Admin/         <-- Encargados para la administracion
|   |   |   |-- Auth/          <-- Encargados para el inicio de sesion
|   |   |   |-- Web/           <-- Encargados para la pagina web
|   |   |-- Middleware/        <-- Los "guardias de seguridad" (10 archivos)
|   |   |-- Resources/        <-- "Traductores" de datos (44 archivos)
|   |-- Providers/             <-- "Servicios basicos" que arrancan la app
|   |-- Scopes/                <-- "Filtros automaticos" de datos
|   |-- Traits/                <-- "Habilidades compartidas" entre partes
|   |-- Events/                <-- "Alarmas" que se disparan cuando algo pasa
|   |-- ExcelExport/           <-- "Generadores" de archivos Excel
|   |-- Filterimport/          <-- "Lectores" de archivos Excel importados
|
|-- routes/                    <-- El "directorio telefonico" (a donde ir para cada cosa)
|   |-- web.php                <-- Rutas de la pagina web (370 lineas)
|   |-- api.php                <-- Rutas para la app movil (85 lineas)
|
|-- resources/views/           <-- Las "pantallas" que ve el usuario (61 archivos)
|   |-- layouts/               <-- Plantillas base de la pagina
|   |-- Admin/                 <-- Pantallas de administracion
|   |-- RTR/                   <-- Pantallas del modulo de reportes
|   |-- CT/                    <-- Pantallas de pedidos y seguimiento
|   |-- Consultas/             <-- Pantallas de consultas
|   |-- Procesos/              <-- Pantallas de procesos
|
|-- resources/assets/          <-- Codigo del "aspecto visual"
|   |-- js/                    <-- JavaScript (la interactividad de la pagina)
|   |   |-- app.js             <-- Archivo principal (916 lineas)
|   |   |-- components/        <-- 25 componentes visuales Vue.js
|   |-- sass/                  <-- Estilos y colores
|
|-- config/                    <-- "Configuraciones" del sistema (15 archivos)
|-- database/                  <-- Todo sobre la base de datos
|-- public/                    <-- Archivos visibles al publico (imagenes, CSS, JS)
|-- Commons/                   <-- Esquemas de validacion de datos
|-- storage/                   <-- Almacenamiento temporal (logs, cache)
|-- tests/                     <-- Pruebas automaticas
|-- compose.yml                <-- Instrucciones para Docker (contenedores)
|-- Dockerfile                 <-- Receta para crear el contenedor
|-- entrypoint.sh              <-- Script de inicio del servidor
|-- composer.json              <-- Lista de dependencias PHP
|-- package.json               <-- Lista de dependencias JavaScript
```

### Explicacion simple de cada parte:

- **app/modelos/**: Son como "formularios" que definen la estructura de cada tipo de dato. Por ejemplo, `TPersona.php` define que una persona tiene nombre, apellido, telefono, email, etc. Hay 85+ modelos para cosas como: personas, productos, ordenes, facturas, paises, ciudades, etc.

- **app/Http/Controllers/**: Son los "encargados" que reciben las solicitudes del usuario y deciden que hacer. Ejemplo: cuando un usuario hace clic en "Ver mis clientes", el controlador `ClienteController` busca los clientes en la base de datos y los muestra.

- **app/Http/Middleware/**: Son los "guardias de seguridad". Antes de que cualquier solicitud llegue al encargado, el guardia verifica: esta logueado? tiene permiso? es una solicitud valida?

- **routes/**: Es como el "directorio telefonico" de la aplicacion. Define que cuando alguien visita una URL especifica (ejemplo: `/home`), se llame a un controlador especifico.

- **resources/views/**: Son las "pantallas" que el usuario ve. Estan hechas con una tecnologia llamada Blade que permite mezclar HTML con datos dinamicos.

- **config/**: Archivos de configuracion como: a que base de datos conectarse, que zona horaria usar (America/Caracas, lo que indica que el sistema fue pensado para Venezuela), configuracion de correo electronico, etc.

---

## 3. CON QUE TECNOLOGIAS FUE CONSTRUIDO?

### Backend (la parte "invisible" que procesa datos):
| Tecnologia | Version | Para que sirve |
|-----------|---------|---------------|
| PHP | 7.4 | El lenguaje principal de programacion |
| Laravel | 5.5 | El "marco de trabajo" que organiza todo el codigo PHP |
| MySQL | 8.0 | La base de datos donde se guarda toda la informacion |
| Laravel Passport | 4.0 | Sistema de autenticacion para la API (app movil) |
| DomPDF | 0.8.2 | Generador de archivos PDF |
| Maatwebsite Excel | 3.0 | Importar/Exportar archivos Excel |
| JWT | 3.3.3 | Tokens de seguridad (como "llaves digitales") |

### Frontend (la parte "visible" que ve el usuario):
| Tecnologia | Version | Para que sirve |
|-----------|---------|---------------|
| Vue.js | 2.6 | Marco de trabajo JavaScript para la interfaz interactiva |
| Vuetify | 1.5 | Componentes visuales estilo Material Design |
| Bootstrap | 4.0 | Estilos y diseno responsive |
| jQuery | 3.6 | Manipulacion del HTML |
| Leaflet | 1.9 | Mapas interactivos (para ver ubicaciones GPS) |
| FullCalendar | 1.0 | Calendario de citas interactivo |
| Dropzone | 3.6 | Subida de archivos arrastrando y soltando |
| Axios | 0.21 | Para hacer peticiones al servidor desde el navegador |

### Infraestructura (como se ejecuta):
| Tecnologia | Para que sirve |
|-----------|---------------|
| Docker | Empaqueta la aplicacion en un "contenedor" |
| Apache | El servidor web que entrega las paginas |
| Node.js 20 | Compila los archivos JavaScript y CSS |
| Laravel Mix | Herramienta que une y comprime los archivos del frontend |

---

## 4. COMO SE EJECUTA LA APLICACION?

La aplicacion usa **Docker** (una tecnologia que crea un "computador virtual" con todo lo necesario). Cuando se inicia:

### Paso 1: Se construye el contenedor (`Dockerfile`)
Se crea un computador virtual con:
- PHP 7.4 con Apache (servidor web)
- Extensiones necesarias para imagenes (GD), archivos ZIP y base de datos (MySQL)
- Node.js 20 para compilar el frontend
- Composer (gestor de dependencias PHP)

### Paso 2: Se levantan los servicios (`compose.yml`)
Se inician dos servicios:
- **app**: La aplicacion web en el **puerto 8000**
- **db**: La base de datos MySQL en el **puerto 3306**

### Paso 3: Se ejecuta el script de inicio (`entrypoint.sh`)
Este script hace lo siguiente en orden:
1. Instala dependencias de PHP (si no existen)
2. Instala dependencias de JavaScript (si no existen)
3. Espera a que la base de datos este lista (intenta conectarse cada 3 segundos)
4. Si la base de datos esta vacia, importa los datos iniciales desde `dump.sql`
5. Limpia la cache de la aplicacion
6. Inicia el compilador de JavaScript en segundo plano (`npm run dev`)
7. Inicia el servidor web de Laravel en el **puerto 8000** (accesible desde cualquier IP)

### Resultado:
- La pagina web esta disponible en: `http://localhost:8000`
- La base de datos MySQL esta en el puerto `3306`

---

## 5. LA BASE DE DATOS

La base de datos es **MySQL 8.0** y contiene mas de **80 tablas**. Las tablas se organizan con un prefijo `t_` para tablas principales y `r_` para tablas de relaciones.

### Tablas principales (las mas importantes):

| Tabla | Que guarda |
|-------|-----------|
| `t_personas` | Todas las personas del sistema (empleados, clientes, supervisores, mayoristas, fabricantes) |
| `t_productos` | Catalogo de productos farmaceuticos |
| `t_ordenes` | Pedidos realizados |
| `t_item_ordenes` | Detalle de cada producto dentro de un pedido |
| `t_facturas` | Facturas generadas |
| `t_actividades_representante` | Cada visita/actividad que hace un representante |
| `t_planificadores` | Citas agendadas con clientes |
| `t_tipo_actividades` | Tipos de actividades (visita, entrega de muestras, etc.) |
| `t_tipo_incidentes` | Tipos de problemas/incidentes |
| `t_notificaciones` | Notificaciones del sistema |
| `t_paises` | Catalogo de paises |
| `t_estados` | Estados/provincias |
| `t_ciudades` | Ciudades |
| `t_zonas` | Zonas geograficas de trabajo |
| `t_brick_rutas` | Rutas de visita |
| `t_ciclos` | Ciclos de visita (cada cuanto se visita) |
| `t_frecuencia_visitas` | Frecuencia de visitas |
| `t_ranking_clientes` | Clasificacion de importancia de clientes |
| `t_perfiles` | Perfiles de usuario (Admin, RFV, Supervisor, etc.) |
| `t_roles` | Roles y permisos |
| `t_log_auditorias` | Registro de acciones (quien hizo que y cuando) |
| `t_esquema_promocionales` | Esquemas de promocion de productos |
| `t_cadenas` | Cadenas de distribucion |
| `t_categorias` | Categorias de productos |
| `t_especialidades` | Especialidades medicas |
| `t_dias_visita` | Dias de la semana disponibles para visitas |
| `t_dias_feriado` | Dias feriados |
| `t_horarios` | Horarios de atencion |
| `t_monedas` | Monedas (Bolivares, Dolares, etc.) |
| `t_idiomas` | Idiomas del sistema |
| `t_token_dispositivo_usuarios` | Tokens de dispositivos moviles (para notificaciones push) |

### Tablas de relaciones:

| Tabla | Que relaciona |
|-------|--------------|
| `r_cliente_rfv` | Que clientes atiende cada representante |
| `r_clientes_materiales` | Que productos/muestras tiene asignado cada cliente |
| `r_actividades_productos` | Que productos se entregaron en cada actividad |
| `t_brick_ruta_personas` | A que rutas pertenece cada persona |
| `t_persona_dias` | Que dias esta disponible cada persona |
| `t_persona_horario` | Horarios de cada persona |

### Concepto multiempresarial:

La base de datos tiene un sistema de **multitenencia** (multiples empresas en la misma base de datos) que funciona asi:
- Cada registro tiene un campo `idOperador` (identifica al operador del sistema)
- Cada registro tiene un campo `idFabricante` (identifica a la empresa farmaceutica)
- Un filtro global automatico (`OperadorFabricante` en `app/Scopes/OperadorFabricante.php`) se aplica a TODAS las consultas para que cada usuario solo vea datos de su empresa

Esto significa que si la empresa "Laboratorio A" y "Laboratorio B" usan el mismo SIIF, cada una solo ve sus propios datos, aunque esten en la misma base de datos.

---

## 6. COMO FUNCIONA LA SEGURIDAD Y AUTENTICACION?

### Dos sistemas de autenticacion separados:

#### A) Para la pagina web (sesiones):
- **Archivo**: `app/Http/Controllers/Auth/LoginController.php`
- Usa el sistema clasico de Laravel con sesiones y cookies
- El usuario ingresa su `username` y `password` en la pagina de login
- Si son correctos, se crea una "sesion" (como una tarjeta de identificacion temporal)
- La sesion dura 120 minutos (2 horas)
- Proteccion CSRF (un codigo secreto en cada formulario que evita ataques)

#### B) Para la app movil (tokens API):
- **Archivo**: `app/Http/Controllers/Auth/LoginAPIController.php`
- Usa Laravel Passport (OAuth2) para generar tokens
- La app movil envia `username` y `password` por la API
- Si son correctos, se genera un "token" (una llave digital larga)
- Ese token se guarda en `remember_token` en la base de datos
- Para cada peticion posterior, la app movil envia el token en la cabecera `Authorization: Bearer <token>`

**Nota importante**: En `app/Providers/AuthServiceProvider.php` hay un sistema de autenticacion API personalizado que busca el token en la tabla `t_personas` directamente (no usa la autenticacion completa de Passport), lo que simplifica la verificacion.

### Control de permisos (Roles):
- **Archivo**: `app/Http/Middleware/PermisionRole.php`
- Cada usuario tiene un "perfil" (`TPerfile`)
- Si el perfil es `id=1`, tiene acceso total (es administrador)
- Para los demas perfiles, se verifica que tengan permiso para la accion especifica
- Hay una tabla de opciones (`OptionsRole`) que mapea cada ruta con un permiso

### Middlewares de seguridad activos:
1. **CheckForMaintenanceMode**: Verifica si la app esta en mantenimiento
2. **ValidatePostSize**: Limita el tamano de los datos enviados
3. **TrimStrings**: Limpia espacios en blanco de los datos
4. **VerifyCsrfToken**: Proteccion contra ataques CSRF (solo web)
5. **header**: Middleware de cabeceras (actualmente desactivado, tiene codigo CORS comentado)
6. **https_force**: Fuerza HTTPS en produccion (actualmente desactivado/comentado)
7. **PermisionRole**: Verificacion de roles para la web
8. **throttle:60,1**: Limita las peticiones API a 60 por minuto

---

## 7. LOS MODULOS FUNCIONALES DE LA APLICACION

### MODULO 1: RTR (Reportes en Tiempo Real)
**Que hace**: Permite a los representantes de ventas registrar sus actividades de campo.

**Funcionalidades**:
- **Tomar un reporte**: El representante selecciona un cliente, un tipo de actividad (visita, entrega de muestras, etc.), registra incidentes y agrega comentarios
- **Reporte desde agenda**: Tomar un reporte de una cita previamente agendada
- **Reporte nuevo**: Crear un reporte de una visita no planificada
- **Enviar firma del cliente**: El cliente firma digitalmente (la firma se guarda como imagen)
- **Enviar coordenadas GPS**: Se registra la ubicacion donde se hizo la actividad (latitud y longitud)
- **Entrega de muestras**: Si la actividad es "Entrega de Materiales", se registra que productos se entregaron y en que cantidad (y se descuenta del inventario)

**Archivos clave**:
- `app/Http/Controllers/API/Actividades/ReporteController.php` - Crea reportes
- `app/Http/Controllers/API/Actividades/ActividadController.php` - Consulta actividades
- `resources/views/RTR/TomaReporte.blade.php` - Vista de toma de reporte

---

### MODULO 2: Agenda / Planificacion
**Que hace**: Permite planificar visitas a clientes con fechas y horarios.

**Funcionalidades**:
- **Ver clientes disponibles**: Muestra los clientes asignados al representante con sus dias y horarios de disponibilidad
- **Crear cita**: Agenda una visita con un cliente en una fecha y hora especifica
- **Ver calendario**: Calendario visual con todas las citas
- **Citas pendientes**: Lista de citas que aun no se han completado
- **Planificacion temporal (TMP)**: Las citas primero se crean como "temporales" y luego se confirman. Cuando se confirma una cita temporal, se mueve a la tabla principal de planificacion

**Archivos clave**:
- `app/Http/Controllers/API/Agenda/PlanificadorController.php` - Gestion de la agenda
- `resources/views/RTR/Planificador.blade.php` - Vista del calendario
- `resources/assets/js/components/calendar.vue` - Componente del calendario interactivo

---

### MODULO 3: CT (Centro de Transferencias / Pedidos)
**Que hace**: Gestion de pedidos de productos farmaceuticos.

**Funcionalidades**:
- **Tomar pedido**: El representante crea un pedido seleccionando:
  - El cliente que solicita los productos
  - El mayorista (distribuidor) que surtira el pedido
  - Los productos con cantidades y precios
  - Se calculan automaticamente impuestos y descuentos
- **Seguimiento de pedidos**: Ver el estado de cada pedido (registrada, en proceso, conciliada, anulada)
- **Conciliar factura**: Comparar lo que se pidio con lo que realmente se entrego y ajustar cantidades

**Archivos clave**:
- `app/Http/Controllers/API/Ordenes/OrdenController.php` - Gestion de ordenes
- `app/Http/Controllers/API/Ordenes/FacturarController.php` - Facturacion
- `resources/views/CT/TomaPedidos.blade.php` - Vista de toma de pedidos

---

### MODULO 4: Administracion de Personas
**Que hace**: Gestiona todos los tipos de personas en el sistema.

**Tipos de personas**:
- **RFV**: Representantes de Fuerza de Ventas (los vendedores que van al campo)
- **SUP**: Supervisores (supervisan a los RFV)
- **CLI**: Clientes (medicos, farmacias, hospitales)
- **MAY**: Mayoristas (distribuidores)
- **FABR**: Fabricantes (laboratorios farmaceuticos)
- **OPE**: Operadores (administradores del sistema)
- **GRT**: Gerentes

**Funcionalidades**:
- Crear, actualizar y eliminar personas
- Asignar clientes a representantes
- Gestionar especialidades, titulos, grupos
- Lista negra (personas bloqueadas)
- Importar/Exportar personas por Excel

**Archivos clave**:
- `app/Http/Controllers/Admin/Persona/PersonaController.php` - Gestion de personas
- `app/modelos/TPersona.php` - Modelo principal de persona

---

### MODULO 5: Administracion de Productos
**Que hace**: Gestiona el catalogo de productos farmaceuticos.

**Funcionalidades**:
- Crear, modificar y eliminar productos
- Clasificar por: tipo de producto, linea, categoria, unidad de medida
- Esquemas promocionales
- Control de inventario (cantidades existentes)
- Fechas de expedicion y vencimiento
- Precios, descuentos y moneda
- Importar/Exportar productos por Excel

**Archivos clave**:
- `app/Http/Controllers/Admin/Producto/ProductoController.php` - Gestion de productos
- `app/modelos/TProducto.php` - Modelo de producto

---

### MODULO 6: Consultas y Reportes
**Que hace**: Genera reportes gerenciales y consultas avanzadas.

**Funcionalidades**:
- **Consulta de reportes**: Filtra actividades por fecha, representante, tipo de actividad, incidente, especialidad, ranking, zona y ruta
- **Consulta gerencial**: Vista consolidada con graficos y estadisticas
- **GPS y coordenadas**: Visualiza en un mapa (Leaflet) las ubicaciones donde se realizaron actividades
- **Exportar a Excel**: Descarga de reportes en formato Excel
- **Exportar a PDF**: Generacion de reportes en PDF

**Archivos clave**:
- `app/Http/Controllers/Web/ConsultReporteController.php` - Consultas con GPS
- `app/Http/Controllers/Web/GPSReporteController.php` - Exportar datos GPS
- `resources/views/Consultas/Reportes.blade.php` - Vista de reportes

---

### MODULO 7: Procesos
**Que hace**: Herramientas administrativas y de monitoreo.

**Funcionalidades**:
- **Monitor**: Importar y exportar archivos Excel para carga masiva de datos (zonas, rutas, cadenas, productos, personas, clientes RFV, materiales por cliente, dias disponibles)
- **Parametros**: Configurar parametros del sistema
- **Alertas**: Gestion de alertas y notificaciones
- **Informacion historica**: Consulta de datos historicos
- **Notificaciones**: Enviar y gestionar notificaciones a usuarios

**Archivos clave**:
- `resources/views/Procesos/Monitor.blade.php` - Vista del monitor
- `app/ExcelExport/` - Clases de exportacion Excel
- `app/Filterimport/` - Clases de importacion Excel

---

### MODULO 8: Configuracion del Sistema
**Que hace**: Permite configurar todos los catalogos base del sistema.

**Sub-modulos de configuracion**:
- **Paises, Estados, Ciudades**: Configuracion geografica
- **Zonas y Rutas (Bricks)**: Areas de trabajo de los representantes
- **Cadenas**: Cadenas de distribucion
- **Idiomas y Monedas**: Soporte multiidioma y multimoneda
- **Tipos de Actividad**: Definir que tipos de visitas existen
- **Tipos de Incidente**: Definir que problemas se pueden reportar
- **Horarios**: Configurar horarios de atencion
- **Dias de Visita**: Que dias de la semana se puede visitar
- **Dias Feriados**: Calendario de feriados
- **Redes Sociales**: Configurar redes sociales
- **Ciclos, Frecuencias y Rankings**: Parametros estadisticos de visitas
- **Esquemas Promocionales**: Configurar promociones de productos
- **Unidades de Medida**: Unidades para los productos

---

### MODULO 9: Seguridad
**Que hace**: Control de acceso y auditoria.

**Funcionalidades**:
- **Roles y Perfiles**: Asignar permisos especificos a cada perfil de usuario
- **Auditoria**: Registro detallado de que hizo cada usuario (crear, modificar, eliminar)
- **Logs**: Registro de eventos del sistema
- **Perfiles**: Gestionar los diferentes niveles de acceso

**Archivos clave**:
- `app/Http/Controllers/API/Roles/RolesController.php` - Gestion de roles
- `app/Http/Middleware/PermisionRole.php` - Verificacion de permisos

---

## 8. LA INTERFAZ VISUAL

### Diseno general:
- **Colores principales**: Azul (#4285F4), Verde SIIF (#63c10d), Azul oscuro (#005ab6)
- **Tipografia**: Raleway para titulos, Roboto para texto general
- **Estilo**: Material Design (estilo de Google) usando Vuetify
- **Responsive**: Se adapta a diferentes tamanos de pantalla

### Estructura de cada pagina:
1. **Cabecera**: Logo SIIF + barra de navegacion + nombre de usuario + boton cerrar sesion
2. **Menu lateral**: Menu vertical con todas las opciones organizadas por modulo
3. **Contenido principal**: El area central donde se muestra la informacion
4. **Pie de pagina**: Informacion de contacto y copyright

### Pantallas principales (61 vistas Blade):
- **Login**: Formulario de inicio de sesion con imagen de fondo
- **Home**: Panel principal con tarjetas de acceso rapido segun el rol del usuario
- **Formularios**: Para crear/editar personas, productos, pedidos, etc.
- **Tablas de datos**: Con paginacion, busqueda y ordenamiento
- **Calendario**: Para la planificacion de visitas
- **Mapas**: Para visualizar ubicaciones GPS de actividades
- **Modales**: Ventanas emergentes para detalles y confirmaciones

### Componentes Vue.js (25 componentes):
Los componentes son "piezas reutilizables" de la interfaz:
- `reportebasico.vue` - Visor de reportes con filtros
- `Gerencial.vue` - Reportes gerenciales
- `calendar.vue` - Calendario interactivo
- `monitor.vue` - Monitor de carga de archivos
- `personas.vue` - Gestion de personas
- `rolperfil.vue` - Gestion de roles
- `auditorias.vue` - Visor de auditorias
- `logs.vue` - Visor de logs
- Y mas...

---

## 9. LOS ROLES DE USUARIO

| Codigo | Rol | Que puede hacer |
|--------|-----|----------------|
| ADM | Administrador | Todo: gestionar usuarios, productos, configuraciones, ver todos los reportes de todas las empresas |
| OPE | Operador | Similar al Admin pero a nivel operativo, gestiona fabricantes |
| GRT | Gerente | Ver reportes consolidados y estadisticas |
| SUP | Supervisor | Ver reportes de sus RFV asignados, aprobar agendas, gestionar su equipo |
| RFV | Representante de Ventas | Tomar reportes, agendar visitas, hacer pedidos, ver sus propios datos |

### Como funciona el filtro por rol:
- Un **RFV** solo ve SUS clientes y SUS reportes
- Un **SUP** ve los datos de los RFV que supervisa
- Un **ADM/OPE** ve TODOS los datos de la empresa
- El sistema filtra automaticamente segun el `idFabricante` y el `idOperador` del usuario logueado

---

## 10. FLUJO COMPLETO DE USO

### Ejemplo: Un dia tipico de un Representante de Ventas (RFV)

1. **Inicio de sesion**: El RFV abre la app o la web e ingresa su usuario y contrasena
2. **Ve su agenda**: En el calendario ve las visitas planificadas para hoy
3. **Se dirige al cliente**: Usa el GPS para navegar
4. **Toma un reporte**: Al llegar al cliente:
   - Selecciona el tipo de actividad (visita, entrega de muestras, etc.)
   - Si entrega muestras, selecciona los productos y cantidades
   - Agrega observaciones
   - El cliente firma digitalmente
   - Se registra la ubicacion GPS automaticamente
5. **Hace un pedido**: Si el cliente necesita productos:
   - Selecciona el mayorista
   - Agrega productos con cantidades
   - Se calculan precios, descuentos e impuestos
   - Envia el pedido
6. **Repite** con el siguiente cliente de la agenda
7. **Al final del dia**: El supervisor puede ver todos los reportes en tiempo real

### Ejemplo: El Supervisor revisa el trabajo

1. **Inicia sesion**: Ve el dashboard con informacion resumida
2. **Revisa reportes**: Filtra por fecha, RFV, zona, etc.
3. **Ve el mapa**: Puede ver en el mapa donde estuvieron sus RFV
4. **Genera reporte Excel/PDF**: Exporta la informacion para presentaciones
5. **Planifica**: Crea agendas para la semana siguiente

---

## 11. LISTADO COMPLETO DE ARCHIVOS IMPORTANTES

### Archivos de configuracion:
| Archivo | Descripcion |
|---------|------------|
| `composer.json` | Dependencias PHP del proyecto |
| `package.json` | Dependencias JavaScript del proyecto |
| `compose.yml` | Configuracion Docker (2 servicios: app en puerto 8000, db en puerto 3306) |
| `Dockerfile` | Receta del contenedor (PHP 7.4 + Apache + Node.js 20) |
| `entrypoint.sh` | Script de inicio automatico |
| `webpack.mix.js` | Configuracion de compilacion del frontend |
| `config/auth.php` | Configuracion de autenticacion (web con sesiones, API con Passport) |
| `config/app.php` | Timezone: America/Caracas, Locale: es |
| `config/database.php` | Conexion MySQL |
| `config/mail.php` | Configuracion de correo (SMTP Gmail) |

### Archivos de rutas:
| Archivo | Lineas | Descripcion |
|---------|--------|------------|
| `routes/web.php` | 370 | Todas las rutas de la pagina web (160+ endpoints bajo /services) |
| `routes/api.php` | 85 | Rutas de la API para la app movil |
| `routes/channels.php` | 17 | Canal de broadcasting para tiempo real |

### Controladores principales:
| Archivo | Descripcion |
|---------|------------|
| `app/Http/Controllers/Auth/LoginAPIController.php` | Login para la API (app movil) |
| `app/Http/Controllers/Auth/LoginController.php` | Login para la web |
| `app/Http/Controllers/API/Actividades/ActividadController.php` | Actividades de RFV |
| `app/Http/Controllers/API/Actividades/ReporteController.php` | Creacion de reportes |
| `app/Http/Controllers/API/Agenda/PlanificadorController.php` | Agenda de visitas |
| `app/Http/Controllers/API/Ordenes/OrdenController.php` | Pedidos |
| `app/Http/Controllers/API/Ordenes/FacturarController.php` | Facturacion |
| `app/Http/Controllers/API/Persona/ClienteController.php` | Gestion de clientes |
| `app/Http/Controllers/API/Producto/ProductoController.php` | Gestion de productos |
| `app/Http/Controllers/API/Notificaciones/NotificacionController.php` | Notificaciones |
| `app/Http/Controllers/Admin/Persona/PersonaController.php` | Admin de personas |
| `app/Http/Controllers/Web/HomeController.php` | Pagina principal |
| `app/Http/Controllers/Web/ConsultReporteController.php` | Consultas con GPS |

### Modelos principales:
| Archivo | Tabla | Descripcion |
|---------|-------|------------|
| `app/modelos/TPersona.php` | t_personas | Modelo central de personas (usuarios, clientes, etc.) |
| `app/modelos/TProducto.php` | t_productos | Productos farmaceuticos |
| `app/modelos/TOrdene.php` | t_ordenes | Pedidos |
| `app/modelos/TFactura.php` | t_facturas | Facturas |
| `app/modelos/TActividadesRepresentante.php` | t_actividades_representante | Actividades/reportes |
| `app/modelos/TPlanificadore.php` | t_planificadores | Citas agendadas |
| `app/modelos/TTokenDispositivousuario.php` | t_token_dispositivo_usuarios | Tokens de dispositivos moviles |

### Middleware (guardias de seguridad):
| Archivo | Descripcion |
|---------|------------|
| `app/Http/Middleware/PermisionRole.php` | Verifica permisos por rol |
| `app/Http/Middleware/header.php` | Cabeceras HTTP (CORS comentado) |
| `app/Http/Middleware/https_force.php` | Fuerza HTTPS en produccion |

### Archivos del frontend:
| Archivo | Descripcion |
|---------|------------|
| `resources/assets/js/app.js` | Aplicacion Vue.js principal (916 lineas) |
| `resources/assets/js/components/` | 25 componentes Vue.js |
| `resources/assets/sass/app.scss` | Estilos principales |
| `resources/views/layouts/main.blade.php` | Layout principal |
| `resources/views/layouts/menu.blade.php` | Menu de navegacion |
| `resources/views/Home.blade.php` | Pagina principal |
| `resources/views/Login.blade.php` | Pagina de login |

---

*Documento generado automaticamente por analisis de codigo del repositorio SIIF1 (siif-web)*
*Fecha: 2026-02-27*
