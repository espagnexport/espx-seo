# AGENTS.md

Guía para asistentes de código que trabajen en **Espx SEO**, un plugin de WordPress y WooCommerce de EspagnExport. La raíz del repositorio es la carpeta del plugin.

## Qué hace

Aplica las recomendaciones de los dos ebooks «Fundamentos de SEO para ecommerce» (WordPress.com): metadatos, indexación, facetas, datos estructurados, catálogo, contenido citable por IA, auditoría, redirecciones y un checklist de 88 acciones manuales. Cada ajuste y cada acción cita su origen, por ejemplo `V1 p.75` (volumen 1, página 75). No inventes referencias: si algo no sale de los ebooks, déjala vacía.

Requisitos: PHP 8.1, WordPress 6.4. WooCommerce es opcional: todo debe funcionar sin él.

## Estructura

| Ruta | Contenido |
|---|---|
| `espx-seo.php` | Cabecera, constantes y cargador de clases. Arranca en `after_setup_theme`. |
| `includes/class-plugin.php` | Carga los módulos. `Plugin::woo()`, `Plugin::conflict()`, `Plugin::cap()`. |
| `includes/class-fields.php` | Definición de **todos** los ajustes y metadatos: de aquí salen el formulario, la sanitización y los valores por defecto. |
| `includes/class-options.php` | Lectura y escritura de ajustes (una sola opción, `espx_seo`). |
| `includes/class-languages.php` | Traducciones y compatibilidad con Bogo, Polylang y WPML. |
| `includes/class-key-pages.php` | Reconoce Quiénes somos, Contacto, Privacidad, Devoluciones, Envíos y Preguntas frecuentes. |
| `includes/class-installer.php` | Tablas propias y migraciones. |
| `includes/class-updater.php` | Actualizaciones desde las *releases* de GitHub. |
| `includes/class-support.php` | Utilidades: rutas, recortes, metadatos, JSON-LD. |
| `includes/modules/` | Lo que afecta a la web pública, un archivo por tema. |
| `includes/admin/` | Pantallas del panel, ficha de cada contenido, auditoría y checklist. `class-access.php` prueba el acceso de los bots, `class-assistant.php` pide sugerencias a la IA, `class-reader.php` muestra lo que lee un asistente y `class-site-editor.php` pone el panel del editor del sitio. |
| `assets/` | JavaScript y CSS escritos a mano, sin compilación ni dependencias. |
| `languages/` | `.pot`, `.po` y los `.mo` y `.l10n.php` generados. |

`Espx\SEO\Modules\Facet_Sitemap` está en `includes/modules/class-facet-sitemap.php`.

Datos: opciones `espx_seo*`, metadatos `_espx_*` y tablas `{prefijo}espx_{redirects,notfound,searches,visits,audit}`. Todo dato nuevo debe borrarse también en `uninstall.php`.

## Comandos

```bash
composer install && npm install   # solo la primera vez
composer lint             # estándar de WordPress: debe dar 0 errores y 0 avisos
composer fix              # corrige el formato
php -l archivo.php        # sintaxis
npm run lint              # JavaScript y CSS: también 0 errores
```

No hay pruebas automáticas. Comprueba los cambios en un WordPress local con `WP_DEBUG` y `WP_DEBUG_LOG` activos, con y sin WooCommerce, y revisa que `debug.log` quede limpio.

## Reglas

**Código**
- Sigue los [estándares de WordPress](https://developer.wordpress.org/coding-standards/). Los comentarios y la documentación de las funciones van en español.
- Escapa toda salida (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`) y sanitiza toda entrada. En los formularios del panel usa `Menu::form()` y `Menu::guard()`, que se ocupan del nonce y del permiso.
- En las consultas SQL usa `$wpdb->prepare()`, con `%i` para los nombres de tabla.
- Una excepción `phpcs:ignore` siempre indica la regla concreta y el motivo.
- No añadas dependencias ni librerías externas al plugin sin acordarlo antes.

**Textos**
- El texto original del código va en **inglés**, dentro de `__()`, `_n()`, `esc_html__()`… con el dominio `espx-seo`. Nunca escribas español directamente en el código.
- Traduce cada texto nuevo al español y al francés en el mismo cambio (ver «Traducciones»).
- Usa frases completas con marcas (`%s`, `%1$d`) y un comentario `translators:`. No unas trozos de frase.
- No guardes en la base de datos textos ya traducidos: guarda un código y redacta al mostrar (ejemplo: `Audit::problem()`). No compares nunca por el texto visible.
- Los textos de JavaScript se pasan desde `Menu::assets()` en `espxSeo.text`.

**Comportamiento**
- Si hay otro plugin SEO activo, los módulos que escriben en `<head>`, el sitemap o el marcado no se cargan. No lo cambies.
- Amplía los datos estructurados de WooCommerce; no los dupliques.
- No prometas citas ni posiciones en asistentes de IA: ninguna empresa publica sus criterios. Muestra hechos comprobables, no una nota inventada.
- `llms.txt`, el marcado «para IA» y las páginas en serie se han descartado a propósito.
- La IA solo propone (`Assistant`): nunca guarda ni publica. Usa el cliente de WordPress (`wp_ai_client_prompt`), sin claves ni proveedores propios. No le pidas precios, existencias, plazos, valoraciones ni identificadores. Todo lo que devuelve pasa por `Support::plain()` y `Fields::sanitize()`, y en JavaScript se muestra con `textContent`.
- El filtro `espx_seo_ai_models` permite indicar los modelos preferidos.
- No guardes direcciones IP ni datos personales de los visitantes.
- No bloquees en `robots.txt` nada que lleve `noindex`, ni combines `noindex` con un canonical a otra URL.
- Para rutas y redirecciones usa `Languages::home()` y `Support::path()`. `home_url()` cambia con el idioma cuando hay un plugin multilingüe.
- No llames a `Fields` ni a `Options` antes de `after_setup_theme`: WordPress avisa de que las traducciones se cargan demasiado pronto.

**Editor de bloques y temas FSE**
- Prueba cada cambio con un tema de bloques y con uno clásico.
- Lee el contenido guardado con `Support::expand()` o `Support::plain()`: resuelven los patrones y no pierden el texto de ningún bloque.
- Todo lo que se añade a `the_content` se protege con `Support::in_main()` (bucles y extractos) y `Support::placed()` (no repetir lo colocado a mano en una plantilla).
- Los atributos que se añaden a bloques del núcleo (`espxNoSnippet`) se guardan solo en el comentario del bloque y se aplican al pintar: el contenido sigue siendo válido sin el plugin.
- Los bloques de productos no llaman a todos los ganchos de las plantillas clásicas de WooCommerce. Los listados se filtran en `query_loop_block_query_vars`.
- El editor de entradas usa la caja de `Metabox`; el editor del sitio, el panel de `Site_Editor`. No cargues los dos a la vez: la caja pisaría los cambios del panel.

## Tareas frecuentes

- **Añadir un ajuste:** una línea en `Fields::tabs()`. Forma: `clave => array( tipo, etiqueta, ayuda, por defecto, opciones, referencia, traducible )`. Se lee con `Options::get()`, `Options::on()` o, si lo ven los visitantes, `Options::t()`.
- **Añadir un metadato:** igual, en `Fields::meta()`. Se lee con `Support::meta()`. Si es un texto de categoría, añádelo también a `Languages::TERM_META`; si es un texto de contenido, a `wpml-config.xml`.
- **Añadir una acción al checklist:** `self::add()` en `class-checklist-items.php`. Si se puede comprobar, pon `check => nombre` y crea `c_nombre()` en `class-checklist-checks.php`, que devuelve `ok()`, `review()`, `fail()` o `wait()`.
- **Cambiar una tabla:** edita `Installer::tables()` y sube `Installer::DB`.

## Traducciones

Con [WP-CLI](https://wp-cli.org/), desde la raíz:

```bash
wp i18n make-pot . languages/espx-seo.pot --domain=espx-seo
wp i18n update-po languages/espx-seo.pot languages
# Traduce las entradas vacías o marcadas «fuzzy» de los dos .po
wp i18n make-mo languages
wp i18n make-php languages
```

No edites a mano los `.mo` ni los `.l10n.php`. Conserva sin traducir las variables `%title%`, `%term%`, `{done}` y los shortcodes `[espx_…]`. En francés se trata de *vous* y se usa espacio duro antes de `: ; ? !` y dentro de « ». En español, de *tú*.

## Publicar una versión

1. Cambia el número en **tres** sitios: cabecera `Version` y constante `ESPX_SEO_VERSION` de `espx-seo.php`, y `Stable tag` de `readme.txt`.
2. Añade en `readme.txt`, bajo `== Changelog ==`, un apartado `= X.Y.Z =` con los cambios. Es lo que verán los usuarios.
3. Pasa `composer lint` y regenera las traducciones si han cambiado los textos.
4. Sube los cambios a `main`.

La acción `.github/workflows/release.yml` crea la *release* `vX.Y.Z` con el archivo `espx-seo.zip`. Las webs la detectan en la siguiente comprobación de WordPress. Si los tres números no coinciden, la acción falla y no publica nada. Subir a `main` sin cambiar el número no publica.

- No cambies el nombre del archivo `espx-seo.zip`, la carpeta `espx-seo/` que contiene ni la cabecera `Update URI`: las webs instaladas dejarían de actualizarse.
- No reutilices un número ya publicado. Para corregir un error, publica otra versión.
- Los archivos de desarrollo nuevos se añaden a `.gitattributes` con `export-ignore`.
- No publiques ni subas a `main` sin que lo pida la persona responsable.
