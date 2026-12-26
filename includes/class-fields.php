<?php
/**
 * Definición declarativa de todos los ajustes y metadatos.
 *
 * @package EspxSeo
 */

namespace Espx\SEO;

defined( 'ABSPATH' ) || exit;

/**
 * Definición declarativa de todos los ajustes y metadatos.
 *
 * Cada campo: type, label, help, default, options, cols (repetidores), ref (volumen y página del ebook), i18n.
 * El formulario, la sanitización y los valores por defecto se derivan de aquí.
 */
final class Fields {

	/**
	 * Grupos de ajustes ya construidos.
	 *
	 * @var array|null
	 */
	private static ?array $tabs = null;

	/**
	 * Grupos de ajustes con sus campos.
	 *
	 * @return array
	 */
	public static function tabs(): array {
		if ( null !== self::$tabs ) {
			return self::$tabs;
		}
		$vars = 'Variables: %title% %term% %sitename% %sep% %category% %brand% %price% %count% %brands% %benefit% %excerpt% %year% %month%. Lo que va entre [corchetes] se omite si alguna variable está vacía.';

		$tabs       = array(
			'metas'       => array(
				'title'  => 'Títulos y metas',
				'intro'  => 'Plantillas para que ninguna URL salga vacía ni repetida. Lo que escribas en cada ficha, página o categoría siempre manda sobre la plantilla.',
				'fields' => array(
					'sep'               => array(
						'select',
						'Separador',
						'',
						'|',
						array(
							'|' => '|',
							'–' => '–',
							'-' => '-',
							'·' => '·',
						),
						'V2 p.64',
					),
					'benefit'           => array( 'text', 'Beneficio diferencial', 'Se usa como %benefit%. Ejemplo: «Envío en 24 h». Tiene que ser cierto en toda la tienda.', '', null, 'V2 p.64', true ),
					'autofit'           => array( 'check', 'Ajustar títulos a 60 caracteres', 'Si la plantilla se pasa, quita primero el beneficio y después la marca del sitio.', 1, null, 'V1 p.75' ),
					'home_title'        => array( 'text', 'Título de la portada', $vars, '%sitename%[ %sep% %benefit%]', null, 'V1 p.75', true ),
					'home_desc'         => array( 'area', 'Descripción de la portada', 'Hasta 160 caracteres: qué vendes, a quién y por qué a ti.', '', null, 'V1 p.75', true ),
					'title_product'     => array( 'text', 'Título de producto', '', '%title%[ %brand%][ – %benefit%] %sep% %sitename%', null, 'V1 p.80', true ),
					'desc_product'      => array( 'area', 'Descripción de producto', '', '%excerpt%', null, 'V1 p.81', true ),
					'title_product_cat' => array( 'text', 'Título de categoría de producto', '', '%term%[ – %benefit%] %sep% %sitename%', null, 'V2 p.64', true ),
					'desc_product_cat'  => array( 'area', 'Descripción de categoría de producto', '', 'Compra %term% online.[ Elige entre %count% productos][ de %brands%].[ %benefit%.]', null, 'V2 p.64', true ),
					'title_page'        => array( 'text', 'Título de página', '', '%title% %sep% %sitename%', null, '', true ),
					'desc_page'         => array( 'area', 'Descripción de página', '', '%excerpt%', null, '', true ),
					'title_post'        => array( 'text', 'Título de entrada', '', '%title% %sep% %sitename%', null, '', true ),
					'desc_post'         => array( 'area', 'Descripción de entrada', '', '%excerpt%', null, '', true ),
					'title_tax'         => array( 'text', 'Título del resto de categorías y etiquetas', '', '%term% %sep% %sitename%', null, '', true ),
					'desc_tax'          => array( 'area', 'Descripción del resto de categorías y etiquetas', '', '%excerpt%', null, '', true ),
					'og'                => array( 'check', 'Etiquetas para compartir (Open Graph y X)', '', 1, null, 'V1 p.102' ),
					'og_image'          => array( 'url', 'Imagen social por defecto', 'URL de una imagen de 1200 × 630 px.', '' ),
					'verify_google'     => array( 'text', 'Verificación de Google Search Console', 'Solo el código del atributo content.', '', null, 'V1 p.65' ),
					'verify_bing'       => array( 'text', 'Verificación de Bing Webmaster Tools', 'Solo el código.', '', null, 'V2 p.85' ),
				),
			),
			'indexing'    => array(
				'title'  => 'Indexación',
				'intro'  => 'Qué merece estar en el índice. Lo importante se indexa; lo accesorio lleva noindex y sigue siendo rastreable para que el buscador pueda leer la orden.',
				'fields' => array(
					'noindex_date'        => array( 'check', 'Noindex en archivos por fecha', '', 1, null, 'V1 p.72' ),
					'noindex_author'      => array( 'check', 'Noindex en archivos de autor', 'Déjalo desactivado si usas las páginas de autor para reforzar el EEAT.', 0, null, 'V1 p.90' ),
					'noindex_tag'         => array( 'check', 'Noindex en etiquetas del blog', '', 1, null, 'V1 p.41' ),
					'noindex_product_tag' => array( 'check', 'Noindex en etiquetas de producto', 'Puedes forzar la indexación de una etiqueta concreta desde su ficha.', 1, null, 'V1 p.41' ),
					'noindex_paged'       => array( 'check', 'Noindex a partir de la página 2', 'No recomendado por norma: cada página se canonicaliza a sí misma. Actívalo solo si los listados paginados generan ruido.', 0, null, 'V1 p.58 · V2 p.91' ),
					'min_products'        => array( 'number', 'Mínimo de contenidos para indexar una categoría', 'Las categorías o etiquetas con menos elementos llevan noindex hasta que se llenen.', 1, null, 'V2 p.68' ),
					'noindex_pages'       => array( 'pages', 'Páginas sin valor de búsqueda', 'Aviso legal, privacidad, cookies, términos. Carrito, pago y cuenta ya los excluye WooCommerce.', array(), null, 'V1 p.72' ),
					'attachment_redirect' => array( 'check', 'Redirigir las páginas de adjuntos a su contenido', '', 1, null, 'V1 p.72' ),
					'h_facets'            => array( 'heading', 'Facetas, filtros y parámetros' ),
					'facet_policy'        => array(
						'select',
						'URL filtradas sin valor SEO',
						'Se aplica una sola señal, nunca las dos a la vez, para no contradecirse.',
						'noindex',
						array(
							'noindex'   => 'noindex, follow',
							'canonical' => 'canonical a la categoría base',
						),
						'V1 p.37 · V2 p.91',
					),
					'facet_params'        => array( 'area', 'Parámetros de filtro', 'Uno por línea. Termina en * para indicar prefijo. Añade aquí los de tu plugin de filtros.', "filter_*\nquery_type_*\nmin_price\nmax_price\nrating_filter\nstock_status\non_sale", null, 'V2 p.90' ),
					'cosmetic_params'     => array( 'area', 'Parámetros de orden y vista', 'Siempre apuntan con canonical a la misma página sin el parámetro.', "orderby\norder\nper_page\nview\ndisplay", null, 'V2 p.92' ),
					'facet_nofollow'      => array( 'check', 'nofollow en los enlaces de filtros no indexables', 'WooCommerce ya lo pone; aquí se retira de las facetas estratégicas.', 1, null, 'V2 p.69' ),
					'facets'              => array(
						'rows',
						'Facetas estratégicas indexables',
						'Combinaciones con demanda, stock y contenido propio: tienen título, descripción y canonical propios, y entran en el sitemap. Ejemplo de URL: /categoria/zapatos/?filter_color=rojo',
						array(),
						array(
							'url'   => array( 'text', 'URL con el filtro' ),
							'h1'    => array( 'text', 'Encabezado (H1)' ),
							'title' => array( 'text', 'Título SEO' ),
							'desc'  => array( 'area', 'Meta descripción' ),
							'intro' => array( 'area', 'Texto de la página' ),
						),
						'V1 p.57 · V2 p.90',
					),
					'facet_min'           => array( 'number', 'Mínimo de productos en una faceta indexable', 'Por debajo vuelve a noindex automáticamente.', 3, null, 'V2 p.91' ),
				),
			),
			'crawl'       => array(
				'title'  => 'Rastreo y bots',
				'intro'  => 'robots.txt controla el rastreo, no la indexación. Un bot bloqueado aquí no puede leer un noindex.',
				'fields' => array(
					'robots_manage'   => array( 'check', 'Gestionar robots.txt desde aquí', 'Solo funciona si no existe un archivo robots.txt físico.', 1, null, 'V1 p.63' ),
					'robots_params'   => array( 'area', 'Parámetros que no deben rastrearse', 'Reglas concretas, nunca un genérico «?*». No pongas aquí filtros que lleven noindex.', "add-to-cart\nadd_to_wishlist\nremove_item\nreplytocom", null, 'V1 p.64' ),
					'robots_extra'    => array( 'area', 'Reglas adicionales', 'Se añaden al grupo User-agent: *. Ejemplo: Disallow: /interno/', '', null, 'V1 p.63' ),
					'h_ai'            => array( 'heading', 'Bots de IA y motores de respuesta' ),
					'bots_search'     => array( 'check', 'Permitir los bots de búsqueda con IA', 'OAI-SearchBot, Claude-SearchBot, PerplexityBot. Bloquearlos te deja fuera de sus respuestas citadas.', 1, null, 'V2 p.85' ),
					'bots_user'       => array( 'check', 'Permitir los accesos a petición del usuario', 'ChatGPT-User, Claude-User, Perplexity-User. Algunos operadores avisan de que pueden no seguir robots.txt.', 1, null, 'V2 p.84' ),
					'bots_training'   => array( 'check', 'Permitir los bots de entrenamiento', 'GPTBot, ClaudeBot, Google-Extended, CCBot y similares. Es una decisión de negocio: no afecta a tu posición en Google.', 1, null, 'V2 p.83' ),
					'bot_log'         => array( 'check', 'Contar visitas de bots y tráfico desde asistentes de IA', 'Solo totales diarios, sin IP ni datos personales. Con caché de página completa se cuenta de menos.', 1, null, 'V2 p.118' ),
					'h_sitemap'       => array( 'heading', 'Sitemap' ),
					'sitemap_on'      => array( 'check', 'Depurar el sitemap de WordPress', 'Solo URL canónicas e indexables: fuera usuarios, noindex, categorías vacías, productos ocultos o retirados.', 1, null, 'V1 p.63 · V2 p.92' ),
					'sitemap_exclude' => array( 'types', 'Tipos y taxonomías excluidos', '', array( 'post_tag', 'product_tag' ), null, 'V2 p.92' ),
				),
			),
			'entity'      => array(
				'title'  => 'Entidad y confianza',
				'intro'  => 'Quién está detrás de la web. Estos datos deben coincidir, letra por letra, con tu Perfil de Empresa de Google, LinkedIn y los directorios.',
				'fields' => array(
					'org_type'         => array(
						'select',
						'Tipo de entidad',
						'',
						'Organization',
						array(
							'Organization'        => 'Organización',
							'OnlineStore'         => 'Tienda online',
							'Store'               => 'Tienda física',
							'LocalBusiness'       => 'Negocio local',
							'ProfessionalService' => 'Servicio profesional',
						),
						'V1 p.77',
					),
					'org_name'         => array( 'text', 'Nombre comercial', 'Si lo dejas vacío se usa el título del sitio.', '', null, 'V2 p.17' ),
					'org_legal'        => array( 'text', 'Razón social', '', '', null, 'V2 p.17' ),
					'org_desc'         => array( 'area', 'Descripción de la empresa', 'Una o dos frases concretas: qué hacéis, para quién y dónde.', '', null, 'V2 p.17', true ),
					'org_logo'         => array( 'url', 'URL del logotipo', 'Si lo dejas vacío se usa el logotipo del tema.', '', null, 'V2 p.95' ),
					'org_vat'          => array( 'text', 'NIF-IVA', '', '' ),
					'org_founded'      => array( 'text', 'Año de fundación', '', '' ),
					'org_street'       => array( 'text', 'Calle y número', '', '', null, 'V2 p.17' ),
					'org_zip'          => array( 'text', 'Código postal', '', '' ),
					'org_city'         => array( 'text', 'Localidad', '', '' ),
					'org_region'       => array( 'text', 'Provincia o región', '', '' ),
					'org_country'      => array( 'text', 'País (código de 2 letras)', '', 'ES' ),
					'org_phone'        => array( 'text', 'Teléfono', 'Con prefijo internacional.', '', null, 'V2 p.17' ),
					'org_email'        => array( 'text', 'Correo de atención al cliente', '', '' ),
					'org_langs'        => array( 'text', 'Idiomas de atención', 'Códigos separados por comas: es, fr', '' ),
					'org_social'       => array( 'area', 'Perfiles oficiales', 'Una URL por línea: LinkedIn, Instagram, YouTube, Perfil de Empresa, directorios.', '', null, 'V1 p.102 · V2 p.115' ),
					'h_policy'         => array( 'heading', 'Devoluciones y envíos' ),
					'return_type'      => array(
						'select',
						'Política de devoluciones',
						'',
						'',
						array(
							''          => 'Sin declarar',
							'finite'    => 'Plazo limitado',
							'none'      => 'No se admiten',
							'unlimited' => 'Sin límite de tiempo',
						),
						'V2 p.108',
					),
					'return_days'      => array( 'number', 'Días para devolver', '', 14 ),
					'return_fees'      => array(
						'select',
						'Coste de la devolución',
						'',
						'customer',
						array(
							'free'     => 'Gratuita',
							'customer' => 'A cargo del cliente',
							'fixed'    => 'Importe fijo',
						),
					),
					'return_cost'      => array( 'text', 'Importe fijo de devolución', '', '' ),
					'return_countries' => array( 'text', 'Países donde se aplica', 'Códigos separados por comas: ES, FR, PT', 'ES' ),
					'return_url'       => array( 'url', 'Página de la política de devoluciones', '', '' ),
					'shipping'         => array(
						'rows',
						'Tarifas de envío',
						'Una fila por destino. Deben coincidir con lo que cobra el carrito.',
						array(),
						array(
							'countries' => array( 'text', 'Países (ES, FR…)' ),
							'rate'      => array( 'text', 'Coste' ),
							'free_from' => array( 'text', 'Gratis desde' ),
							'handling'  => array( 'text', 'Preparación en días (0-1)' ),
							'transit'   => array( 'text', 'Tránsito en días (2-4)' ),
						),
						'V2 p.94',
					),
					'h_eeat'           => array( 'heading', 'Autoría y señales de fiabilidad' ),
					'author_box'       => array( 'check', 'Caja de autor en las entradas', 'Se completa en Usuarios → Perfil.', 1, null, 'V1 p.90 · V2 p.45' ),
					'show_updated'     => array( 'check', 'Mostrar la fecha de actualización en las entradas', '', 1, null, 'V2 p.45' ),
					'trust_lines'      => array( 'area', 'Garantías en la ficha de producto', 'Una por línea, junto al botón de compra: envío, devolución, pago seguro, atención.', '', null, 'V1 p.90', true ),
				),
			),
			'pages'       => array(
				'title'  => 'Páginas clave',
				'intro'  => 'Dónde está cada página de confianza de tu web. El plugin intenta reconocerlas por su nombre; si la tuya se llama de otra forma, pega aquí su URL o elígela de la lista. Se usan en el checklist y en los datos estructurados.',
				'fields' => array(
					'page_about'    => array( 'own_page', 'Quiénes somos', 'Actividad, equipo e historia de la empresa.', '', null, 'V1 p.90 · V2 p.17' ),
					'page_contact'  => array( 'own_page', 'Contacto', '', '', null, 'V1 p.90' ),
					'page_privacy'  => array( 'own_page', 'Privacidad', '', '', null, 'V1 p.90' ),
					'page_returns'  => array( 'own_page', 'Devoluciones', 'También se enlaza en la política de devoluciones si no has indicado otra.', '', null, 'V2 p.108' ),
					'page_shipping' => array( 'own_page', 'Envíos', '', '', null, 'V1 p.90' ),
					'page_faq'      => array( 'own_page', 'Preguntas frecuentes', 'La página general, si la tienes.', '', null, 'V1 p.86' ),
				),
			),
			'schema'      => array(
				'title'  => 'Datos estructurados',
				'intro'  => 'Un único grafo JSON-LD con entidades enlazadas. En las fichas amplía el marcado de WooCommerce en vez de duplicarlo, y toma precio y stock del mismo sitio que la página.',
				'fields' => array(
					'schema_site'      => array( 'check', 'Organización, sitio web y página', '', 1, null, 'V1 p.77 · V2 p.95' ),
					'schema_search'    => array( 'check', 'Incluir el buscador interno (SearchAction)', 'Google retiró la caja de búsqueda en resultados a finales de 2024; sigue siendo válido y útil para otros sistemas.', 1, null, 'V1 p.77' ),
					'schema_crumbs'    => array( 'check', 'Migas de pan (BreadcrumbList)', '', 1, null, 'V1 p.37 · V2 p.95' ),
					'schema_article'   => array( 'check', 'Artículo con autor', '', 1, null, 'V2 p.45' ),
					'schema_list'      => array( 'check', 'Listados de productos (ItemList)', '', 1, null, 'V1 p.79' ),
					'schema_product'   => array( 'check', 'Ampliar Product de WooCommerce', 'Marca, atributos, política de devolución, envío, vídeo y estado retirado.', 1, null, 'V1 p.82 · V2 p.94' ),
					'schema_group'     => array( 'check', 'Productos variables como ProductGroup', 'Cada variante con su precio, stock y GTIN. Solo si varía por color, talla, material o estampado.', 1, null, 'V2 p.108' ),
					'schema_faq'       => array( 'check', 'Preguntas frecuentes (FAQPage)', 'Google dejó de mostrar este resultado enriquecido en mayo de 2026. Se mantiene por claridad semántica, sin prometer visibilidad.', 1, null, 'V2 p.66' ),
					'brand_attributes' => array( 'text', 'Atributos que contienen la marca', 'Si no usas la taxonomía Marcas de WooCommerce. Ejemplo: marca, brand', 'marca, brand' ),
					'brand_own'        => array( 'check', 'Usar mi empresa como marca si el producto no tiene', 'Solo para fabricantes o marcas propias.', 0 ),
				),
			),
			'catalog'     => array(
				'title'  => 'Catálogo y stock',
				'intro'  => 'Qué hacer con cada producto cuando se agota o se retira, sin perder la autoridad que ha acumulado su URL.',
				'woo'    => true,
				'fields' => array(
					'stock_last'      => array( 'check', 'Productos agotados al final del listado', 'Siguen enlazados, pero ceden el sitio a lo que se puede comprar.', 1, null, 'V1 p.92' ),
					'stock_notice'    => array( 'check', 'Avisar de la reposición o de la retirada en la ficha', '', 1, null, 'V1 p.92' ),
					'stock_alt'       => array( 'number', 'Alternativas en fichas sin stock', 'Número de productos disponibles que se proponen. 0 para no mostrar.', 4, null, 'V1 p.93' ),
					'retire_days'     => array( 'number', 'Días antes de redirigir un producto descatalogado', 'La ficha queda visible con alternativas y después hace un 301 a su destino. 0 para no redirigir nunca.', 180, null, 'V1 p.93' ),
					'h_modules'       => array( 'heading', 'Módulos en categorías y fichas' ),
					'auto_modules'    => array( 'check', 'Insertar los módulos automáticamente', 'Si maquetas con Elementor o un tema de bloques, desactívalo y usa los shortcodes.', 1, null, 'V2 p.65' ),
					'related_cats'    => array( 'number', 'Categorías relacionadas por página', 'Primero las manuales por peso; después subcategorías y categorías hermanas. 0 para no mostrar.', 6, null, 'V2 p.63' ),
					'selection'       => array(
						'select',
						'Bloque de selección por defecto',
						'Se puede cambiar en cada categoría.',
						'',
						array(
							''           => 'Ninguno',
							'popularity' => 'Más vendidos',
							'rating'     => 'Mejor valorados',
							'date'       => 'Novedades',
							'sale'       => 'En oferta',
						),
						'V2 p.65',
					),
					'product_summary' => array( 'check', 'Bloque «En resumen» en la ficha', 'Qué es, para quién, uso y datos clave: frases con sentido propio que un asistente puede citar.', 1, null, 'V2 p.96' ),
					'h_feed'          => array( 'heading', 'Feed de productos' ),
					'feed_on'         => array( 'check', 'Activar el feed para Merchant Center', 'Usa los mismos datos que la ficha y el marcado, así no se contradicen.', 0, null, 'V2 p.108' ),
					'feed_minutes'    => array( 'number', 'Minutos de caché del feed', '', 60 ),
				),
			),
			'content'     => array(
				'title'  => 'Contenido y URL',
				'intro'  => 'Automatismos de higiene: slugs, imágenes, migas y buscador interno.',
				'fields' => array(
					'crumbs_home'   => array( 'text', 'Texto de inicio en las migas de pan', '', 'Inicio', null, 'V1 p.78', true ),
					'crumbs_auto'   => array( 'check', 'Mostrar migas en entradas y páginas', 'En la tienda se respeta la miga del tema. También puedes usar [espx_breadcrumbs].', 0, null, 'V1 p.37' ),
					'slug_clean'    => array( 'check', 'Quitar palabras vacías de los slugs nuevos', 'De, para, con, le, les, pour… Nunca toca una URL ya publicada.', 1, null, 'V1 p.57' ),
					'slug_redirect' => array( 'check', '301 automático al cambiar una URL publicada', '', 1, null, 'V1 p.69' ),
					'log_404'       => array( 'check', 'Registrar errores 404', '', 1, null, 'V1 p.73' ),
					'h_images'      => array( 'heading', 'Imágenes' ),
					'img_alt'       => array( 'check', 'Completar el texto alternativo vacío', 'Con el nombre del producto o del contenido. No sustituye a un buen alt escrito a mano.', 1, null, 'V1 p.81' ),
					'img_rename'    => array( 'check', 'Limpiar el nombre de los archivos al subirlos', '', 1, null, 'V1 p.81' ),
					'img_webp'      => array( 'check', 'Generar los tamaños nuevos en WebP', 'Solo afecta a las imágenes que subas a partir de ahora.', 0, null, 'V1 p.50 · V2 p.100' ),
					'img_max'       => array( 'number', 'Ancho máximo de imagen (px)', 'WordPress reduce lo que supere este tamaño. 0 para mantener el valor de WordPress (2560).', 0, null, 'V1 p.51' ),
					'h_search'      => array( 'heading', 'Buscador interno' ),
					'search_log'    => array( 'check', 'Registrar búsquedas y búsquedas sin resultados', 'Sin IP ni usuario. Se descartan textos que parezcan correos o teléfonos.', 1, null, 'V1 p.38' ),
					'synonyms'      => array( 'area', 'Sinónimos y erratas', 'Una regla por línea: lo que escriben = lo que hay en el catálogo. Ejemplo: playera = camiseta', '', null, 'V1 p.38' ),
				),
			),
			'performance' => array(
				'title'  => 'Rendimiento',
				'intro'  => 'Recortes seguros. No sustituye a tu plugin de caché: complétalo y mide antes y después.',
				'fields' => array(
					'perf_emojis'    => array( 'check', 'Quitar el script de emojis', '', 1, null, 'V1 p.52' ),
					'perf_embeds'    => array( 'check', 'Quitar el script de incrustados de WordPress', '', 0, null, 'V1 p.52' ),
					'perf_youtube'   => array( 'check', 'Vídeos de YouTube con miniatura', 'El reproductor se carga al pulsar.', 0, null, 'V1 p.53' ),
					'perf_fragments' => array( 'check', 'Scripts de WooCommerce solo donde hacen falta', 'Los retira de páginas sin tienda. Compruébalo si tienes un minicarrito en la cabecera.', 0, null, 'V1 p.52' ),
					'perf_fonts'     => array( 'check', 'No cargar Google Fonts externas', 'Actívalo solo si las alojas en local; si no, se usará la fuente del sistema.', 0, null, 'V1 p.53' ),
					'perf_defer'     => array( 'area', 'Scripts que se cargan en diferido', 'Un identificador o parte de la URL por línea.', '', null, 'V2 p.101' ),
					'perf_rules'     => array(
						'rows',
						'Scripts de terceros por página',
						'Píxeles, chats y mapas solo donde aportan. Funciona con scripts encolados por el tema o los plugins.',
						array(),
						array(
							'match' => array( 'text', 'Identificador o parte de la URL' ),
							'where' => array(
								'select',
								'Cargar solo en',
								array(
									'checkout' => 'Carrito y pago',
									'shop'     => 'Tienda y fichas',
									'front'    => 'Portada',
									'pages'    => 'Páginas concretas (IDs)',
									'never'    => 'Nunca',
								),
							),
							'ids'   => array( 'text', 'IDs' ),
						),
						'V1 p.53',
					),
					'h_db'           => array( 'heading', 'Base de datos' ),
					'db_revisions'   => array( 'number', 'Revisiones que se conservan por contenido', '-1 mantiene el valor de WordPress.', -1, null, 'V1 p.52' ),
					'db_weekly'      => array( 'check', 'Limpieza semanal automática', 'Transitorios caducados, spam, borradores automáticos y revisiones sobrantes. Haz copia de seguridad antes de activarla.', 0, null, 'V1 p.52' ),
					'psi_key'        => array( 'text', 'Clave de la API de PageSpeed Insights', 'Para medir LCP, CLS e INP desde Mediciones. Es gratuita en Google Cloud.', '', null, 'V2 p.99' ),
				),
			),
			'advanced'    => array(
				'title'  => 'Avanzado',
				'intro'  => 'Compatibilidad y datos.',
				'fields' => array(
					'force_head'  => array( 'check', 'Emitir metas y marcado aunque haya otro plugin SEO', 'Duplica etiquetas. Úsalo solo durante una migración controlada.', 0 ),
					'delete_data' => array( 'check', 'Borrar todos los datos al desinstalar', 'Incluye títulos, preguntas frecuentes y redirecciones.', 0 ),
				),
			),
		);
		self::$tabs = (array) apply_filters( 'espx_seo_tabs', $tabs );
		return self::$tabs;
	}

	/**
	 * Normaliza la forma corta (posicional) de un campo.
	 *
	 * @param array $f Definición del campo.
	 * @return array
	 */
	public static function field( array $f ): array {
		$rows = 'rows' === $f[0];
		return array(
			'type'    => $f[0],
			'label'   => $f[1] ?? '',
			'help'    => $f[2] ?? '',
			'default' => $f[3] ?? '',
			'options' => $rows ? array() : (array) ( $f[4] ?? array() ),
			'cols'    => $rows ? (array) ( $f[4] ?? array() ) : array(),
			'ref'     => $f[5] ?? '',
			'i18n'    => ! empty( $f[6] ),
		);
	}

	/**
	 * Valores por defecto de los ajustes.
	 *
	 * @return array
	 */
	public static function defaults(): array {
		$out = array();
		foreach ( self::tabs() as $tab ) {
			foreach ( $tab['fields'] as $key => $f ) {
				if ( 'heading' !== $f[0] ) {
					$out[ $key ] = $f[3] ?? '';
				}
			}
		}
		return $out;
	}

	/**
	 * Ajustes cuyo texto se puede traducir.
	 *
	 * @return array
	 */
	public static function translatable(): array {
		$out = array();
		foreach ( self::tabs() as $tab ) {
			foreach ( $tab['fields'] as $key => $f ) {
				if ( ! empty( $f[6] ) ) {
					$out[] = $key;
				}
			}
		}
		return $out;
	}

	/**
	 * Metadatos por contenido. $context: post, product, page o el nombre de una taxonomía.
	 *
	 * @param string $kind    Clase de objeto o de visita.
	 * @param string $context Tipo de contenido o taxonomía.
	 * @return array
	 */
	public static function meta( string $kind, string $context ): array {
		$product = 'product' === $context;
		$groups  = array();

		$groups['Buscadores'] = array(
			'title'     => array( 'counted', 'Título SEO', 'Vacío: se usa la plantilla. Palabra clave al principio, 50-60 caracteres.', '', array( 'max' => 60 ), 'V1 p.75' ),
			'desc'      => array( 'countedarea', 'Meta descripción', 'Vacía: se usa la plantilla. 120-160 caracteres, con un beneficio y una llamada a la acción.', '', array( 'max' => 160 ), 'V1 p.75' ),
			'kw'        => array( 'text', 'Palabra clave principal', 'Una por URL. Si la repites en otra página te avisaremos de la canibalización.', '', null, 'V1 p.38' ),
			'intent'    => array( 'select', 'Intención de búsqueda', '', '', self::intents(), 'V2 p.37' ),
			'phase'     => array( 'select', 'Fase del cliente', '', '', self::phases(), 'V2 p.57' ),
			'robots'    => array(
				'select',
				'Indexación',
				'',
				'',
				array(
					''        => 'Según las reglas generales',
					'index'   => 'Indexar siempre',
					'noindex' => 'No indexar',
				),
				'V1 p.62',
			),
			'canonical' => array( 'url', 'URL canónica', 'Solo si este contenido es un duplicado de otra URL.', '', null, 'V2 p.92' ),
			'og_image'  => array( 'url', 'Imagen al compartir', 'Vacía: se usa la imagen destacada.', '' ),
		);

		if ( $product ) {
			$groups['Resumen citable']       = array(
				'what'    => array( 'area', 'Qué es', 'Nombre, categoría y uso principal en una frase completa. Ejemplo: «X es una zapatilla de running para asfalto con drop de 8 mm».', '', null, 'V2 p.96' ),
				'who'     => array( 'area', 'Para quién es', 'Usuario, necesidad y beneficio.', '', null, 'V2 p.97' ),
				'bestfor' => array( 'text', 'Mejor para…', 'Aparece en las comparativas. Ejemplo: «empezar a correr».', '', null, 'V2 p.66' ),
				'compare' => array( 'text', 'Comparar con', 'IDs o SKU separados por comas.', '', null, 'V2 p.73' ),
			);
			$groups['Stock y ciclo de vida'] = array(
				'life'         => array(
					'select',
					'Situación',
					'',
					'',
					array(
						''             => 'Normal',
						'restock'      => 'Agotado, se repondrá',
						'discontinued' => 'Descatalogado: mantener y ofrecer alternativas',
						'gone'         => 'Retirado sin sustituto (410)',
					),
					'V1 p.91',
				),
				'restock_date' => array( 'date', 'Fecha prevista de reposición', '', '', null, 'V1 p.92' ),
				'alternatives' => array( 'text', 'Alternativas', 'IDs o SKU. Vacío: se eligen de la misma categoría con stock.', '', null, 'V1 p.93' ),
				'redirect_to'  => array( 'url', 'Destino de la redirección', 'Vacío: la categoría principal. Se aplica pasado el plazo general desde que lo marcas como descatalogado.', '', null, 'V1 p.93' ),
			);
			$groups['Vídeo']                 = array(
				'video_url'      => array( 'url', 'URL del vídeo', 'YouTube, Vimeo o archivo.', '', null, 'V1 p.81' ),
				'video_name'     => array( 'text', 'Título del vídeo', '', '' ),
				'video_date'     => array( 'date', 'Fecha de publicación', 'Google la exige.', '' ),
				'video_thumb'    => array( 'url', 'Miniatura', 'Vacía: la de YouTube o la imagen del producto.', '' ),
				'video_duration' => array( 'text', 'Duración (minutos:segundos)', '', '' ),
			);
		}

		if ( 'term' === $kind ) {
			$modules = array(
				'intro' => array( 'area', 'Introducción sobre el listado', 'Dos o tres frases que ayuden a elegir. Admite HTML básico.', '', null, 'V1 p.80' ),
				'guide' => array( 'html', 'Guía bajo el listado', 'Criterios de compra, glosario, tabla de decisión. Nada de relleno.', '', null, 'V2 p.62' ),
			);
			if ( 'product_cat' === $context ) {
				$modules += array(
					'selection' => array(
						'select',
						'Bloque de selección',
						'',
						'',
						array(
							''           => 'El general',
							'none'       => 'Ninguno',
							'popularity' => 'Más vendidos',
							'rating'     => 'Mejor valorados',
							'date'       => 'Novedades',
							'sale'       => 'En oferta',
						),
						'V2 p.65',
					),
					'compare'   => array( 'text', 'Comparativa rápida', 'IDs o SKU de 2 a 4 productos.', '', null, 'V2 p.66' ),
					'related'   => array(
						'rows',
						'Categorías relacionadas',
						'Peso: 0,9 relación directa · 0,7 complemento · 0,5 afinidad · 0,3 débil.',
						array(),
						array(
							'term'   => array( 'term', 'Categoría' ),
							'anchor' => array( 'text', 'Texto del enlace' ),
							'weight' => array(
								'select',
								'Peso',
								array(
									'0.9' => '0,9',
									'0.7' => '0,7',
									'0.5' => '0,5',
									'0.3' => '0,3',
								),
							),
						),
						'V2 p.63',
					),
				);
			}
			$modules['links']               = array(
				'rows',
				'Búsquedas populares y guías',
				'Enlaces HTML visibles a filtros estratégicos, subcategorías o artículos.',
				array(),
				array(
					'label' => array( 'text', 'Texto del enlace' ),
					'url'   => array( 'url', 'URL' ),
				),
				'V2 p.68',
			);
			$groups['Módulos de la página'] = $modules;
		} else {
			$links = array(
				'sources' => array(
					'rows',
					'Fuentes',
					'Se muestran al final del contenido.',
					array(),
					array(
						'label' => array( 'text', 'Nombre' ),
						'url'   => array( 'url', 'URL' ),
					),
					'V2 p.45',
				),
			);
			if ( ! $product && Plugin::woo() ) {
				$links = array( 'products' => array( 'text', 'Productos recomendados', 'IDs o SKU. Aparecen al final del artículo con precio y enlace.', '', null, 'V1 p.38' ) ) + $links;
			}
			if ( ! $product ) {
				$groups['Enlazado y fuentes'] = $links;
			}
		}

		$groups['Preguntas frecuentes'] = array(
			'faq' => array(
				'rows',
				'Preguntas y respuestas',
				'Dudas reales de clientes, con respuesta directa en la primera frase. Se muestran en la página y en el marcado.',
				array(),
				array(
					'q' => array( 'text', 'Pregunta' ),
					'a' => array( 'area', 'Respuesta' ),
				),
				'V1 p.86 · V2 p.67',
			),
		);

		$groups['Campañas'] = array(
			'is_campaign' => array( 'check', 'Es una página de campaña recurrente', 'Mantén la misma URL todos los años. Quedará enlazada en [espx_campaigns].', 0, null, 'V1 p.95' ),
			'campaign'    => array(
				'rows',
				'Título y descripción por fechas',
				'Se repite cada año. Fuera de esas fechas vuelve el texto normal. Puedes usar %year%.',
				array(),
				array(
					'from'  => array( 'text', 'Desde (DD-MM)' ),
					'to'    => array( 'text', 'Hasta (DD-MM)' ),
					'title' => array( 'text', 'Título' ),
					'desc'  => array( 'area', 'Descripción' ),
				),
				'V1 p.97',
			),
		);

		if ( ! defined( 'POLYLANG_VERSION' ) && ! defined( 'ICL_SITEPRESS_VERSION' ) ) {
			$groups['Idiomas'] = array(
				'hreflang' => array(
					'rows',
					'Versiones en otros idiomas',
					'Incluye las URL de cada versión; la de esta página se añade sola. Las otras deben enlazar de vuelta.',
					array(),
					array(
						'lang' => array( 'text', 'Código (fr, fr-BE, x-default)' ),
						'url'  => array( 'url', 'URL' ),
					),
					'V1 p.44',
				),
			);
		}
		return (array) apply_filters( 'espx_seo_meta_fields', $groups, $kind, $context );
	}

	/**
	 * Campos de autoría del perfil.
	 *
	 * @return array
	 */
	public static function user(): array {
		return array(
			'job'      => array( 'text', 'Cargo', 'Ejemplo: Consultor de comercio exterior', '' ),
			'expert'   => array( 'text', 'Temas en los que es especialista', 'Separados por comas.', '' ),
			'proof'    => array( 'area', 'Experiencia y credenciales', 'Años, certificaciones, proyectos. Hechos comprobables.', '' ),
			'profiles' => array( 'area', 'Perfiles profesionales', 'Una URL por línea.', '' ),
		);
	}

	/**
	 * Intenciones de búsqueda.
	 *
	 * @return array
	 */
	public static function intents(): array {
		return array(
			''        => '—',
			'know'    => 'Saber (informativa)',
			'compare' => 'Investigación comercial',
			'do'      => 'Comprar o hacer',
			'visit'   => 'Ir en persona',
			'go'      => 'Ir a un sitio web',
		);
	}

	/**
	 * Fases del cliente.
	 *
	 * @return array
	 */
	public static function phases(): array {
		return array(
			''     => '—',
			'tofu' => 'Descubrimiento (TOFU)',
			'mofu' => 'Consideración (MOFU)',
			'bofu' => 'Decisión (BOFU)',
			'post' => 'Fidelización',
		);
	}

	/**
	 * Como sanitize_text_field(), pero sin comerse variables que parecen octetos (%be… en %benefit%, %ca… en %category%).
	 *
	 * @param string $value Valor.
	 * @return string
	 */
	public static function text( string $value ): string {
		return trim( preg_replace( '/[\r\n\t ]+/', ' ', wp_strip_all_tags( wp_check_invalid_utf8( $value ) ) ) );
	}

	/**
	 * URL completa de una página de este sitio. Admite rutas («/contacto/», «contacto») y direcciones sin https.
	 *
	 * @param string $value Texto escrito en el formulario.
	 * @return string Cadena vacía si la dirección es de otro sitio.
	 */
	private static function own_url( string $value ): string {
		$value = trim( $value );
		if ( '' === $value ) {
			return '';
		}
		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		if ( ! preg_match( '#^https?://#i', $value ) ) {
			$first = strtolower( (string) strtok( ltrim( $value, '/' ), '/:?' ) );
			$bare  = preg_replace( '/^www\./', '', $first );
			$value = preg_replace( '/^www\./', '', $host ) === $bare
				? wp_parse_url( home_url(), PHP_URL_SCHEME ) . '://' . ltrim( $value, '/' )
				: home_url( '/' . ltrim( $value, '/' ) );
		}
		$url = esc_url_raw( $value, array( 'http', 'https' ) );
		return '' === Support::path( $url ) ? '' : $url;
	}

	/**
	 * Sanitiza un valor según el tipo de campo.
	 *
	 * @param array $f     Definición del campo.
	 * @param mixed $value Valor.
	 * @return mixed
	 */
	public static function sanitize( array $f, mixed $value ): mixed {
		$f = isset( $f['type'] ) ? $f : self::field( $f );
		switch ( $f['type'] ) {
			case 'check':
				return empty( $value ) ? 0 : 1;
			case 'number':
				return is_numeric( $value ) ? (int) $value : (int) $f['default'];
			case 'url':
				$value = trim( (string) $value );
				return '' !== $value && '/' === $value[0] && '//' !== substr( $value, 0, 2 ) ? esc_url_raw( home_url( $value ) ) : esc_url_raw( $value, array( 'http', 'https' ) );
			case 'own_page':
				return self::own_url( (string) $value );
			case 'date':
				return preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $value ) ? (string) $value : '';
			case 'area':
			case 'html':
				return trim( wp_kses_post( (string) $value ) );
			case 'countedarea':
				return self::text( (string) $value );
			case 'select':
				return array_key_exists( (string) $value, $f['options'] ) ? (string) $value : (string) $f['default'];
			case 'term':
				return absint( $value );
			case 'pages':
				return array_values( array_filter( array_map( 'absint', (array) $value ) ) );
			case 'types':
				return array_values( array_filter( array_map( 'sanitize_key', (array) $value ) ) );
			case 'rows':
				$rows = array();
				foreach ( (array) $value as $row ) {
					if ( ! is_array( $row ) ) {
						continue;
					}
					$clean = array();
					$full  = false;
					foreach ( $f['cols'] as $key => $col ) {
						// En los repetidores, la tercera posición de un select son sus opciones.
						$def           = array(
							'type'    => $col[0],
							'default' => 'select' === $col[0] ? (string) array_key_first( $col[2] ) : '',
							'options' => 'select' === $col[0] ? $col[2] : array(),
							'cols'    => array(),
						);
						$clean[ $key ] = self::sanitize( $def, $row[ $key ] ?? '' );
						$full          = $full || ( 'select' !== $col[0] && ! empty( $clean[ $key ] ) );
					}
					if ( $full ) {
						$rows[] = $clean;
					}
				}
				return $rows;
			default:
				return self::text( (string) $value );
		}
	}
}
