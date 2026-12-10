# ReservaFácil — Sistema web de gestión de citas

Implementación del **Release 1 / PMV** descrito en el proyecto académico *ReservaFácil*
(Universidad Continental · Ciclo V · Taller de Proyectos de Ingeniería de Sistemas e Informática).
El sistema permite a pequeños negocios de servicios (barberías, salones, clínicas) publicar su
catálogo, definir su disponibilidad y recibir **reservas en línea por parte de sus clientes**,
con control de solapes, validación de datos y confirmación por código.

---

## 1. Stack tecnológico

| Capa | Tecnología |
|---|---|
| Presentación | HTML5, CSS3 (diseño propio con variables CSS), JavaScript ES6 (vanilla) |
| Aplicación | PHP 8.2 (arquitectura en 3 capas: vistas → controladores → lógica de negocio) |
| Datos | MySQL / MariaDB 10.4 con PDO y *prepared statements* |
| Servidor | Apache 2.4 (XAMPP) con `mod_rewrite` (URLs limpias) |
| Seguridad | Sesiones con cookies `HttpOnly` + `SameSite=Lax`, tokens CSRF, `password_hash()` (bcrypt), control de intentos de acceso, escaping con `htmlspecialchars` |

> El PA01/PA02 plantea React + Node/Express; esta implementación ejecuta la **misma arquitectura
> en 3 capas y las mismas HU** sobre PHP + MySQL para que el sistema corra únicamente con XAMPP.

---

## 2. Requisitos e instalación

1. Tener **XAMPP** instalado (Apache + MySQL + PHP 8.x).
2. Copiar esta carpeta en `C:\xampp\htdocs\reservafacil`.
3. Iniciar **Apache** y **MySQL** desde el panel de XAMPP.
4. Importar el esquema y los datos de prueba:

```powershell
C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 -e "source C:/xampp/htdocs/reservafacil/database/schema.sql"
```

> El script **elimina y recrea** la base de datos `reservafacil` con sus 8 tablas y datos de demostración.

5. Abrir en el navegador:

```
http://localhost/reservafacil/
```

### Credenciales de demostración

| Rol | Correo | Contraseña |
|---|---|---|
| Administrador | `admin@barberia.pe` | `Admin1234` |

---

## 3. Estructura del proyecto

```
reservafacil/
├── index.php                  # Front controller (router único)
├── .htaccess                  # Rewrites + cabeceras de seguridad
├── config.php                 # Constantes: BD, zona horaria, reglas de negocio
├── controllers/               # Capa de aplicación
│   ├── AuthController.php     #   HU-001  acceso y registro
│   ├── AdminController.php    #   HU-001/002/003/004  panel
│   ├── PortalController.php   #   HU-005/006/007  portal del cliente
│   └── ApiController.php      #   GET /api/disponibilidad
├── src/                       # Capa de datos y servicios
│   ├── Database.php           #   conexión PDO singleton + transacciones
│   ├── Auth.php               #   login, roles, bloqueo por intentos (RNF-04)
│   ├── Validator.php          #   matriz de validación en servidor
│   ├── Availability.php       #   reglas de disponibilidad y anti-solape
│   ├── View.php               #   render de vistas dentro del layout
│   └── helpers.php            #   url(), e(), flash(), csrf(), formatos en español
├── views/                     # Capa de presentación
│   ├── layout.php             #   maqueta: portal / auth / panel con sidebar
│   ├── auth/ (login, registro)
│   ├── admin/ (dashboard, servicios, disponibilidad, citas)
│   ├── portal/ (negocio, confirmacion)
│   └── error/ (404, 500)
├── assets/
│   ├── css/app.css            #   sistema de diseño (#1D4ED8, #F8FAFC, Inter, botones 44 px)
│   └── js/app.js              #   asistente de reserva, matriz, modal, .ics
└── database/schema.sql        #   DDL 3FN + datos de prueba (seed)
```

---

## 4. Mapa de rutas

| Método | Ruta | Controlador | HU |
|---|---|---|---|
| GET | `/` | `PortalController::inicio` | — |
| GET/POST | `/login` | `AuthController` | HU-001 |
| GET/POST | `/registro` | `AuthController` | HU-001 |
| GET | `/logout` | `AuthController` | HU-001 |
| GET | `/negocio/{slug}` | `PortalController::negocio` | HU-005 |
| POST | `/reserva` | `PortalController::crear` | HU-006 |
| GET | `/reserva/confirmacion/{codigo}` | `PortalController::confirmacion` | HU-007 |
| GET | `/api/disponibilidad` | `ApiController` | HU-005 |
| GET | `/admin` | `AdminController::dashboard` | HU-001 |
| GET/POST | `/admin/servicios` | `AdminController` | HU-002 |
| POST | `/admin/servicios/{id}/editar` · `/eliminar` | `AdminController` | HU-002 |
| GET/POST | `/admin/disponibilidad` | `AdminController` | HU-003 |
| GET/POST | `/admin/citas` | `AdminController` | HU-004 |

---

## 5. Modelo de datos (3FN)

```
usuarios 1───∞ negocios 1───∞ servicios
                    │ 1───∞ horarios_atencion
                    │ 1───∞ bloqueos
                    └──∞ citas ∞──1 clientes
login_intentos (independiente, control de acceso)
```

* **Dependencias funcionales eliminadas:** los datos del cliente viven en `clientes`; `citas`
  solo guarda `id_cliente` (evita la dependencia transitiva *cita → email/teléfono del cliente*).
* **Claves foráneas** en todas las relaciones y `CHECK` en rangos de tiempo.
* **Rejilla de 30 minutos** (`SLOT_MINUTES`) y horizonte de reserva de 60 días (`RESERVA_MAX_DIAS`).
* **Pausa de almuerzo** modelada con dos filas por día en `horarios_atencion`
  (ej. `09:00–13:00` y `14:00–18:00`), lo que permite partir la atención sin lógica especial.

### Reglas de negocio clave

* **Anti-solape:** antes de crear una cita se verifica dentro de una **transacción** que no exista
  otra cita `confirmada`/`atendida` cuyo rango se cruce; si otro usuario tomó el hueco, la reserva
  se rechaza con mensaje.
* **Disponibilidad:** la hora solicitada debe caer dentro de un bloque de atención, no estar
  bloqueada (`bloqueos`) y no haber sido tomada.
* **Bloqueo de acceso:** tras `LOGIN_MAX_INTENTOS` (5) intentos fallidos la cuenta queda
  bloqueada `LOGIN_BLOQUEO_MIN` (15) minutos.
* **Código de reserva:** `RSV-AAAA-000NN` generado con el `id_cita` (verificable en
  `/reserva/confirmacion/{codigo}`).

---

## 6. Pruebas ejecutadas

Se cuenta con una suite de **27 pruebas de extremo a extremo** (HTTP + SQL) que valida:
flujo completo de reserva, rechazo de solape, validación en servidor, aceptación de términos,
login correcto e incorrecto, los 4 paneles del admin, CRUD de servicios (crear / precio inválido 422 / editar / eliminar),
validación y guardado de disponibilidad, cambio de estado de cita, API de disponibilidad,
registro de cuenta, pantalla de confirmación, 404 y limpieza de datos de prueba.

Resultado: **27 / 27 correctas**.

---

## 7. Seguridad implementada

* Contraseñas con `password_hash()` (bcrypt) y verificación con `password_verify()`.
* Consultas 100 % preparadas (PDO) contra inyección SQL.
* Token **CSRF** en todos los formularios, validado con `hash_equals()`.
* Escape de salida con `htmlspecialchars()` (entidades, UTF-8) contra XSS.
* Cookies de sesión `HttpOnly` y `SameSite=Lax`, regeneración de ID tras autenticar.
* Límites de longitud y formatos estrictos en cada campo (ver matriz de validación del PA02).
* Cabeceras `X-Content-Type-Options`, `X-Frame-Options` y `Referrer-Policy`.

---

## 8. Equipo

| Integrante | DNI |
|---|---|
| Mery Quintana Sánchez | 74119608 |
| Rolando Lazaro Quispe García | 04431726 |
| Ludwin Andre Olivares Torres | 71992304 |
| James Alexander Durand Mercado | 74362489 |

Docente: **OSCAR EDGARDO RIOS CASSANA** · Entrega: Producto Final — Diseño y planificación.
