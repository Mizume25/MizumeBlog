# Términos de aceptación por entidad (borrador)

> **Textos vigentes:** `database/recipes/consent-terms.json` (se instalan con `app:create-user` y `app:site-content`). Este documento es el borrador original.

Propuesta de textos para `consent_terms.body` (`{es, en}`). Cada punto es **un checkbox**, escrito en primera persona para que el usuario lo lea como algo que confirma. Ver el diseño en `CLAUDE.md` → `terminos_de_aceptacion`.

> **Decisión pendiente.** Hoy Work, Author y Tag comparten un solo contexto (`entity_contribution`). Si quieres términos **propios de cada entidad** (los apartados 3, 4 y 5), hace falta separarlo:
> - **Opción A:** contextos `work_contribution`, `author_contribution` y `tag_contribution`. Los términos comunes se repiten en los tres, y cada uno lleva su `*_terms_accepted_at`, o una tabla `user_id + context + accepted_at`.
> - **Opción B:** dejar `entity_contribution` solo con los comunes y poner los específicos en la guía (`WorkGuide`), sin checkbox.
>
> Recomiendo **B**: menos checkboxes y menos estado que guardar. Los específicos son más una guía de cómo hacer la ficha que una condición.

---

## 1. Publicación (`post_create`, en cada post)

1. **Autoría**
   - es: Confirmo que este contenido es mío o que tengo permiso para publicarlo.
   - en: I confirm this content is my own or that I have permission to publish it.
2. **Responsabilidad**
   - es: Soy responsable de lo que publico: opiniones, afirmaciones, imágenes y enlaces.
   - en: I am responsible for what I publish: opinions, claims, images and links.
3. **Contenido de terceros**
   - es: Las imágenes y citas de otras personas las uso con permiso o como cita, indicando su origen.
   - en: I use other people's images and quotes with permission or as quotations, stating their source.
4. **Normas de la comunidad**
   - es: Mi publicación no contiene acoso, discurso de odio ni contenido ilegal, y aviso de los spoilers.
   - en: My post contains no harassment, hate speech or illegal content, and I flag spoilers.
5. **Moderación**
   - es: Entiendo que la moderación puede ocultar o retirar mi publicación si incumple estas condiciones.
   - en: I understand moderators may hide or remove my post if it breaks these conditions.

**Solo si el post trata sobre un autor** (biografía). Requiere un contexto `post_author` o filtrarlo en el formulario según `author_id`:

6. **Persona real**
   - es: Hablo de una persona real: no publico datos privados ni información sin contrastar.
   - en: I am writing about a real person: I don't publish private data or unverified information.

---

## 2. Comunes a todas las fichas (`entity_contribution`: Work, Author, Tag)

1. **La ficha es de la comunidad**
   - es: Entiendo que la ficha es de la comunidad: crearla o editarla no me da su propiedad ni permisos sobre ella.
   - en: I understand the entry belongs to the community: creating or editing it gives me no ownership or permissions over it.
2. **Neutralidad**
   - es: Aporto datos neutros y verificables. Mis opiniones van en mi publicación, no en la ficha.
   - en: I provide neutral, verifiable data. My opinions go in my post, not in the entry.
3. **Revisión e historial**
   - es: Mis aportaciones pueden ser revisadas, modificadas o revertidas, y quedan en el historial con mi usuario.
   - en: My contributions may be reviewed, changed or reverted, and they stay in the history under my username.
4. **Licencia** — *decisión legal pendiente* (por ejemplo, CC BY-SA 4.0, como Wikipedia).
   - es: Publico mis aportaciones a las fichas bajo la licencia [LICENCIA] del sitio.
   - en: I release my contributions to entries under the site's [LICENSE] licence.

---

## 3. Work

1. **Duplicados**
   - es: He comprobado que la obra no existe ya (título, abreviatura o un título parecido).
   - en: I checked the work doesn't already exist (title, abbreviation or a similar title).
2. **Sinopsis propia**
   - es: La sinopsis está escrita con mis palabras: no copio la oficial ni la de otras webs.
   - en: The synopsis is written in my own words: I don't copy the official one or other websites'.
3. **Portadas**
   - es: Las portadas son de una edición oficial y solo sirven para identificar la obra.
   - en: Covers come from an official edition and are only used to identify the work.

---

## 4. Author (persona real: más protección)

1. **Datos públicos**
   - es: Solo uso datos públicos y contrastados sobre el autor.
   - en: I only use public, verified information about the author.
2. **Sin datos privados**
   - es: No incluyo datos privados: contacto, domicilio, familia o vida personal que no sea pública.
   - en: I don't include private data: contact details, address, family or personal life that isn't public.
3. **Foto**
   - es: La foto es pública y solo sirve para identificar al autor.
   - en: The photo is public and is only used to identify the author.
4. **Revisión y reclamación**
   - es: Entiendo que toda propuesta sobre un autor pasa por revisión y que el autor real puede reclamar su ficha.
   - en: I understand every proposal about an author is reviewed and that the real author can claim their entry.

---

## 5. Tag

1. **Descriptiva, no valorativa**
   - es: La etiqueta describe (género, tema, formato), no valora (por ejemplo, «obra maestra»).
   - en: The tag describes (genre, theme, format); it doesn't judge (e.g. "masterpiece").
2. **Sin sinónimos**
   - es: He comprobado que no existe ya una etiqueta igual o sinónima.
   - en: I checked there isn't already an identical or synonymous tag.
3. **Mismo significado en ambos idiomas**
   - es: El nombre en español y en inglés significa lo mismo.
   - en: The Spanish and English names mean the same thing.

---

## Notas

- **Pocos checkboxes.** Si hay demasiados, se marcan todos sin leer. Lo ideal son 3 o 4 por formulario.
- **La licencia (2.4) es lo único con peso legal real.** Sin ella, reutilizar o revertir aportaciones de terceros queda en zona gris. Conviene decidirla antes de abrir las fichas a usuarios.
- **Cambiar un texto vuelve a pedir la aceptación** (por `updated_at`). Para corregir una errata sin forzarlo, usa `saveQuietly()` con `timestamps = false`, o edítalo directamente en la base de datos.
