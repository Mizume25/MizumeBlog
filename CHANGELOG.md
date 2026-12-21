# Changelog

Aqui se documentara todas las mejores de la app.

## [Unreleased]

## [1.4.0] - Pendiente de publicar

La web se ha rehecho casi por completo: nueva base de datos, nueva interfaz y paso de blog personal a comunidad con editores.

### Added

**Catálogo**
- Obras, autores, etiquetas y series o universos, con páginas propias, buscador y filtros
- Importación de obras desde Hardcover, AniList y VNDB, con vista previa y aviso de duplicados
- Importación de obras desde un archivo CSV
- Poesía como tipo de obra literaria

**Publicaciones**
- Editor visual sobre Markdown, con fórmulas matemáticas, y contenido en español e inglés
- Galería de imágenes por post y mediateca, con recorte, texto alternativo y créditos del artista
- Historial con las últimas 5 versiones de cada texto
- Posts destacados, con un límite por editor
- Papelera para recuperar posts, obras y autores borrados

**Comunidad**
- Rol de editor, con formulario de solicitud
- Edición de comentarios (antes solo se podían crear y borrar)
- Reportes de contenido y reclamaciones de autoría, con verificación por correo
- Páginas de comunidad, políticas, textos legales y créditos

**Paneles**
- Taller para los editores: posts, imágenes, series y reportes
- Backoffice para los administradores: usuarios, solicitudes, reclamaciones, reportes, políticas y accesibilidad
- Tickets de revisión para cada cambio en el catálogo
- Portada con obras elegidas a mano o de forma automática, y citas

**Moderación**
- Filtro de palabras ofensivas
- Faltas leves, medias y graves, con suspensión automática de la cuenta

**Cuentas**
- Fecha de nacimiento, con una edad mínima de 14 años
- Copia de seguridad de los posts en Google Drive e imágenes elegidas desde allí
- Consentimiento de cookies antes de cargar Google Analytics

### Changed
- Laravel 12 → 13, Inertia 2 → 3 y PHP 8.4 como versión mínima
- Código organizado por entidad y por zona (pública y privada)
- PDF rediseñado, con imágenes e índice enlazado
- Interfaz adaptada a móvil, tableta y escritorio

### Security
- Límites de peticiones en las rutas que envían datos, con aviso del tiempo de espera
- Cabeceras de seguridad y política de contenido, por ahora en modo aviso
- Las imágenes se validan por su contenido, tamaño y dimensiones
- Cambiar el correo pide la contraseña, y cambiar la contraseña cierra las demás sesiones
- Contraseñas nuevas de 10 caracteres como mínimo
- Las páginas públicas y los comentarios solo incluyen el nombre y la foto de cada usuario

### Fixed
- El PDF de un post con «/» en el título daba error

### Tests
- Más de 440 pruebas automáticas

## Change - 2026-08-20 
### Fixed
Interfaz para dispositivos tablets arreglada, interfaz de usuario mejorada.


## [1.2.0] - 2026-07-16
### Added
- Interfaz de Usuario Mejorada
    1. Layout general de la página (TopBar + Footer)
    2. Accesibilidad a las secciones de la página 
    3. Optimización de renderizado de contenido 
    4. Descarga en PDF el contenido del post
### Changed
- El onboarding ahora tiene 3 pasos en vez de 5

### Fixed
- El carrito se perdía al recargar la página

## [1.1.0] - 2026-07-08
Proyecto lleno de falencías internas, e interfaz de usuario poco accesible. 
