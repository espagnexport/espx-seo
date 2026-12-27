=== Espx SEO ===
Contributors: espagnexport
Tags: seo, woocommerce, schema, redirects, sitemap
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.8.0
License: GPLv2 or later

Configuración SEO integral para WordPress y WooCommerce.

== Description ==

Aplica las recomendaciones de «Fundamentos de SEO para ecommerce», volúmenes 1 y 2 (Automattic, CC BY 4.0). Cada ajuste indica el volumen y la página de donde sale.

= Primeros pasos =
1. Haz una copia de seguridad e instala primero en un entorno de pruebas.
2. Si usas Yoast SEO o Rank Math: Herramientas > Importar, comprueba el resultado y desactiva el otro plugin.
3. Ajustes > Entidad y confianza: datos de empresa, devoluciones y envíos.
4. Ajustes > Títulos y metas: beneficio diferencial y descripción de la portada.
5. Ajustes > Indexación: páginas legales y facetas estratégicas.
6. Auditoría > Analizar todo el contenido y Checklist > Comprobar la web.
7. Vacía la caché de página y valida una ficha con la prueba de resultados enriquecidos de Google.

= Idiomas =
El panel aparece en español, francés o inglés según el idioma del usuario (Usuarios > Perfil) o, si no ha elegido ninguno, el del sitio (Ajustes > Generales). Las variantes regionales usan la traducción general. En los demás idiomas se muestra en inglés.
Para traducir los textos que ven los visitantes:
* Bogo: los de los ajustes y los de las categorías, en Idiomas > Terms Translation, con el contexto «Espx SEO»; los de cada página o entrada, en su propia ficha. Los saltos de línea se escriben como « | ».
* Polylang: Idiomas > Traducciones. WPML: String Translation, dominio espx-seo.
Los archivos .po y .pot están en la carpeta languages.

= Actualizaciones =
Las versiones nuevas se publican en https://github.com/espagnexport/espx-seo y aparecen en Plugins y en Escritorio > Actualizaciones, como las de cualquier plugin. Para no esperar a la revisión periódica: Espx SEO > Herramientas > Buscar actualizaciones.

= Servicios externos =
* Proveedor de IA conectado en WordPress (Anthropic, Google, OpenAI u otro): solo al pulsar «Sugerir con IA» o «Obtener recomendaciones». Recibe los textos de esa página y las notas de los ajustes, o la lista de problemas de la auditoría. Se aplican las condiciones y tarifas del proveedor que elijas.
* GitHub: WordPress consulta la última versión publicada en api.github.com y, al actualizar, descarga el zip de github.com. No se envían datos de la web, salvo los que WordPress incluye en cualquier petición (su versión y la dirección del sitio).
* PageSpeed Insights (Google): solo al pulsar «Medir», envía la URL medida.
* IndexNow: solo si se activa, envía a api.indexnow.org las direcciones públicas que cambian y una clave del sitio.
* Anthropic y OpenAI: con el recuento de visitas de bots activado, se descargan cada semana sus listas públicas de direcciones IP (claude.com y openai.com). No se envían datos.
* YouTube: solo con «Vídeos de YouTube con miniatura», el navegador del visitante pide la miniatura a i.ytimg.com.

= Filtros para desarrolladores =
espx_seo_title, espx_seo_description, espx_seo_canonical, espx_seo_graph, espx_seo_variables, espx_seo_breadcrumbs, espx_seo_main_term, espx_seo_attribute_map, espx_seo_max_variants, espx_seo_bots, espx_seo_stopwords, espx_seo_post_types, espx_seo_taxonomies, espx_seo_tabs, espx_seo_meta_fields, espx_seo_site_checks, espx_seo_checklist, espx_seo_key_pages, espx_seo_capability, espx_seo_conflict, espx_seo_ai_models.

== Changelog ==

= 1.8.0 =
* Botones «Sugerir con IA» en entradas, páginas, productos y categorías: título, descripción, palabra clave, intención, resumen, introducción y preguntas frecuentes. También en el editor del sitio.
* Recomendaciones con IA en Auditoría: por dónde empezar según los problemas detectados.
* Usa el proveedor conectado en Ajustes > Conectores de WordPress (7.0 o posterior). Sin proveedor, los botones no aparecen.
* Nada se guarda sin que aceptes cada propuesta. Límite diario de peticiones y aviso de las cifras que no están en el contenido.

= 1.7.0 =
* Al bloquear los bots de entrenamiento, robots.txt incluye también la señal común `__usage_ai-training` de OpenAI, Google, Microsoft y Anthropic.
* Bloque Grupo y texto seleccionado: opción para que Google no los use en sus extractos (`data-nosnippet`). Tampoco se usan en la meta descripción automática.
* Las preguntas escritas con los bloques Detalles y Acordeón se añaden a los datos estructurados de preguntas frecuentes.
* Categoría principal elegible en entradas y productos: migas, títulos, feed y enlaces permanentes que incluyan la categoría.

= 1.6.0 =
* Panel de título, descripción, palabra clave e indexación también al editar una página desde el editor del sitio.
* Las migas, la fecha y la caja de autor ya no aparecen en los extractos ni en las entradas de un bloque Bucle de consulta.
* La auditoría y la meta descripción leen los patrones sincronizados y los bloques Fondo, Acordeón, Detalles y Pestañas.
* La auditoría cuenta los enlaces de las plantillas del tema, sus patrones y el bloque Lista de páginas: menos páginas huérfanas falsas.
* Los productos retirados dejan de salir en los bloques Colección de productos y Bucle de consulta.
* Un módulo colocado a mano en una plantilla ya no se repite con la inserción automática.

= 1.5.1 =
* Con temas de bloques, la acción de revisar el menú abre la navegación del editor del sitio en lugar de una pantalla que da error.

= 1.5.0 =
* Prueba de acceso: comprueba si los buscadores y asistentes de IA pueden abrir la web o los bloquea un cortafuegos, una CDN o robots.txt.
* Vista previa de lo que lee un asistente, en cada contenido y en la auditoría.
* IndexNow, opcional: avisa a Bing y otros buscadores de las páginas publicadas, modificadas o retiradas.
* Visitas de los bots de Anthropic y OpenAI verificadas con las direcciones que publican.
* Cuatro acciones nuevas en el checklist sobre acceso e informes de IA.
* Mensaje claro cuando se agota el cupo gratuito de PageSpeed Insights.

= 1.4.0 =
* Actualizaciones desde el panel de WordPress con las versiones publicadas en GitHub.
* Nuevo apartado en Herramientas: versión instalada, buscar actualizaciones y actualizar.

= 1.3.0 =
* Panel completo en español, francés e inglés, según el idioma de WordPress.
* Compatible con Bogo: traducción de los ajustes y de los textos de las categorías, hreflang corregido y páginas clave reconocidas en cada idioma.
* Los textos por defecto que ven los visitantes siguen al idioma del sitio.
* La auditoría ya no marca como repetidos los contenidos que están en idiomas distintos.
* Las redirecciones funcionan también en direcciones con prefijo de idioma, como /es/.
* noindex se aplica también a las traducciones de las páginas legales elegidas.

= 1.2.0 =
* Nuevo grupo de ajustes Páginas clave: indica la URL de Quiénes somos, Contacto, Privacidad, Devoluciones, Envíos y Preguntas frecuentes si el plugin no las reconoce por su nombre.
* Esas páginas se usan en el checklist y en los datos estructurados (AboutPage, ContactPage, contacto y devoluciones).
* Código revisado con los estándares de WordPress para PHP, JavaScript y CSS.

= 1.1.0 =
* Nueva sección Checklist: las acciones que necesitan a una persona, explicadas paso a paso, con notas, fechas de repaso y descarga en CSV.
* Validación contra la web con avisos «No cumple» y «Revisar».
* La hoja de ruta del panel se alimenta del checklist y conserva las tareas ya marcadas.

= 1.0.0 =
* Primera versión.
