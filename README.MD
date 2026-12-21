# MizumeBlog

Plataforma web para compartir análisis y reseñas de anime, manga y literatura en comunidad. Los editores publican, los lectores comentan y los administradores moderan, en español e inglés.

Proyecto personal, diseñado y desarrollado de principio a fin: base de datos, backend, interfaz, seguridad y despliegue.

## Tecnologías

| Área | Herramientas |
| :--- | :--- |
| **Backend** | PHP 8.4, Laravel 13, MariaDB |
| **Frontend** | React 19, TypeScript, Inertia.js, Tailwind CSS 4, Zustand, Zod |
| **Servicios externos** | Google (OAuth y Drive), AniList (GraphQL), Hardcover (GraphQL), VNDB (REST) |
| **Calidad y despliegue** | PHPUnit, ESLint, GitHub Actions, Docker |

## Qué hace

- **Publicación:** editor visual sobre Markdown con fórmulas, galería, historial de versiones y exportación a PDF.
- **Catálogo:** obras, autores, etiquetas y series, con filtros e importación desde APIs externas o CSV.
- **Comunidad:** comentarios con respuestas, reportes y reclamaciones de autoría.
- **Moderación:** revisión de cambios, faltas y suspensiones automáticas, y panel de administración.
- **Copias de seguridad:** cada editor puede guardar sus posts en su Google Drive.

## Lo más destacable

- **Permisos por rol:** invitado, usuario, editor y administrador, con *policies* y middleware.
- **Importación extensible:** cada API tiene su propio adaptador, y todas comparten el mismo flujo de vista previa y guardado.
- **Tareas en segundo plano:** colas para correos y copias, y tareas programadas de limpieza.
- **Seguridad:** límites en las rutas que envían datos, validación del contenido real de las imágenes y política de contenido (CSP).
- **Tests:** más de 440 pruebas automáticas, incluida una que falla si una ruta nueva que envía datos no tiene límite de peticiones.

## Instalación

Necesitas PHP 8.4, Composer, Node 24 y MariaDB o MySQL.

```bash
git clone https://github.com/Mizume25/MizumeBlog.git
cd MizumeBlog

composer install
npm install

cp .env.example .env          # configura aquí la base de datos
php artisan key:generate
php artisan migrate
php artisan storage:link
php artisan app:create-user   # crea el administrador

composer dev                  # servidor, colas y Vite
```

Los servicios externos son opcionales y se configuran en `.env`.

```bash
php artisan test              # ejecutar los tests
```

## Estructura

```
app/
├── Http/        Controladores, middleware y validación
├── Models/      Modelos y relaciones
├── Policies/    Permisos por entidad
└── Services/    Lógica de negocio, APIs externas y Drive
resources/js/
├── pages/       Vistas de Inertia
├── core/        Componentes de cada vista
├── hooks/       Lógica reactiva
└── constants/   Textos en español e inglés
tests/           Pruebas automáticas
```

## Más información

Los cambios de cada versión están en el [CHANGELOG](CHANGELOG.md).
