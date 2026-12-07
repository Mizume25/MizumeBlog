# Design System · MizumeBlog

Referencia de tokens CSS, layouts y componentes compartidos del frontend (React + Inertia + Tailwind v4).
Fuente de verdad: `resources/css/app.css` y `resources/js/{layouts,blocs,components,core}`.

---

## 1. Fundamentos

| Aspecto | Valor |
| :--- | :--- |
| Tailwind | v4, configurado en CSS (`@theme` / `@theme inline`), sin `tailwind.config.js` |
| Librerías UI | shadcn (`components/ui`, sobre `@base-ui/react`) + animate-ui (`components/animate-ui`, sobre Radix + `motion`) |
| Animación | `motion/react`, `tw-animate-css`, `tailwindcss-animate`, `animate.css` (clases `animate__*`) |
| Fuente | `--font-sans: 'Lexend'` (Google Fonts en `resources/views/app.blade.php`) |
| Modo oscuro | Clase `.dark` en `<html>` (`hooks/use-appearance.tsx`: `light` / `dark` / `system`). Variante: `@custom-variant dark (&:is(.dark *))` |
| Breakpoint propio | `--breakpoint-lg: 950px` (`lg:` **no** es 1024px) |
| Radio base | `--radius: 0.625rem` → `rounded-sm/md/lg/xl/2xl/3xl/4xl` son múltiplos (0.6 · 0.8 · 1 · 1.4 · 1.8 · 2.2 · 2.6) |
| Utilidad de clases | `cn()` de `@/lib/utils` (clsx + tailwind-merge) |
| Fondo de la app | `body { background-color: var(--app-bg) }` |

**Identidad visual**
- **Claro:** familia cálida crema / café / oro.
- **Oscuro:** familia nocturna índigo / violeta. En oscuro las capas suben en luminosidad: `app-bg` < `fourthary` < `secondary` < `primary`.

---

## 2. Tokens de color

Cada token se declara como variable CSS (`--x`) en `:root` y `.dark`, y se expone a Tailwind como `--color-x` → se usa como `bg-x`, `text-x`, `border-x`.

### 2.1 Paleta Mizume (la principal de la app)

| Token / clase | Uso | Claro | Oscuro |
| :--- | :--- | :--- | :--- |
| `mizume-primary` | Bloques, superficie más elevada | crema `hsl(48 75% 81%)` | `hsl(250 18% 21%)` |
| `mizume-primary-foreground` | Texto sobre primary | café oscuro | `hsl(250 30% 92%)` |
| `mizume-secondary` | Contenedores, chips, inputs, widgets | café `hsl(30 55% 30%)` | `hsl(252 25% 15%)` |
| `mizume-secondary-foreground` | Texto sobre secondary | blanco | blanco |
| `mizume-tertiary` | **Acento** (iconos, resaltes) | oro `hsl(53 100% 35%)` | violeta `hsl(258 75% 74%)` |
| `mizume-tertiary-foreground` | Texto sobre acento | blanco | casi negro |
| `mizume-fourthary` | Marcos / secciones (casi fondo) | = primary-foreground | `hsl(250 25% 9%)` |
| `mizume-fourthary-foreground` | Texto sobre fourthary | blanco | blanco |

> Ejemplo canónico (`BlogWidget`): `bg-mizume-secondary hover:bg-mizume-primary` + icono `text-mizume-tertiary`.

### 2.2 Botones semánticos (`btn-*`)

Pares `bg-btn-X` / `text-btn-X-foreground`:

| Token | Claro | Oscuro |
| :--- | :--- | :--- |
| `btn-primary` | `#f5edd8` / texto ámbar | (hereda claro) |
| `btn-secondary` | café muy oscuro / crema | (hereda claro) |
| `btn-tertiary` | blanco / café | (hereda claro) |
| `btn-danger` | `hsl(0 72% 55%)` | `hsl(0 65% 40%)` |
| `btn-success` | `hsl(142 100% 39%)` | `hsl(142 70% 25%)` |
| `btn-info` | `hsl(213 94% 52%)` (botón "Ver") | `hsl(213 80% 38%)` |
| `btn-warning` | `hsl(59 100% 50%)` | `hsl(38 90% 30%)` |

Todos los `*-foreground` de danger/success/info/warning son blanco (`--pure-color`).

### 2.3 Paleta extendida por pieza de UI

Valores propios en claro y oscuro, para afinar cada pieza sin tocar las demás.

| Grupo | Tokens | Dónde |
| :--- | :--- | :--- |
| **Card** | `card`, `card-foreground`, `card-header(-foreground)`, `card-muted(-foreground)`, `card-border`, `card-hover` | Tarjetas de obras, autores, posts |
| **Item** | `item`, `item-foreground`, `item-hover`, `item-active(-foreground)`, `item-border` | Segmentos, opciones de listbox, pestañas |
| **Tag** | `tag`, `tag-foreground`, `tag-accent(-foreground)` | Chips de datos |
| **Input** | `input`, `input-foreground`, `input-placeholder`, `input-border`, `input-focus` | Inputs y triggers de select |
| **Popover** | `popover`, `popover-foreground` | Dropdowns, listbox |
| **Header** | `header`, `header-foreground`, `header-muted` | Inset del sidebar, footer, cabeceras de panel |
| **Topbar** | `topbar`, `topbar-foreground` | Barra superior pública |
| **Sidebar** | `sidebar`, `sidebar-foreground`, `sidebar-primary(-foreground)`, `sidebar-accent(-foreground)`, `sidebar-border`, `sidebar-ring` | Sidebar principal |
| **Badge** | `badge`, `badge-foreground` | Insignias translúcidas |
| **Chart** | `chart-1` … `chart-5` | Claro: oro → café · Oscuro: violeta → índigo |

### 2.4 Globales shadcn

`background`, `foreground`, `primary(-foreground)`, `secondary(-foreground)`, `muted(-foreground)`, `accent(-foreground)`, `destructive`, `border`, `ring`.
Las usan los componentes de `components/ui` y `components/animate-ui`. `--background` = `--app-bg`.

### 2.5 Markdown (`md-*`)

Pensados para leerse **sobre `bg-mizume-secondary`**. Los usan `MarkdownRenderer` y el editor (`post-editor.css`).

| Token | Uso |
| :--- | :--- |
| `md-text` | Texto del cuerpo |
| `md-muted` | Texto secundario |
| `md-accent` | Enlaces, títulos, código inline (claro: `mizume-primary` · oscuro: `mizume-tertiary`) |
| `md-surface` | Bloques hundidos (code, citas) — `color-mix` translúcido |
| `md-border` | Bordes, separador de `h2`, tablas |

### 2.6 Otras variables

| Variable | Uso |
| :--- | :--- |
| `--app-bg` | Fondo global (claro `#2b1b0e`, oscuro `hsl(250 30% 5%)`) |
| `--bg-overlay` | Gradiente para oscurecer imágenes de fondo |
| `--background-image-blog` | `bg-blog` → `/IMG/Fondo.jpg` |
| `--pure-color` | Blanco puro, base de los foregrounds |

---

## 3. Clases CSS globales y hojas propias

### `app.css`

| Clase | Uso |
| :--- | :--- |
| `.title` | Título con sombra fuerte, blanco, truncado. Títulos sobre imágenes o fondos |
| `.btn-hover-scale` | Escala 105% al hover |
| `.form_title` | Título de formulario: negrita, `text-xl`, itálica, borde inferior |
| `._btn_secondary` | Botón café (colores **hex fijos**, no sigue el tema) |
| `.mizume-cookie-banner` | Overrides del banner GDPR (los botones usan `mizume-secondary`) |

### Hojas específicas

| Archivo | Contenido |
| :--- | :--- |
| `css/post-editor.css` | Tema de Milkdown/Crepe dentro de `.post-editor`, mapeado a `mizume-fourthary` + `md-*`. Top bar sticky |
| `css/HomeMain.module.css` | `.featuredPost`: tarjeta destacada con imagen en `::before` (`--bg-image`, `--bg-format-x/y`), zoom al hover |
| `css/AnimateCSS.module.css` | `.loading` / `.char` (texto letra a letra de `Loading`) y `.shimmer` (skeleton). Respeta `prefers-reduced-motion` |

---

## 4. Layouts

Todos en `resources/js/layouts/`. El layout público y del panel es **`BlogLayout`**. Los layouts `app-layout` / `app-sidebar-layout` vienen del starter kit y no los usa ninguna página.

| Layout | Archivo | Cómo se usa | Qué aporta |
| :--- | :--- | :--- | :--- |
| **BlogLayout** | `app/blog-layout.tsx` | Envolviendo la página: `<BlogLayout routes={...}>` (26 páginas) | `CookieBanner`, `LangSwitchOverlay` y `BlogSidebar` (SidebarProvider + sidebar animate-ui + inset) |
| **BlogShow** | `app/blog-show.tsx` | **Dentro de BlogLayout** | Vista de detalle con `header`, `subheader`, `aside` a la derecha (plegable en lg+, `Sheet` en móvil). `asideWidth` por defecto `23rem`. `BlogShowTrigger` abre el aside en móvil |
| **WorkShowLayout** | `app/work-show-layout.tsx` | Persistente: `Page.layout = WorkShowLayout` (works/show/*) | Card del work, pestañas, aside. Las páginas rellenan huecos con `useWorkShowSlots({ aside, top, headerExtra, headerAction, head })` |
| **WorkShopLayout** | `app/workshop-layout.tsx` | Persistente (panel/workshop/*) | `WorkShopHeader` con pestañas + `counts` |
| **BackofficeLayout** | `app/backoffice-layout.tsx` | Persistente (panel/backoffice/*), solo admin | `BackofficeHeader` con pestañas + `counts` |
| **SettingsLayout** | `settings/layout.tsx` | Envolviendo la página (settings/*) | Caja `bg-mizume-primary rounded-2xl` + navegación lateral |
| **AuthLayout** | `auth-layout.tsx` → `auth/auth-simple-layout.tsx` | Envolviendo la página (auth/*) | Columna centrada `max-w-sm` con logo, título y descripción |
| **FlashHandler** | `app/FlashHandler.tsx` | Montado **una vez** en `app.tsx` | `Toaster` global (sonner, `top-right`, 3.5 s). Lee `flash.success/error/warning` en cada respuesta del router |

**Patrón de layout persistente**: la página declara `Page.layout = XLayout`. Inertia lo mantiene montado entre pestañas y solo cambia `{children}`. El layout traduce `usePage().component` a la pestaña activa con `COMPONENT_TAB` y navega con `TAB_ROUTE`.

---

## 5. Componentes compartidos

### 5.1 Bloques (`resources/js/blocs/`)

Piezas de composición de página.

| Export | Archivo | Uso |
| :--- | :--- | :--- |
| `BlocContent`, `BlocMain`, `BlocTopLeft`, `BlocTopRight`, `BlocSection`, `BlocLabel` | `bloc-filter.tsx` | Estructura de vistas indexadas y formularios (secciones con título e icono, etiquetas) |
| `BlocTabs` | `bloc-manage-info.tsx` | Pestañas controladas con indicador deslizante e insignias (`badges`). Trabajan con el **valor**, no con el label |
| `BlocSelectTabs` | `bloc-manage-info.tsx` | Mismas props que `BlocTabs`, en forma de select (**móvil**) |
| `BlocSectionPage`, `findSectionIndex` | `bloc-manage-info.tsx` | Paginador de secciones (`numbers` / `names`) |
| `BlocPostReader`, `usePostReader` | `bloc-post-reader.tsx` | Lector de post: cabecera, secciones con transición, índice y progreso (va dentro de `BlogLayout`) |
| `BlocTurtleMessage` | `bloc-turtle.tsx` | **Estado vacío / error / carga** con la tortuga: `<BlocTurtleMessage status="smile" text={...} />` |
| `BlocComents` | `bloc-post.tsx` | Sección de comentarios de un post |
| `InfoPanel`, `InfoTable`, `InfoLastPost`, `InfoTagsContent`, `InfoWritingRhythm`, `InfoProgresBar`, `InfoCurrentActivity` | `bloc-info.tsx` | Métricas y tabla de posts del taller (tabla en desktop, tarjetas en móvil) |
| `InfoUsersTable` | `bloc-users.tsx` | Tabla de usuarios del backoffice (misma estructura que `InfoTable`) |

### 5.2 Utilidades de escritorio (`core/desktop/utils-components.tsx`)

El archivo más reutilizado: 11 imports.

| Export | Uso |
| :--- | :--- |
| `BlogTopUtil`, `BlogTopUtilLeft`, `BlogTopUtilRight` | Barra superior de utilidades de una vista |
| `BlogItems<T>` | Rejilla genérica de tarjetas |
| `BlogCardWork` | Tarjeta de obra |
| `FilterSearch` | Buscador con botón de filtrar |
| `FilterOrderBy` | Selector de orden (fecha / alfabético) — works, authors, works/show |
| `BlogProfile` | Avatar con inicial y color estable calculado a partir de `seed` (360 tonos HSL) |
| `DATA_ENTITIES`, `ChangeKey` | Etiquetas traducidas de entidades (work / author / post) |

Otros de `core/desktop/`:
- `workshop-components.tsx`: `WorkShopHeader`, `WorkShopMain`, `WorkShopPostsMain`, `WorkShopPostActions`.
- `backoffice-components.tsx`: `BackofficeHeader`, `BackofficePending`.
- `work-show-components.tsx`: `PageProgress`, `Article`, `SmoothCollapse`, `PostsList`, `PostsFilterHeader`, `PostHeader`, `PostSections`, `PostSidebar`, `WorkShowAsideBack`.

### 5.3 Formularios

| Componente | Archivo | Uso |
| :--- | :--- | :--- |
| `FormField` | `components/form-label.tsx` | Campo con etiqueta y estilos comunes |
| `InputError` | `components/input-error.tsx` | Error de campo. Traduce las claves de `lib/schema-messages`; los errores del servidor se muestran tal cual |
| `LangFields` | `components/lang-fields.tsx` | Campos traducibles con pestañas ES / EN / Por defecto (`name.es`, `name.en`…). Salta a la pestaña con errores al enviar |
| `LangTabs`, `orderLangTabs`, `LANG_NAMES` | `components/lang-tabs.tsx` | Pestañas de idioma (BlocTabs en desktop, BlocSelectTabs en móvil) |
| `HelpForms` | `components/help-forms.tsx` | Acordeón de ayuda de un formulario |
| `ConsentTerms` | `components/consent-terms.tsx` | Un checkbox por término de consentimiento (`accept_terms`). Va encima de los botones |
| `RevertButton` | `components/revert-buttono.tsx` | Botón de revertir / resetear |
| `WorkForm`, `AuthorForm`, `MediaForm`, `PostForm`, `ConsentTermForm` | `core/forms/` | Formularios de entidad. Exponen un handler por ref: `reset()` + pintar errores del FormRequest. Los textos los pone cada página (`*_PAGES`) |
| `StatusBadge` | `core/forms/work-form.tsx` | Badge de estado de una obra |

### 5.4 Listas, navegación y feedback

| Componente | Archivo | Uso |
| :--- | :--- | :--- |
| `Pagination` | `components/paginator.tsx` | Paginación Inertia (`only = ['paginated']` por defecto, `preserveState` opcional) |
| `PinnedList<T>`, `PinnedWorkItem` | `components/pinedlist.tsx` | Lista con destacados reordenables (drag, teclado) + no destacados paginados y buscador |
| `FlipWork` | `components/flip-work.tsx` | Tarjeta de obra con dos caras |
| `LocaleBadges` | `components/locale-badges.tsx` | Una pastilla por idioma: ✓ si existe, ✗ tachada si falta |
| `Loading` | `components/ui/loading.tsx` | Tortuga de carga + texto animado letra a letra |
| `LangSwitchOverlay` | `components/lang-switch-overlay.tsx` | Velo esmerilado durante el cambio de idioma |
| `LanguagueSwitch` | `components/languague-switch.tsx` | Interruptor ES / EN del sidebar |
| `BlogToggler` | `components/ui/blog-toggler-.tsx` | Ciclo de tema light → dark → system |
| `Heading`, `HeadingSmall`, `TextLink` | `components/` | Títulos de sección y enlace de texto |

### 5.5 Contenido Markdown (`core/post/`)

| Componente | Uso |
| :--- | :--- |
| `MarkdownRenderer` | Render del `.md` con tokens `md-*`. `selectedId` resalta un nodo del índice |
| `PostEditor` | Editor visual (Milkdown/Crepe) + modo Markdown sobre la misma cadena. Estilos en `post-editor.css` |
| `PostMediaDialog` | Diálogo para subir e insertar imágenes en la galería del post |

### 5.6 Primitivas UI

| Carpeta | Contiene | Cuándo |
| :--- | :--- | :--- |
| `components/ui/` (shadcn, base-ui) | `button`, `input`, `label`, `dialog`, `select`, `checkbox`, `switch`, `tooltip`, `separator`, `skeleton`, `breadcrumb`, `collapsible`, `sonner`… | Primitivas por defecto |
| `components/animate-ui/components/` | `buttons/button`, `radix/sidebar`, `radix/sheet`, `radix/dropdown-menu`, `animate/tooltip`, `community/motion-carousel` | Sidebar del blog, sheets, menús y botones con animación |

**Button (`components/ui/button`)**
- Variantes: `default`, `outline`, `secondary`, `ghost`, `destructive`, `link`.
- Tamaños: `xs`, `sm`, `default` (h-8), `lg`, `icon`, `icon-xs`, `icon-sm`, `icon-lg`.
- Base `rounded-2xl`.

**Button (animate-ui)**
- Variantes: `default`, `accent`, `destructive`, `outline`, `secondary`, `ghost`, `link`.
- Tamaños: `sm`, `default` (h-9), `lg`, `icon`, `icon-sm`, `icon-lg`.
- Base `rounded-md`.

Para acciones semánticas (ver / editar / borrar / confirmar) se usan las clases `bg-btn-*` sobre cualquiera de los dos.

---

## 6. Convenciones

- **Colores:** usar siempre tokens (`bg-mizume-*`, `bg-btn-*`, `text-md-*`…). No poner hex ni hsl sueltos: tienen que cambiar con `.dark`.
- **Textos:** nunca literales en los componentes. Salen de `constants/*-constants.ts` como `{ es, en }` y se eligen con `useLangStore((l) => l.lang)`.
- **Responsive:** pestañas con `BlocTabs` en desktop y `BlocSelectTabs` en móvil. Tablas en desktop y tarjetas en móvil. Recuerda que `lg` = 950px.
- **Estados vacíos:** usar `BlocTurtleMessage`. **Carga:** usar `Loading` o `.shimmer` / `Skeleton`.
- **Movimiento:** respetar `useReducedMotion()` (motion) y `prefers-reduced-motion` en CSS.
- **Notificaciones:** con `redirect()->with('success'|'error'|'warning', ...)` en Laravel, `FlashHandler` las muestra. No montar otro `Toaster`.

---

## 7. Deuda conocida

- Hay dos `Button` y dos `Sidebar` (shadcn y animate-ui) con API y radios distintos.
- `--radius-sm/md/lg` está definido dos veces: `@theme` (−2px / −4px) y `@theme inline` (multiplicadores). Manda el segundo.
- `@layer base` aparece dos veces. La regla `border-color: var(--color-gray-200)` es legado de v3.
- `@fontsource-variable/inter` se importa pero no se usa (la fuente es Lexend). `app.blade.php` además carga `instrument-sans`.
- `._btn_secondary` usa hex fijos y no responde al modo oscuro.
- En `.dark` no se redefinen `btn-primary`, `btn-secondary` ni `btn-tertiary`.
- Componentes shadcn sin uso: `accordion`, `alert`, `badge`, `card`, `navigation-menu`, `select`, `slider`, `toggle-group`, `placeholder-pattern`, `ui/icon`, y también `app-logo`.
- Layouts del starter kit sin uso: `app-layout`, `app-sidebar-layout` y los `app-*`, `nav-*` asociados.
