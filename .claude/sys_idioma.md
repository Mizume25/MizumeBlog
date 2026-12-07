## sys_idioma — Idiomas del contenido de los posts

Aplicado (2026-12-05). Ningún idioma es "el bueno": un post escrito solo en inglés se lee y se edita igual que uno escrito solo en castellano.

### Archivos en disco (sin cambios)

| Idioma | Contenido | Índice |
|---|---|---|
| `es` (base) | `content.md` | `index.json` |
| `en` | `content_en.md` | `index_en.json` |

- Carpeta de un article de obra: `blog/{user.uuid}/{post.code}/` · de autor: `authors/{post.code}/` (disco `local` = `storage/app/private`).
- Legality / policies / community: `legality/{code}/`, `policies/{code}/`, `{code}/Mizumeblog`.
- El castellano sigue sin sufijo (`DEFAULT_LOCALE`), pero **ya no tiene prioridad** al leer ni al editar. Simetrizar (`content_es.md`) se descartó: obligaría a mover los archivos existentes.

### Cómo se elige el archivo (`content.md` o `content_en.md`)

Dos pasos: primero el **idioma** (cookie y qué archivos existen) y después el **nombre de archivo** de ese idioma. Todo en `app/Services/MarkdownService.php`.

**1. Idioma activo.** El middleware `SetLocale` lee la cookie `lang`. Si vale `es` o `en`, lo fija con `App::setLocale()`; si no hay cookie, se usa el idioma por defecto de la app.

**2. Del idioma al nombre: `localePaths()`.** Recibe la ruta base sin extensión (`blog/{uuid}/{code}/content`) y añade el sufijo. Solo el castellano (`DEFAULT_LOCALE`) va sin sufijo; cualquier otro idioma lleva `_{código}`.

```php
$suffix = $locale === self::DEFAULT_LOCALE ? '' : "_{$locale}";
// es → content.md    / index.json
// en → content_en.md / index_en.json
```

**3. Qué archivo se usa en cada caso**

| Acción | Método | Qué hace |
|---|---|---|
| Leer (lector) | `build()` → `resolvePaths()` → `localized()` | Usa el archivo del idioma activo si existe. Si no: en un article, el de otro idioma que exista; en legality / policies / community, error (`strict`) |
| Editar (autor) | `source()` | El texto sale del idioma que exista (igual que al leer) y avisa con `is_fallback` / `fallback_locale`. La `version` es siempre la del archivo del idioma **activo** |
| Guardar | `save()` | Escribe en el archivo del `locale` que envía el editor, con su índice al lado. El otro idioma no se toca |
| Etiquetas ES / EN | `locales()` | Comprueba si existe el archivo de cada idioma de `app.available_locales` |

**4. Orden de respaldo: `existingLocale()`.** Devuelve el primer idioma con archivo, o `null` si no hay ninguno.

```php
$candidates = array_unique([app()->getLocale(), ...config('app.available_locales')]);
// interfaz en es → busca es, en
// interfaz en en → busca en, es
```

**Ejemplo: post escrito solo en inglés** (en disco solo hay `content_en.md`)

| Interfaz | Lee | El editor carga | Al guardar |
|---|---|---|---|
| `en` | `content_en.md` | `content_en.md` | sobrescribe `content_en.md` |
| `es` | `content_en.md` (respaldo) | `content_en.md`, con el aviso "se ha cargado el texto en inglés" | crea `content.md` (nace la versión en castellano) |

En el último caso el archivo aún no existe, así que la versión que lleva el editor es `new` (`NEW_VERSION`). Si alguien crea ese archivo mientras tanto, el guardado devuelve 409 en lugar de pisarlo.

### Elegir / crear la versión en el editor (ES / EN)

El autor elige qué versión edita **sin cambiar el idioma de la web**: selector `EditorVersions` (`work-show-components.tsx`) encima del editor, en `pages/works/show/post.tsx`.

- Versión existente → botón con su código (la activa, resaltada). Versión que falta → botón **`+ EN`** / **`+ ES`** que la crea.
- Al pulsar: `router.reload({ only: ['source'], data: { edit_locale } })`. `?edit_locale` queda en la URL, así las recargas tras guardar siguen en esa versión.
- `WorkPostController::show` valida `edit_locale` contra `app.available_locales` (si no es válido, se ignora) y llama a `MarkdownService::source($post, $editLocale)`. Sin él, la versión es la del idioma de la interfaz.
- Versión que falta: `source()` carga el texto del otro idioma como base para traducir (`is_fallback`, `fallback_locale`, `version = 'new'`). Al guardar nace el archivo de esa versión.
- Aviso: `DATA.editor.fallback(from, to)` nombra las dos versiones. Textos del selector en `DATA.editor.versions`.
- Borradores por versión (`usePostEditor`, key `postId:locale`): cambiar de versión no pierde lo escrito en la otra.

### Respaldo de idioma (`MarkdownService`)

| | Antes | Ahora |
|---|---|---|
| Leer (`build`) | falta el activo → castellano (un post solo en inglés salía **vacío** en es) | falta el activo → el primer idioma que exista, en cualquier sentido |
| Editar (`source`) | respaldo solo en → es; con la interfaz en es se veía el editor vacío | carga el texto del idioma que exista y devuelve `fallback_locale` |
| Guardar (`save`) | archivo del idioma activo | igual: el otro idioma no se toca |

- `existingLocale()`: orden de búsqueda = idioma activo y después `config('app.available_locales')`.
- `basePaths()`: rutas sin sufijo de cada tipo de post (lo comparten `resolvePaths` y `locales`).
- Los article usan respaldo (`strict: false`). El contenido del sitio (legality, policies, community) sigue siendo `strict`: debe existir en todos los idiomas.
- `source()` devuelve `{ content, locale, is_fallback, fallback_locale, version }`. El aviso del editor nombra el idioma cargado: `DATA.editor.fallback(from)` en `work-show-constants.ts`.

### Etiquetas ES ✓ / EN ✗

- `MarkdownService::locales(Post)` → `['es' => bool, 'en' => bool]` según los archivos que existen.
- Componente `components/locale-badges.tsx` (`LocaleBadges`): verde con ✓ si existe, atenuada y tachada con ✗ si falta.
- Dónde se calcula y se pinta:

| Vista | Backend | Frontend |
|---|---|---|
| Tabla del taller | `PanelController::posts` → `->through()` añade `locales` | `blocs/bloc-info.tsx` (escritorio y móvil) |
| Lista de posts de la obra | `WorkController::show` → `->through()` | `PostItem` en `work-show-components.tsx` |
| Cabecera del post | `WorkPostController::show` → prop `locales` | `pages/works/show/post.tsx` (para todos, no solo el autor) |

- Solo se miran los posts de la página visible (paginación). En el taller se carga `user:id,uuid,name`: la carpeta lleva el uuid.
- Al guardar, `use-post-editor` recarga `["build", "source", "locales", "flash"]`: si nace una versión, su etiqueta pasa a ✓.
- Tipo `PostLocales` en `types/definitions.ts`; `PostRecord.locales?` y `WorkShowPostProps.locales`.

### Mensaje al guardar

`updateContent` devuelve `{ version, message }`. `message` = `lang/{es,en}/entities.php › posts.content`, en el idioma de la interfaz (cookie `lang`) y nombrando la versión guardada (`posts.languages.{locale}`).

### Tests

`tests/Feature/PostLocalesTest.php` (post solo en inglés leído / editado en es, etiquetas en las tres vistas) y `tests/Feature/PostContentSaveTest.php` (guardado, 409, 403, 422, mensaje es/en). Usan `Storage::fake('local')`.

- Las peticiones JSON de los tests solo envían cookies con `withCredentials()`.

### Pendiente / ideas

- El editor (`PostEditor.tsx`) tiene sus propios textos (Guardar, Guardando…) repetidos de `work-show-constants`.
- Lectura con respaldo: el lector no recibe aviso de "estás leyendo la versión en otro idioma"; solo lo indican las etiquetas.
- Al añadir un idioma a `app.available_locales`, `locales()`, el respaldo y `LocaleBadges` lo recogen solos; faltan sus textos en `locale-badges.tsx`, `posts.languages` y `DATA.editor.fallback`.
