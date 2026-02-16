# Sistema de Autenticación con Sesiones y Cookies

## 📋 Descripción

Sistema de autenticación completo desarrollado en PHP 8 siguiendo los principios de Programación Orientada a Objetos (POO) y patrones de diseño como MVC (Modelo-Vista-Controlador), Singleton y Active Record.

## ✨ Características

- ✅ Formulario de registro de usuarios
- ✅ Formulario de inicio de sesión
- ✅ Página de perfil de usuario (protegida por autenticación)
- ✅ Funcionalidad "Recordarme" mediante cookies seguras
- ✅ Panel de administración de sesiones activas
- ✅ Cierre de sesión con eliminación de cookies y datos
- ✅ Protección contra ataques de fuerza bruta
- ✅ Tokens CSRF para protección de formularios
- ✅ Contraseñas hasheadas con bcrypt

## 🏗️ Arquitectura del Proyecto

```
auth-system/
├── config/                 # Configuraciones
│   ├── config.php         # Configuración general
│   └── database.php       # Configuración de BD
│
├── public/                 # Archivos públicos (punto de entrada)
│   ├── index.php          # Front Controller
│   ├── .htaccess          # Configuración Apache
│   ├── css/
│   │   └── styles.css     # Estilos CSS
│   └── js/
│       └── app.js         # JavaScript
│
├── src/                    # Código fuente PHP (PSR-4)
│   ├── Controllers/       # Controladores MVC
│   │   ├── Controller.php
│   │   ├── AuthController.php
│   │   ├── UserController.php
│   │   └── SessionController.php
│   │
│   ├── Core/              # Núcleo de la aplicación
│   │   └── Router.php
│   │
│   ├── Database/          # Capa de base de datos
│   │   └── Connection.php # Patrón Singleton
│   │
│   ├── Middleware/        # Middleware
│   │   └── AuthMiddleware.php
│   │
│   ├── Models/            # Modelos (Active Record)
│   │   ├── Model.php
│   │   ├── User.php
│   │   ├── Session.php
│   │   ├── RememberToken.php
│   │   └── LoginAttempt.php
│   │
│   ├── Services/          # Servicios de lógica de negocio
│   │   ├── AuthService.php
│   │   ├── SessionService.php
│   │   └── CookieService.php
│   │
│   └── Utils/             # Utilidades
│       └── Validator.php
│
├── views/                  # Vistas HTML
│   ├── layouts/
│   │   └── main.php       # Layout principal
│   ├── auth/
│   │   ├── login.php
│   │   └── register.php
│   ├── user/
│   │   ├── profile.php
│   │   └── sessions.php
│   └── admin/
│       └── sessions.php
│
├── sql/                    # Scripts SQL
│   └── schema.sql         # Esquema de BD
│
└── README.md
```

## 🛠️ Requisitos

- PHP 8.0 o superior
- MySQL 5.7 o superior / MariaDB 10.3+
- Apache con mod_rewrite habilitado
- Extensiones PHP: PDO, pdo_mysql, openssl, mbstring

## 📦 Instalación

### 1. Clonar o copiar el proyecto

Copiar todos los archivos a tu directorio de servidor web (ej: `htdocs/auth-system`).

### 2. Configurar la base de datos

1. Crear la base de datos ejecutando el script SQL:

```bash
mysql -u root -p < sql/schema.sql
```

O importar manualmente `sql/schema.sql` desde phpMyAdmin.

### 3. Configurar conexión a base de datos

Editar `config/database.php`:

```php
return [
    'driver' => 'mysql',
    'host' => 'localhost',
    'port' => 8889,
    'database' => 'auth_system',
    'username' => 'tu_usuario',
    'password' => 'tu_contraseña',
    // ...
];
```

### 4. Configurar Apache

Asegúrate de que el `DocumentRoot` apunte a la carpeta `public/`:

```apache
<VirtualHost *:80>
    DocumentRoot "/path/to/auth-system/public"
    ServerName auth.localhost
    
    <Directory "/path/to/auth-system/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

O configura un alias en tu archivo hosts y accede a `http://localhost/auth-system/public/`

### 5. Permisos (Linux/Mac)

```bash
chmod -R 755 .
chmod -R 777 storage/  # Si existiera
```

## 🚀 Uso

### Usuario Admin por defecto

- **Usuario:** admin
- **Contraseña:** Admin123!

### Rutas disponibles

| Ruta | Método | Descripción |
|------|--------|-------------|
| `/` | GET | Redirecciona según autenticación |
| `/login` | GET/POST | Iniciar sesión |
| `/register` | GET/POST | Registrar usuario |
| `/logout` | POST | Cerrar sesión |
| `/profile` | GET | Ver perfil (protegido) |
| `/profile/update` | POST | Actualizar perfil |
| `/profile/password` | POST | Cambiar contraseña |
| `/sessions` | GET | Administrar sesiones |
| `/sessions/destroy` | POST | Cerrar una sesión |
| `/sessions/destroy-others` | POST | Cerrar otras sesiones |
| `/admin/sessions` | GET | Panel admin (solo admins) |
| `/admin/sessions/force-logout` | POST | Forzar cierre de sesión |

## 🔒 Características de Seguridad

### Contraseñas
- Hash bcrypt con costo 12
- Validación de fortaleza (mayúsculas, minúsculas, números)
- Mínimo 8 caracteres

### Sesiones
- Regeneración de ID de sesión periódica
- Sesiones con tiempo de expiración
- Almacenamiento seguro en base de datos

### Cookies "Recordarme"
- Token dividido (selector + validador)
- Validador hasheado en BD
- Rotación de token en cada uso
- Expiración configurable (30 días por defecto)

### Protección contra ataques
- Tokens CSRF en todos los formularios
- Límite de intentos de login (5 por defecto)
- Bloqueo temporal por IP (15 minutos)
- Sanitización de entradas
- Prepared statements (prevención SQL injection)
- Headers de seguridad HTTP

## 🎨 Patrones de Diseño Implementados

1. **MVC (Model-View-Controller):** Separación de responsabilidades
2. **Singleton:** Conexión única a base de datos
3. **Active Record:** Modelos con operaciones CRUD
4. **Service Layer:** Lógica de negocio encapsulada
5. **Front Controller:** Punto de entrada único
6. **Repository:** Abstracción de acceso a datos

## ⚙️ Configuración

Las configuraciones principales están en `config/config.php`:

```php
// Sesiones
define('SESSION_LIFETIME', 3600);        // 1 hora
define('SESSION_SECURE', false);         // true en HTTPS

// Cookies
define('COOKIE_REMEMBER_LIFETIME', 60*60*24*30); // 30 días

// Seguridad
define('MAX_LOGIN_ATTEMPTS', 5);         // Intentos antes de bloqueo
define('LOGIN_LOCKOUT_TIME', 900);       // 15 minutos de bloqueo
```

## 📝 Licencia

Este proyecto es de uso educativo para la materia de Herramientas de Desarrollo.

## 👨‍💻 Autor

Desarrollado como parte del curso de Herramientas de Desarrollo - UNIANDES
