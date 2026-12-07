# Archivos eliminados — limpieza de la versión anterior

Fecha: 2026-12-07 · Rama: dev · Total: 91 archivos

Criterio: clases PHP sin referencias o que solo usaba la capa Legacy (rutas comentadas y dependencias de modelos inexistentes: Artwork, ArtworkImage, PostImage), y módulos React fuera del grafo de imports de las páginas que renderiza el backend.

Para recuperar cualquiera: `git checkout 729deea -- <ruta>`

## Backend (app/)

- `app/Casts/ConfigCast.php`
- `app/Console/Commands/CreateTestPost.php`
- `app/Console/Commands/SeedPostFormat.php`
- `app/DTO/ArticleConfig.php`
- `app/DTO/Config.php`
- `app/DTO/Exceptions/InvalidConfigExceptions.php`
- `app/Enums/ContentType.php`
- `app/Enums/ImageType.php`
- `app/Enums/PositionType.php`
- `app/Http/Controllers/Legacy/AdminController.php`
- `app/Http/Controllers/Legacy/ApiController.php`
- `app/Http/Controllers/Legacy/ArtworkController.php`
- `app/Http/Controllers/Legacy/ComentController.php`
- `app/Http/Controllers/Legacy/HomeController_old.php`
- `app/Http/Controllers/Legacy/IndexController.php`
- `app/Http/Controllers/Legacy/PostImageConfigController.php`
- `app/Http/Requests/Admin/WorkStoreRequest.php`
- `app/Http/Requests/StoreArtwork.php`
- `app/Http/Requests/StorePostRequest.php`
- `app/Http/Requests/UpdateArtwork.php`
- `app/Http/Requests/UpdatePostRequest.php`
- `app/Services/FileContentService.php`
- `app/Services/InertiaService.php`
- `app/Services/MarkdownService_old.php`

## Frontend (resources/js/)

### core/

- `resources/js/core/admin/InfoNav.tsx`
- `resources/js/core/admin/InfoSideBarLeft.tsx`
- `resources/js/core/admin/index.ts`
- `resources/js/core/auth/AuthButton.tsx`
- `resources/js/core/auth/LogoutButton.tsx`
- `resources/js/core/auth/SideBarLeft.tsx`
- `resources/js/core/auth/SideBarRight.tsx`
- `resources/js/core/coments/ComentsTitle.tsx`
- `resources/js/core/desktop/post-components.tsx`
- `resources/js/core/home/HomeContent.tsx`
- `resources/js/core/home/HomeEdition.tsx`
- `resources/js/core/home/HomeFooter.tsx`
- `resources/js/core/home/HomePanelPost.tsx`
- `resources/js/core/home/HomeSideBarRight.tsx`
- `resources/js/core/home/index.ts`
- `resources/js/core/library/BookCard.tsx`
- `resources/js/core/library/LibraryCard.tsx`
- `resources/js/core/library/LibraryContent.tsx`
- `resources/js/core/library/LibraryHeader.tsx`
- `resources/js/core/library/LibrarySideBarLeft.tsx`
- `resources/js/core/media/ImageForm.tsx`
- `resources/js/core/media/ImageFormEdit.tsx`
- `resources/js/core/post/ConfirmModal.tsx`
- `resources/js/core/post/PostContent.tsx`
- `resources/js/core/post/PostEdit.tsx`
- `resources/js/core/post/PostForm.tsx`
- `resources/js/core/post/PostProfile.tsx`
- `resources/js/core/post/PostSideBarLeft.tsx`
- `resources/js/core/post/index.ts`

### pages/

- `resources/js/pages/dashboard.tsx`
- `resources/js/pages/old/IMG_old/create.tsx`
- `resources/js/pages/old/IMG_old/edit.tsx`
- `resources/js/pages/old/IMG_old/index.tsx`
- `resources/js/pages/old/post_old/MizumeAdmin.tsx`
- `resources/js/pages/old/post_old/create.tsx`
- `resources/js/pages/old/post_old/edit.tsx`
- `resources/js/pages/old/post_old/library.tsx`
- `resources/js/pages/old/post_old/show.tsx`

### layouts/

- `resources/js/layouts/app/app-header-layout.tsx`
- `resources/js/layouts/app/blog-feature-card.tsx`
- `resources/js/layouts/app/blog-top-bar.tsx`
- `resources/js/layouts/app/local-search.tsx`
- `resources/js/layouts/app/panel-edit.tsx`
- `resources/js/layouts/auth/auth-card-layout.tsx`
- `resources/js/layouts/auth/auth-split-layout.tsx`

### components/

- `resources/js/components/animate-ui/components/community/flip-card.tsx`
- `resources/js/components/animate-ui/demo/components/community/flip-card.tsx`
- `resources/js/components/animate-ui/icons/icon.tsx`
- `resources/js/components/animate-ui/primitives/radix/collapsible.tsx`
- `resources/js/components/animate-ui/primitives/scrollbars/scrolbars.tsx`
- `resources/js/components/api-toast.tsx`
- `resources/js/components/app-header.tsx`
- `resources/js/components/appearance-dropdown.tsx`
- `resources/js/components/color-picker.tsx`
- `resources/js/components/coreIcon.tsx`
- `resources/js/components/modal-operation.tsx`
- `resources/js/components/number-input-with-progress.tsx`
- `resources/js/components/top/blog-top-header.tsx`
- `resources/js/components/top/blog-top-login.tsx`
- `resources/js/components/top/blog-top-routes.tsx`
- `resources/js/components/top/blog-top-title.tsx`
- `resources/js/components/top/index.ts`

### hooks/

- `resources/js/hooks/use-image-logic.tsx`
- `resources/js/hooks/use-is-in-view.tsx`
- `resources/js/hooks/use-mobile.tsx`
- `resources/js/hooks/use-toast.tsx`

### types/

- `resources/js/types/custom/author-index-types.ts`

## Rutas

- `routes/web.php`: eliminados los bloques comentados de ComentController, AdminController, ArtworkController y HomeController antiguo (y los dos grupos de middleware vacíos).
- `routes/api.php`: eliminado el `use` de ApiController y todas las rutas comentadas; solo queda `/user`.

## Pendiente (no se ha borrado)

- `app/Observers/EntityRevisionObserver.php`: no está registrado; decidir si registrarlo en EntityRevision o borrarlo.
- Comandos de datos fake: `MakeSlugFaker`, `MakeSlugAuthors`, `IndexRandomImage`, `IndexRandomAuthorsImatges`, `RemovedUsersFaker`.
- Primitivos shadcn sin uso en `components/ui/` (accordion, alert, badge, card, icon, navigation-menu, placeholder-pattern, select, slider, toggle, toggle-group).
- Tests del starter kit que dependen de la ruta `dashboard` (6 fallos previos).
