<?php
/**
 * Tres niveles: comprobaciones del sitio, análisis de todo el contenido por lotes e inspección de una URL real.
 *
 * @package EspxSeo
 */

namespace Espx\SEO\Admin;

use Espx\SEO\Modules\Facets;
use Espx\SEO\Modules\Hreflang;
use Espx\SEO\Modules\Meta;
use Espx\SEO\Modules\Robots;
use Espx\SEO\Modules\Schema;
use Espx\SEO\Languages;
use Espx\SEO\Options;
use Espx\SEO\Plugin;
use Espx\SEO\Support;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Propiedades nativas de DOMDocument.

/** Tres niveles: comprobaciones del sitio, análisis de todo el contenido por lotes e inspección de una URL real. */
final class Audit {

	private const BATCH = 25;

	/**
	 * Conecta el módulo con WordPress.
	 */
	public static function register(): void {
		add_action( 'wp_ajax_espx_scan', array( self::class, 'ajax_scan' ) );
		add_action( 'wp_ajax_espx_inspect', array( self::class, 'ajax_inspect' ) );
	}

	/* ---------- 1. Sitio ---------- */

	/**
	 * Construye el resultado de una comprobación.
	 *
	 * @param string $status Gravedad o estado.
	 * @param string $title  Título.
	 * @param string $detail Explicación.
	 * @param string $link   Enlace del panel.
	 * @param string $ref    Volumen y página del ebook.
	 * @param string $id     Código estable, igual en todos los idiomas.
	 * @param array  $args   Datos que completan el texto.
	 * @return array
	 */
	private static function check( string $status, string $title, string $detail, string $link = '', string $ref = '', string $id = '', array $args = array() ): array {
		return array(
			'id'     => $id,
			'args'   => $args,
			'status' => $status,
			'title'  => $title,
			'detail' => $detail,
			'link'   => $link,
			'ref'    => $ref,
		);
	}

	/**
	 * Redacta un problema de marcado a partir de su código. Se guarda el código, no el texto, para poder mostrarlo en cualquier idioma.
	 *
	 * @param string $id   Código del problema.
	 * @param array  $args Datos que completan la frase.
	 * @return string
	 */
	public static function problem( string $id, array $args = array() ): string {
		$value = $args[0] ?? '';
		return match ( $id ) {
			'canonical_many'  => sprintf( /* translators: %d: number of canonical tags */ __( 'There are %d canonical tags.', 'espx-seo' ), $value ),
			'canonical_clash' => __( 'It combines noindex with a canonical to another URL: contradictory signals.', 'espx-seo' ),
			'markup_broken'   => sprintf( /* translators: %d: number of JSON-LD blocks */ _n( '%d JSON-LD block can’t be read.', '%d JSON-LD blocks can’t be read.', (int) $value, 'espx-seo' ), $value ),
			'markup_repeat'   => sprintf( /* translators: %s: list of schema types */ __( 'Repeated markup: %s.', 'espx-seo' ), $value ),
			'price'           => sprintf( /* translators: %s: price */ __( 'The markup says %s and that amount does not appear on the product page.', 'espx-seo' ), $value ),
			default           => '',
		};
	}

	/**
	 * Contenidos afectados por cada problema en el último análisis.
	 *
	 * @return array
	 */
	public static function counts(): array {
		global $wpdb;
		$counts = array();
		foreach ( $wpdb->get_col( $wpdb->prepare( "SELECT issues FROM %i WHERE issues <> ''", Support::table( 'audit' ) ) ) as $list ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
			foreach ( explode( ',', $list ) as $code ) {
				$counts[ $code ] = ( $counts[ $code ] ?? 0 ) + 1;
			}
		}
		return $counts;
	}

	/**
	 * Comprobaciones instantáneas del sitio.
	 *
	 * @return array
	 */
	public static function site_checks(): array {
		$s   = 'admin.php?page=espx-seo-settings&tab=';
		$out = array();
		$ok  = static fn( bool $pass, string $bad, string $title, string $good, string $fail, string $link = '', string $ref = '', string $id = '' ) => self::check( $pass ? 'ok' : $bad, $title, $pass ? $good : $fail, $link, $ref, $id );

		$out[] = $ok( (bool) get_option( 'blog_public' ), 'error', __( 'Search engine visibility', 'espx-seo' ), __( 'WordPress allows indexing.', 'espx-seo' ), __( 'WordPress is asking search engines not to index the site. Uncheck it before publishing.', 'espx-seo' ), 'options-reading.php', 'V1 p.67' );
		$out[] = $ok( 'https' === wp_parse_url( home_url(), PHP_URL_SCHEME ) || 'local' === wp_get_environment_type(), 'error', 'HTTPS', 'local' === wp_get_environment_type() ? __( 'Not checked in a local environment.', 'espx-seo' ) : __( 'The site uses a secure connection.', 'espx-seo' ), __( 'The site address uses http://. Install the certificate and change both URLs to https://.', 'espx-seo' ), 'options-general.php', 'V1 p.71' );
		$out[] = $ok( '' !== get_option( 'permalink_structure' ), 'error', __( 'Permalinks', 'espx-seo' ), __( 'URLs are readable.', 'espx-seo' ), __( 'URLs use ?p=123. Choose a structure with the name of the content.', 'espx-seo' ), 'options-permalink.php', 'V1 p.57' );
		$out[] = $ok( version_compare( PHP_VERSION, '8.2', '>=' ), 'warn', __( 'PHP version', 'espx-seo' ), 'PHP ' . PHP_VERSION . '.', sprintf( /* translators: %s: PHP version */ __( 'PHP %s is outdated. Ask your hosting provider for a newer version.', 'espx-seo' ), PHP_VERSION ), '', 'V1 p.49' );
		$other = Plugin::conflict();
		$out[] = $ok( '' === $other, 'warn', __( 'A single SEO plugin', 'espx-seo' ), __( 'No other plugin is writing metadata.', 'espx-seo' ), sprintf( /* translators: %s: plugin name */ __( '%s is active. Espx SEO works in compatibility mode and does not output metadata or markup.', 'espx-seo' ), $other ), 'admin.php?page=espx-seo-tools' );
		if ( Options::on( 'robots_manage' ) ) {
			$out[] = $ok( ! Robots::physical(), 'warn', 'robots.txt', __( 'WordPress generates it with your rules.', 'espx-seo' ), __( 'There is a physical robots.txt file on the server that overrides these settings. Delete it or edit it by hand.', 'espx-seo' ), $s . 'crawl', 'V1 p.63' );
		}
		// Contradicción clásica: bloquear en robots.txt algo que depende de un noindex.
		$clash = array();
		if ( 'noindex' === Options::get( 'facet_policy' ) ) {
			foreach ( Options::lines( 'robots_params' ) as $param ) {
				foreach ( Options::lines( 'facet_params' ) as $facet ) {
					if ( $param === $facet || ( '*' === substr( $facet, -1 ) && 0 === strpos( $param, rtrim( $facet, '*' ) ) ) ) {
						$clash[] = $param;
					}
				}
			}
		}
		$out[] = $ok( ! $clash, 'error', __( 'Crawling and indexing signals', 'espx-seo' ), __( 'robots.txt does not block anything that carries noindex.', 'espx-seo' ), sprintf( /* translators: %s: list of URL parameters */ __( 'In robots.txt you block parameters that carry noindex (%s): the search engine won’t be able to read the instruction.', 'espx-seo' ), implode( ', ', $clash ) ), $s . 'crawl', 'V2 p.92', 'crawl_signals' );
		$out[] = $ok( Options::on( 'bots_search' ), 'warn', __( 'AI search bots', 'espx-seo' ), __( 'They can read the website and cite you.', 'espx-seo' ), __( 'They are blocked: you can’t be cited in their answers.', 'espx-seo' ), $s . 'crawl', 'V2 p.85' );

		$missing = array_keys(
			array_filter(
				array(
					__( 'description', 'espx-seo' )       => ! Options::get( 'org_desc' ),
					__( 'address', 'espx-seo' )           => ! Options::get( 'org_city' ),
					__( 'phone or email', 'espx-seo' )    => ! Options::get( 'org_phone' ) && ! Options::get( 'org_email' ),
					__( 'official profiles', 'espx-seo' ) => ! Options::get( 'org_social' ),
					__( 'logo', 'espx-seo' )              => ! Options::get( 'org_logo' ) && ! get_theme_mod( 'custom_logo' ) && ! get_site_icon_url(),
				)
			)
		);
		$out[]   = $ok( ! $missing, 'warn', __( 'Company details', 'espx-seo' ), __( 'The entity is complete.', 'espx-seo' ), sprintf( /* translators: %s: list of missing data */ __( 'Missing: %s.', 'espx-seo' ), implode( ', ', $missing ) ), $s . 'entity', 'V2 p.17' );
		$out[]   = $ok( '' !== Options::get( 'home_desc' ), 'warn', __( 'Home page description', 'espx-seo' ), __( 'Written by hand.', 'espx-seo' ), __( 'It is empty: it is improvised from the content.', 'espx-seo' ), $s . 'metas', 'V1 p.75' );
		$out[]   = $ok( (bool) array_filter( (array) Options::get( 'noindex_pages' ) ), 'warn', __( 'Legal pages', 'espx-seo' ), __( 'You have chosen which ones stay out of the index.', 'espx-seo' ), __( 'No legal page carries noindex.', 'espx-seo' ), $s . 'indexing', 'V1 p.72' );
		if ( count( get_available_languages() ) > 0 || Hreflang::handled() ) {
			$by    = Hreflang::handled();
			$out[] = self::check( $by ? 'ok' : 'info', __( 'Languages', 'espx-seo' ), $by ? sprintf( /* translators: %s: multilingual plugin */ __( '%s manages the hreflang tags.', 'espx-seo' ), $by ) : __( 'If you have versions in other languages without a multilingual plugin, enter them on each item.', 'espx-seo' ), '', 'V1 p.44' );
		}

		$inactive = count( array_diff( array_keys( get_plugins() ), (array) get_option( 'active_plugins', array() ), array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) ) );
		$out[]    = $ok( 0 === $inactive, 'warn', __( 'Unused plugins', 'espx-seo' ), __( 'There are no inactive plugins.', 'espx-seo' ), sprintf( /* translators: %s: number of plugins */ _n( 'There is %s inactive plugin. Delete what you don’t need.', 'There are %s inactive plugins. Delete what you don’t need.', $inactive, 'espx-seo' ), number_format_i18n( $inactive ) ), 'plugins.php?plugin_status=inactive', 'V1 p.51' );
		$caches   = array_filter( array( 'wp-rocket/wp-rocket.php', 'w3-total-cache/w3-total-cache.php', 'litespeed-cache/litespeed-cache.php', 'wp-super-cache/wp-cache.php', 'wp-fastest-cache/wpFastestCache.php', 'cache-enabler/cache-enabler.php', 'breeze/breeze.php', 'sg-cachepress/sg-cachepress.php' ), 'is_plugin_active' );
		$out[]    = count( $caches ) > 1
			? self::check( 'error', __( 'Cache', 'espx-seo' ), __( 'Several cache plugins are active at once. Keep only one.', 'espx-seo' ), 'plugins.php', 'V1 p.50' )
			: self::check( $caches || ( defined( 'WP_CACHE' ) && WP_CACHE ) ? 'ok' : 'warn', __( 'Cache', 'espx-seo' ), $caches || ( defined( 'WP_CACHE' ) && WP_CACHE ) ? __( 'A page cache is active.', 'espx-seo' ) : __( 'No page cache was detected. Check with your hosting provider: it may be on the server.', 'espx-seo' ), '', 'V1 p.50' );

		if ( Plugin::woo() ) {
			$out[] = $ok( (bool) Schema::return_policy(), 'warn', __( 'Returns policy', 'espx-seo' ), __( 'Declared in the markup.', 'espx-seo' ), __( 'Not declared: search engines and shopping agents can’t read it.', 'espx-seo' ), $s . 'entity', 'V2 p.108' );
			$zones = class_exists( 'WC_Shipping_Zones' ) ? count( \WC_Shipping_Zones::get_zones() ) : 0;
			$out[] = $ok( (bool) Options::get( 'shipping' ) || $zones > 0, 'warn', __( 'Shipping', 'espx-seo' ), __( 'Shipping rates are set up.', 'espx-seo' ), __( 'There are no shipping zones or declared rates.', 'espx-seo' ), $s . 'entity', 'V2 p.94' );
			$out[] = $ok( 'yes' === get_option( 'woocommerce_enable_reviews' ), 'warn', __( 'Product reviews', 'espx-seo' ), __( 'Turned on.', 'espx-seo' ), __( 'Turned off in WooCommerce. They add natural language and trust.', 'espx-seo' ), 'admin.php?page=wc-settings&tab=products', 'V1 p.88' );
			if ( version_compare( WC_VERSION, '11.0', '>=' ) ) {
				$out[] = $ok( 'yes' === get_option( 'woocommerce_customer_stock_notifications_allow_signups', 'no' ), 'info', __( 'Back-in-stock alert', 'espx-seo' ), __( 'WooCommerce notifies customers when stock returns.', 'espx-seo' ), __( 'WooCommerce includes a form to notify customers of restocking. Turn it on to capture that demand.', 'espx-seo' ), 'admin.php?page=wc-settings&tab=products', 'V1 p.92' );
			}
			foreach ( Facets::rules() as $rule ) {
				if ( ! $rule['title'] || ! $rule['desc'] || ! $rule['intro'] ) {
					$out[] = self::check( 'warn', __( 'Incomplete strategic facet', 'espx-seo' ), sprintf( /* translators: %s: page path */ __( '%s needs its own title, description and text to justify being indexed.', 'espx-seo' ), wp_make_link_relative( $rule['url'] ) ), $s . 'indexing', 'V2 p.68' );
				}
			}
		}
		return (array) apply_filters( 'espx_seo_site_checks', $out );
	}

	/**
	 * Puntuación de 0 a 100; lo urgente pesa el triple.
	 *
	 * @param array $checks Resultados de las comprobaciones.
	 * @return int
	 */
	public static function score( array $checks ): int {
		$max = 0;
		$got = 0;
		foreach ( $checks as $check ) {
			if ( 'info' === $check['status'] ) {
				continue;
			}
			$weight = 'error' === $check['status'] ? 3 : 1;
			$max   += $weight;
			$got   += 'ok' === $check['status'] ? $weight : 0;
		}
		return $max ? (int) round( 100 * $got / $max ) : 100;
	}

	/**
	 * Pinta una comprobación en la lista.
	 *
	 * @param array $check Resultado o nombre de la comprobación.
	 */
	public static function check_item( array $check ): void {
		$labels = array(
			'ok'    => __( 'Good', 'espx-seo' ),
			'warn'  => __( 'Could be better', 'espx-seo' ),
			'error' => __( 'Urgent', 'espx-seo' ),
			'info'  => __( 'Info', 'espx-seo' ),
		);
		echo '<li class="espx-check-' . esc_attr( $check['status'] ) . '"><span class="espx-pill">' . esc_html( $labels[ $check['status'] ] ) . '</span><div><strong>' . esc_html( $check['title'] ) . '</strong> ' . esc_html( $check['detail'] );
		if ( $check['link'] && 'ok' !== $check['status'] ) {
			echo ' <a href="' . esc_url( admin_url( $check['link'] ) ) . '">' . esc_html__( 'Fix', 'espx-seo' ) . '</a>';
		}
		echo $check['ref'] ? ' <span class="espx-ref">' . esc_html( $check['ref'] ) . '</span>' : '';
		echo '</div></li>';
	}

	/* ---------- 2. Contenido ---------- */

	/**
	 * Incidencias que se detectan: código => array( gravedad, texto, referencia )
	 *
	 * @return array
	 */
	public static function issues(): array {
		return array(
			'title_long'  => array( 'warn', __( 'Title over 60 characters', 'espx-seo' ), 'V1 p.75' ),
			'title_short' => array( 'info', __( 'Title under 25 characters', 'espx-seo' ), 'V2 p.64' ),
			'title_dup'   => array( 'error', __( 'Title repeated on another URL', 'espx-seo' ), 'V1 p.47' ),
			'desc_empty'  => array( 'error', __( 'No meta description', 'espx-seo' ), 'V1 p.47' ),
			'desc_long'   => array( 'warn', __( 'Description over 160 characters', 'espx-seo' ), 'V1 p.75' ),
			'desc_short'  => array( 'info', __( 'Description under 70 characters', 'espx-seo' ), 'V2 p.64' ),
			'desc_dup'    => array( 'warn', __( 'Description repeated on another URL', 'espx-seo' ), 'V1 p.47' ),
			'kw_dup'      => array( 'error', __( 'Repeated keyword: possible cannibalization', 'espx-seo' ), 'V1 p.38' ),
			'kw_title'    => array( 'warn', __( 'The keyword does not appear in the title', 'espx-seo' ), 'V1 p.75' ),
			'thin'        => array( 'warn', __( 'Thin content', 'espx-seo' ), 'V2 p.68' ),
			'body_dup'    => array( 'error', __( 'Text identical to another URL', 'espx-seo' ), 'V1 p.46' ),
			'h1_body'     => array( 'warn', __( 'It has an H1 within the content besides the title', 'espx-seo' ), 'V1 p.68' ),
			'h_jump'      => array( 'info', __( 'Jumps in the heading hierarchy', 'espx-seo' ), 'V1 p.68' ),
			'h_empty'     => array( 'warn', __( 'Empty headings', 'espx-seo' ), 'V1 p.68' ),
			'h_none'      => array( 'info', __( 'Long text without headings', 'espx-seo' ), 'V2 p.44' ),
			'para_long'   => array( 'info', __( 'Paragraphs over 150 words, hard to extract', 'espx-seo' ), 'V2 p.44' ),
			'alt'         => array( 'warn', __( 'Images without alt text in the content', 'espx-seo' ), 'V1 p.81' ),
			'anchor'      => array( 'warn', __( 'Links with generic text (“click here”, “see more”)', 'espx-seo' ), 'V1 p.68' ),
			'param_link'  => array( 'warn', __( 'Links to URLs with filter parameters', 'espx-seo' ), 'V1 p.78' ),
			'orphan'      => array( 'warn', __( 'No internal links from content or menus', 'espx-seo' ), 'V1 p.68' ),
			'slug_long'   => array( 'info', __( 'Long URL (more than 6 words)', 'espx-seo' ), 'V1 p.57' ),
			'slug_year'   => array( 'warn', __( 'The URL contains a year: each edition would start from scratch', 'espx-seo' ), 'V1 p.95' ),
			'slug_chars'  => array( 'info', __( 'The URL contains underscores or encoded characters', 'espx-seo' ), 'V1 p.59' ),
			'old'         => array( 'info', __( 'Post not updated for over a year', 'espx-seo' ), 'V1 p.83' ),
			'vague'       => array( 'info', __( 'Vague phrases (“high quality”, “ideal for any occasion”)', 'espx-seo' ), 'V2 p.96' ),
			'term_empty'  => array( 'warn', __( 'Category with products but no text of its own', 'espx-seo' ), 'V1 p.80' ),
			'p_image'     => array( 'error', __( 'Product without an image', 'espx-seo' ), 'V1 p.81' ),
			'p_gallery'   => array( 'info', __( 'Product with a single image', 'espx-seo' ), 'V1 p.81' ),
			'p_price'     => array( 'error', __( 'Product without a price', 'espx-seo' ), 'V2 p.95' ),
			'p_short'     => array( 'warn', __( 'Product without a short description', 'espx-seo' ), 'V1 p.80' ),
			'p_cat'       => array( 'error', __( 'Product without a category', 'espx-seo' ), 'V1 p.64' ),
			'p_brand'     => array( 'warn', __( 'Product without a brand', 'espx-seo' ), 'V2 p.94' ),
			'p_ids'       => array( 'warn', __( 'Product without GTIN or MPN', 'espx-seo' ), 'V2 p.94' ),
			'p_attrs'     => array( 'warn', __( 'Product with fewer than two visible attributes', 'espx-seo' ), 'V2 p.108' ),
			'p_what'      => array( 'info', __( 'No quotable summary (what it is, who it is for)', 'espx-seo' ), 'V2 p.96' ),
			'p_oos'       => array( 'warn', __( 'Out of stock without saying whether it will be restocked or retired', 'espx-seo' ), 'V1 p.91' ),
		);
	}

	/**
	 * Cola de objetos a analizar.
	 *
	 * @return array
	 */
	private static function queue(): array {
		$queue = array();
		foreach ( Support::post_types() as $type ) {
			foreach ( get_posts(
				array(
					'post_type'        => $type,
					'post_status'      => 'publish',
					'fields'           => 'ids',
					'posts_per_page'   => -1,
					'has_password'     => false,
					'orderby'          => 'ID',
					'order'            => 'ASC',
					'suppress_filters' => true,
				)
			) as $id ) {
				$queue[] = 'p' . $id;
			}
		}
		foreach ( Support::taxonomies() as $taxonomy ) {
			$ids = get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'fields'     => 'ids',
					'hide_empty' => true,
				)
			);
			foreach ( is_array( $ids ) ? $ids : array() as $id ) {
				$queue[] = 't' . $id;
			}
		}
		return $queue;
	}

	/**
	 * Atiende un paso del análisis de contenido.
	 */
	public static function ajax_scan(): void {
		check_ajax_referer( 'espx_ajax' );
		if ( ! current_user_can( Plugin::cap() ) ) {
			wp_send_json_error( null, 403 );
		}
		wp_send_json_success( self::step( absint( $_POST['offset'] ?? 0 ) ) );
	}

	/**
	 * Un paso del análisis. El paso 0 reinicia; el último cruza enlaces, títulos y palabras clave.
	 *
	 * @param int $offset Posición desde la que se continúa.
	 * @return array
	 */
	public static function step( int $offset ): array {
		global $wpdb;
		$table = Support::table( 'audit' );
		if ( 0 === $offset ) {
			$wpdb->query( $wpdb->prepare( 'TRUNCATE TABLE %i', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
			set_transient( 'espx_scan_queue', self::queue(), HOUR_IN_SECONDS );
		}
		$queue = (array) get_transient( 'espx_scan_queue' );
		$slice = array_slice( $queue, $offset, self::BATCH );
		foreach ( $slice as $item ) {
			$row = 'p' === $item[0] ? self::scan_post( (int) substr( $item, 1 ) ) : self::scan_term( (int) substr( $item, 1 ) );
			if ( $row ) {
				$row['issues'] = implode( ',', $row['issues'] );
				$row['links']  = implode( ',', array_unique( $row['links'] ) );
				$wpdb->replace( $table, $row ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
			}
		}
		$next = $offset + count( $slice );
		if ( $next >= count( $queue ) ) {
			self::cross();
			delete_transient( 'espx_scan_queue' );
			update_option(
				'espx_seo_audit',
				array(
					'finished' => time(),
					'items'    => count( $queue ),
				),
				false
			);
			return array(
				'done'  => true,
				'next'  => $next,
				'total' => count( $queue ),
			);
		}
		return array(
			'done'  => false,
			'next'  => $next,
			'total' => count( $queue ),
		);
	}

	/**
	 * Huella de un texto para detectar repeticiones.
	 *
	 * @param string $text Texto.
	 * @return string
	 */
	private static function key( string $text ): string {
		return '' === $text ? '' : md5( mb_strtolower( $text ) );
	}

	/**
	 * Fila inicial con las comprobaciones de título y descripción.
	 *
	 * @param string $type  Tipo de contenido, taxonomía u objeto.
	 * @param int    $id    Identificador.
	 * @param string $label Nombre visible.
	 * @param string $url   Dirección de la página.
	 * @param array  $meta  Título y descripción ya resueltos.
	 * @param string $kw    Palabra clave.
	 * @return array
	 */
	private static function row( string $type, int $id, string $label, string $url, array $meta, string $kw ): array {
		$issues = array();
		$length = mb_strlen( $meta[0] );
		if ( $length > 60 ) {
			$issues[] = 'title_long';
		} elseif ( $length < 25 ) {
			$issues[] = 'title_short';
		}
		$length = mb_strlen( $meta[1] );
		if ( 0 === $length ) {
			$issues[] = 'desc_empty';
		} elseif ( $length > 160 ) {
			$issues[] = 'desc_long';
		} elseif ( $length < 70 ) {
			$issues[] = 'desc_short';
		}
		if ( '' !== $kw && false === strpos( remove_accents( mb_strtolower( $meta[0] ) ), remove_accents( mb_strtolower( $kw ) ) ) ) {
			$issues[] = 'kw_title';
		}
		return array(
			'otype'     => $type,
			'oid'       => $id,
			'label'     => mb_substr( $label, 0, 190 ),
			'lang'      => taxonomy_exists( $type ) ? Languages::of_term( $id ) : Languages::of_post( $id ),
			'url_key'   => md5( Support::path( $url ) ),
			'title_key' => self::key( $meta[0] ),
			'desc_key'  => self::key( $meta[1] ),
			'body_key'  => '',
			'kw'        => mb_substr( mb_strtolower( $kw ), 0, 100 ),
			'issues'    => $issues,
			'links'     => array(),
		);
	}

	/**
	 * Analiza una entrada, página o producto.
	 *
	 * @param int $id Identificador.
	 * @return array|null
	 */
	private static function scan_post( int $id ): ?array {
		$post = get_post( $id );
		if ( ! $post || 'noindex' === Support::meta( 'post', $id, 'robots' ) || in_array( Support::meta( 'post', $id, 'life' ), array( 'discontinued', 'gone' ), true ) || in_array( $id, Options::noindex_pages(), true ) ) {
			return null;
		}
		$woo = Plugin::woo();
		if ( $woo && in_array( $id, array_map( 'wc_get_page_id', array( 'cart', 'checkout', 'myaccount', 'shop' ) ), true ) ) {
			return null;
		}
		$url  = (string) get_permalink( $post );
		$row  = self::row( $post->post_type, $id, get_the_title( $post ), $url, Meta::for_object( array( 'post', $id ), (int) get_option( 'page_on_front' ) === $id ), (string) Support::meta( 'post', $id, 'kw' ) );
		$html = Support::expand( $post->post_content ) . ' ' . $post->post_excerpt;
		self::scan_html( $row, $html );

		$text  = Support::plain( $post->post_content . ' ' . $post->post_excerpt . ' ' . Support::meta( 'post', $id, 'what' ) . ' ' . Support::meta( 'post', $id, 'who' ) );
		$words = str_word_count( remove_accents( $text ) );
		$min   = array(
			'product' => 80,
			'page'    => 100,
		)[ $post->post_type ] ?? 300;
		if ( $words < $min && 'builder' !== get_post_meta( $id, '_elementor_edit_mode', true ) ) {
			$row['issues'][] = 'thin';
		}
		if ( $words > 20 ) {
			$row['body_key'] = md5( mb_strtolower( Support::plain( $post->post_content ? $post->post_content : $post->post_excerpt ) ) );
		}
		self::scan_slug( $row, $post->post_name, (bool) preg_match( '/(^|-)20\d{2}(-|$)/', $post->post_name ) && 'product' !== $post->post_type );
		if ( 'post' === $post->post_type && strtotime( $post->post_modified_gmt ) < time() - YEAR_IN_SECONDS ) {
			$row['issues'][] = 'old';
		}
		if ( 'product' === $post->post_type && $woo ) {
			self::scan_product( $row, wc_get_product( $id ) );
		}
		return $row;
	}

	/**
	 * Añade las comprobaciones propias de un producto.
	 *
	 * @param array $row     Fila del análisis.
	 * @param mixed $product Producto.
	 */
	private static function scan_product( array &$row, mixed $product ): void {
		if ( ! $product instanceof \WC_Product ) {
			return;
		}
		$id   = $product->get_id();
		$gtin = method_exists( $product, 'get_global_unique_id' ) ? $product->get_global_unique_id() : '';
		if ( ! $gtin && $product->is_type( 'variable' ) ) {
			foreach ( $product->get_children() as $child ) {
				$gtin = $gtin ? $gtin : (string) get_post_meta( $child, '_global_unique_id', true );
			}
		}
		$mpn           = method_exists( $product, 'get_mpn' ) ? $product->get_mpn() : '';
		$tests         = array(
			'p_image'   => ! $product->get_image_id(),
			'p_gallery' => $product->get_image_id() && ! $product->get_gallery_image_ids(),
			'p_price'   => '' === $product->get_price() && ! $product->is_type( 'grouped' ),
			'p_short'   => '' === trim( $product->get_short_description() ),
			'p_cat'     => ! array_diff( $product->get_category_ids(), array( (int) get_option( 'default_product_cat' ) ) ),
			'p_brand'   => '' === Support::brand( $product ),
			'p_ids'     => ! $gtin && ! $mpn,
			'p_attrs'   => count( Schema::attributes( $product ) ) < 2,
			'p_what'    => '' === Support::meta( 'post', $id, 'what' ),
			'p_oos'     => ! $product->is_in_stock() && '' === Support::meta( 'post', $id, 'life' ),
		);
		$row['issues'] = array_merge( $row['issues'], array_keys( array_filter( $tests ) ) );
	}

	/**
	 * Analiza una categoría o etiqueta.
	 *
	 * @param int $id Identificador.
	 * @return array|null
	 */
	private static function scan_term( int $id ): ?array {
		$term = get_term( $id );
		if ( ! $term instanceof \WP_Term || '' !== Meta::term_noindex( $term ) ) {
			return null;
		}
		$row  = self::row( $term->taxonomy, $id, $term->name, (string) get_term_link( $term ), Meta::for_object( array( 'term', $id ) ), (string) Support::meta( 'term', $id, 'kw' ) );
		$html = $term->description . ' ' . Support::meta( 'term', $id, 'intro' ) . ' ' . Support::meta( 'term', $id, 'guide' );
		self::scan_html( $row, $html );
		if ( str_word_count( remove_accents( Support::plain( $html ) ) ) < 30 ) {
			$row['issues'][] = 'term_empty';
		}
		foreach ( (array) Support::meta( 'term', $id, 'links' ) as $link ) {
			if ( is_array( $link ) && '' !== Support::path( $link['url'] ) ) {
				$row['links'][] = md5( Support::path( $link['url'] ) );
			}
		}
		self::scan_slug( $row, $term->slug, (bool) preg_match( '/(^|-)20\d{2}(-|$)/', $term->slug ) );
		return $row;
	}

	/**
	 * Revisa la longitud y los caracteres de la URL.
	 *
	 * @param array  $row  Fila del análisis.
	 * @param string $slug Parte final de la URL.
	 * @param bool   $year Si la URL lleva un año que no debería.
	 */
	private static function scan_slug( array &$row, string $slug, bool $year ): void {
		if ( count( explode( '-', $slug ) ) > 6 ) {
			$row['issues'][] = 'slug_long';
		}
		if ( $year ) {
			$row['issues'][] = 'slug_year';
		}
		if ( preg_match( '/_|%/', $slug ) ) {
			$row['issues'][] = 'slug_chars';
		}
	}

	/**
	 * Encabezados, imágenes, enlaces y legibilidad del HTML guardado.
	 *
	 * @param array  $row  Fila del análisis.
	 * @param string $html Código HTML.
	 */
	private static function scan_html( array &$row, string $html ): void {
		preg_match_all( '/<h([1-6])\b[^>]*>(.*?)<\/h\1>/is', $html, $heads );
		$levels = array_map( 'intval', $heads[1] );
		if ( in_array( 1, $levels, true ) ) {
			$row['issues'][] = 'h1_body';
		}
		$last = 1;
		foreach ( $levels as $i => $level ) {
			if ( '' === trim( wp_strip_all_tags( $heads[2][ $i ] ) ) && false === stripos( $heads[2][ $i ], '<img' ) ) {
				$row['issues'][] = 'h_empty';
			}
			if ( $level > $last + 1 ) {
				$row['issues'][] = 'h_jump';
			}
			$last = $level;
		}
		if ( ! $levels && str_word_count( remove_accents( wp_strip_all_tags( $html ) ) ) > 400 ) {
			$row['issues'][] = 'h_none';
		}
		foreach ( preg_split( '/<\/p>|\n\s*\n/i', $html ) as $paragraph ) {
			if ( str_word_count( remove_accents( wp_strip_all_tags( $paragraph ) ) ) > 150 ) {
				$row['issues'][] = 'para_long';
				break;
			}
		}
		if ( preg_match_all( '/<img\b[^>]*>/i', $html, $images ) ) {
			foreach ( $images[0] as $image ) {
				if ( ! preg_match( '/\salt=(["\'])\s*\S/i', $image ) ) {
					$row['issues'][] = 'alt';
					break;
				}
			}
		}
		if ( preg_match_all( '/<a\b[^>]*href=(["\'])(.*?)\1[^>]*>(.*?)<\/a>/is', $html, $links ) ) {
			foreach ( $links[2] as $i => $href ) {
				if ( self::generic( $links[3][ $i ] ) ) {
					$row['issues'][] = 'anchor';
				}
				$href = html_entity_decode( $href );
				if ( '' === $href || '#' === $href[0] || preg_match( '/^(mailto|tel|javascript):/i', $href ) ) {
					continue;
				}
				$path = Support::path( $href );
				if ( '' !== $path ) {
					$row['links'][] = md5( $path );
					if ( preg_match( '/[?&](filter_|min_price|max_price|orderby|rating_filter)/', $href ) ) {
						$row['issues'][] = 'param_link';
					}
				}
			}
		}
		if ( preg_match( '/alta calidad|m[áa]xima calidad|ideal para cualquier|m[áa]ximo rendimiento|haute qualit[ée]|high quality/iu', $html ) ) {
			$row['issues'][] = 'vague';
		}
		$row['issues'] = array_values( array_unique( $row['issues'] ) );
	}

	/**
	 * Indica si un texto de enlace no describe su destino.
	 *
	 * @param string $text Texto.
	 * @return bool
	 */
	private static function generic( string $text ): bool {
		return in_array( remove_accents( mb_strtolower( trim( wp_strip_all_tags( $text ), " \t\n.:»>→" ) ) ), array( 'haz clic aqui', 'clic aqui', 'click aqui', 'aqui', 'ver mas', 'leer mas', 'mas', 'mas informacion', 'saber mas', 'cliquez ici', 'ici', 'en savoir plus', 'lire la suite', 'voir plus', 'click here', 'here', 'read more', 'learn more' ), true );
	}

	/**
	 * Cruces entre URL: repeticiones y contenidos huérfanos.
	 */
	private static function cross(): void {
		global $wpdb;
		$table = Support::table( 'audit' );
		foreach ( array(
			'title_key' => 'title_dup',
			'desc_key'  => 'desc_dup',
			'body_key'  => 'body_dup',
			'kw'        => 'kw_dup',
		) as $column => $code ) {
			$wpdb->query( $wpdb->prepare( "UPDATE %i SET issues = TRIM(BOTH ',' FROM CONCAT(issues, ',', %s)) WHERE (lang, %i) IN (SELECT lang, v FROM (SELECT lang, %i v FROM %i WHERE %i <> '' GROUP BY lang, %i HAVING COUNT(*) > 1) d)", $table, $code, $column, $column, $table, $column, $column ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
		}
		$count = array();
		$from  = 0;
		do {
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT url_key, links FROM %i WHERE links <> '' ORDER BY otype, oid LIMIT %d, 500", $table, $from ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
			foreach ( $rows as $row ) {
				foreach ( explode( ',', $row->links ) as $key ) {
					if ( $key !== $row->url_key ) {
						$count[ $key ] = ( $count[ $key ] ?? 0 ) + 1;
					}
				}
			}
			$from += 500;
			$more  = 500 === count( $rows );
		} while ( $more );
		foreach ( wp_get_nav_menus() as $menu ) {
			foreach ( Support::either( wp_get_nav_menu_items( $menu ), array() ) as $item ) {
				$path = Support::path( (string) $item->url );
				if ( '' !== $path ) {
					$count[ md5( $path ) ] = ( $count[ md5( $path ) ] ?? 0 ) + 1;
				}
			}
		}
		foreach ( self::block_links() as $path ) {
			$count[ md5( $path ) ] = ( $count[ md5( $path ) ] ?? 0 ) + 1;
		}
		foreach ( array_chunk( $count, 200, true ) as $chunk ) {
			foreach ( $chunk as $key => $n ) {
				$wpdb->update( $table, array( 'inlinks' => $n ), array( 'url_key' => $key ), array( '%d' ), array( '%s' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
			}
		}
		// Productos y categorías ya se enlazan desde los listados; las entradas, desde el blog.
		$wpdb->query( $wpdb->prepare( "UPDATE %i SET issues = TRIM(BOTH ',' FROM CONCAT(issues, ',orphan')) WHERE inlinks = 0 AND otype IN ('page','post') AND oid <> %d", $table, (int) get_option( 'page_on_front' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
	}

	/**
	 * Rutas enlazadas desde la navegación y las plantillas de un tema de bloques, guardadas o en los archivos del tema.
	 *
	 * @return array
	 */
	private static function block_links(): array {
		$parts = array();
		if ( wp_is_block_theme() ) {
			foreach ( array( 'wp_template', 'wp_template_part' ) as $type ) {
				$parts = array_merge( $parts, wp_list_pluck( get_block_templates( array(), $type ), 'content' ) );
			}
		}
		$layout = implode( "\n", $parts );
		for ( $i = 0; $i < 3; $i++ ) { // Un patrón puede contener otro.
			$layout = (string) preg_replace_callback( '/<!-- wp:pattern (\{.*?\}) \/-->/s', static fn( $m ) => Support::pattern( (string) ( json_decode( $m[1], true )['slug'] ?? '' ) ), $layout );
		}
		$menus = get_posts(
			array(
				'post_type'      => 'wp_navigation',
				'posts_per_page' => 100,
				'post_status'    => 'publish',
			)
		);
		preg_match_all( '/<!-- wp:navigation (\{.*?\} )?\/?-->/s', $layout, $blocks );
		$used = array();
		foreach ( $blocks[1] as $attrs ) {
			// Un bloque Navegación sin menú elegido muestra el último que se creó.
			$used[] = (int) ( json_decode( $attrs, true )['ref'] ?? ( $menus[0]->ID ?? 0 ) );
		}
		$html = $layout;
		$all  = $layout;
		foreach ( $menus as $menu ) {
			$html .= "\n" . $menu->post_content;
			$all  .= in_array( $menu->ID, $used, true ) ? "\n" . $menu->post_content : '';
		}
		preg_match_all( '/"url":"([^"]+)"|href="([^"]+)"/', $html, $found );
		$urls = array_map( 'stripslashes', array_filter( array_merge( $found[1], $found[2] ) ) );
		if ( preg_match( '/<!-- wp:page-list (?!\{[^}]*"parentPageID":[1-9])/', $all ) ) {
			$urls = array_merge( $urls, array_map( 'get_permalink', get_pages() ) );
		}
		return array_filter( array_map( static fn( $url ) => Support::path( (string) $url ), $urls ), 'strlen' );
	}

	/* ---------- 3. Inspección de una URL ---------- */

	/**
	 * Atiende la inspección de una URL.
	 */
	public static function ajax_inspect(): void {
		check_ajax_referer( 'espx_ajax' );
		if ( ! current_user_can( Plugin::cap() ) ) {
			wp_send_json_error( null, 403 );
		}
		ob_start();
		echo '<ul class="espx-todo">';
		foreach ( self::inspect( esc_url_raw( trim( (string) wp_unslash( $_POST['url'] ?? '' ) ) ) ) as $check ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Sanitizado según su tipo.
			self::check_item( $check );
		}
		echo '</ul>';
		wp_send_json_success( ob_get_clean() );
	}

	/**
	 * Descarga la página como la ve un buscador y comprueba el HTML final.
	 *
	 * @param string $url Dirección de la página.
	 * @return array
	 */
	public static function inspect( string $url ): array {
		$url = '' === $url ? home_url( '/' ) : ( '/' === $url[0] ? home_url( $url ) : $url );
		if ( '' === Support::path( $url ) ) {
			return array( self::check( 'error', __( 'External URL', 'espx-seo' ), __( 'Only addresses on this site can be inspected.', 'espx-seo' ) ) );
		}
		$response = wp_remote_get(
			$url,
			array(
				'timeout'     => 20,
				'redirection' => 0,
				'sslverify'   => 'local' !== wp_get_environment_type(),
				'user-agent'  => 'Espx SEO Inspector',
			)
		);
		if ( is_wp_error( $response ) ) {
			return array( self::check( 'error', __( 'No response', 'espx-seo' ), $response->get_error_message() ) );
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$out  = array( self::check( 200 === $code ? 'ok' : ( $code >= 400 ? 'error' : 'warn' ), __( 'Response', 'espx-seo' ), wp_remote_retrieve_header( $response, 'location' ) ? sprintf( /* translators: 1: HTTP status code, 2: destination URL */ __( 'Code %1$d to %2$s.', 'espx-seo' ), $code, wp_remote_retrieve_header( $response, 'location' ) ) : sprintf( /* translators: %d: HTTP status code */ __( 'Code %d.', 'espx-seo' ), $code ) ) );
		$html = (string) wp_remote_retrieve_body( $response );
		if ( 200 !== $code || '' === $html ) {
			return $out;
		}
		return array_merge( $out, self::inspect_html( $html, $url, (string) wp_remote_retrieve_header( $response, 'x-robots-tag' ) ) );
	}

	/**
	 * Comprueba el HTML final de una página.
	 *
	 * @param string $html   Código HTML.
	 * @param string $url    Dirección de la página.
	 * @param string $header Cabecera X-Robots-Tag de la respuesta.
	 * @return array
	 */
	public static function inspect_html( string $html, string $url, string $header = '' ): array {
		$dom = new \DOMDocument();
		libxml_use_internal_errors( true );
		$dom->loadHTML( '<?xml encoding="UTF-8">' . $html );
		libxml_clear_errors();
		$xp    = new \DOMXPath( $dom );
		$out   = array();
		$text  = static function ( string $query ) use ( $xp ): array {
			$found = array();
			foreach ( $xp->query( $query ) as $node ) {
				$found[] = trim( preg_replace( '/\s+/u', ' ', $node->nodeValue ) );
			}
			return $found;
		};
		$one   = static function ( array $found, string $name, int $max, string $ref ) {
			$n = count( $found );
			if ( 1 !== $n ) {
				return self::check( 'error', $name, $n ? sprintf( /* translators: %d: number of times */ __( 'It appears %d times: another plugin or the theme is writing it too.', 'espx-seo' ), $n ) : __( 'It is not on the page.', 'espx-seo' ), '', $ref );
			}
			$length = mb_strlen( $found[0] );
			return self::check( $length > 0 && $length <= $max ? 'ok' : 'warn', $name, sprintf( /* translators: 1: text, 2: number of characters */ __( '“%1$s” (%2$d characters)', 'espx-seo' ), $found[0], $length ), '', $ref );
		};
		$out[] = $one( $text( '//head/title' ), __( 'Title', 'espx-seo' ), 60, 'V1 p.75' );
		$out[] = $one( $text( '//meta[@name="description"]/@content' ), __( 'Meta description', 'espx-seo' ), 160, 'V1 p.75' );

		$robots  = strtolower( implode( ', ', $text( '//meta[@name="robots"]/@content' ) ) . ' ' . $header );
		$noindex = false !== strpos( $robots, 'noindex' );
		$out[]   = self::check( $noindex ? 'info' : 'ok', __( 'Indexing', 'espx-seo' ), $noindex ? __( 'It carries noindex. Check that this is what you want.', 'espx-seo' ) : __( 'It can be indexed.', 'espx-seo' ), '', 'V1 p.62' );
		$canon   = $text( '//link[@rel="canonical"]/@href' );
		if ( count( $canon ) > 1 ) {
			$out[] = self::check( 'error', __( 'Canonical', 'espx-seo' ), self::problem( 'canonical_many', array( count( $canon ) ) ), '', 'V2 p.93', 'canonical_many', array( count( $canon ) ) );
		} elseif ( ! $canon ) {
			$out[] = self::check( $noindex ? 'ok' : 'warn', __( 'Canonical', 'espx-seo' ), $noindex ? __( 'None, which is correct on a page with noindex.', 'espx-seo' ) : __( 'It is not on the page.', 'espx-seo' ), '', 'V2 p.92' );
		} else {
			$self  = Support::path( $canon[0] ) === Support::path( $url );
			$out[] = self::check( $noindex && ! $self ? 'error' : ( $self ? 'ok' : 'info' ), __( 'Canonical', 'espx-seo' ), $noindex && ! $self ? self::problem( 'canonical_clash' ) : ( $self ? __( 'It points to itself.', 'espx-seo' ) : sprintf( /* translators: %s: URL */ __( 'It points to another URL: %s', 'espx-seo' ), $canon[0] ) ), '', 'V2 p.92', 'canonical_clash' );
		}

		$h1    = $text( '//h1' );
		$out[] = self::check( 1 === count( $h1 ) ? 'ok' : 'error', 'H1', 1 === count( $h1 ) ? sprintf( /* translators: %s: heading text */ __( '“%s”', 'espx-seo' ), $h1[0] ) : ( $h1 ? sprintf( /* translators: 1: number of H1 headings, 2: their texts */ __( 'There are %1$d H1 headings: %2$s', 'espx-seo' ), count( $h1 ), implode( ' · ', array_slice( $h1, 0, 4 ) ) ) : __( 'There is no H1.', 'espx-seo' ) ), '', 'V1 p.68' );
		$last  = 0;
		$jumps = 0;
		foreach ( $xp->query( '//main//*[self::h1 or self::h2 or self::h3 or self::h4 or self::h5 or self::h6]' ) as $node ) {
			$level  = (int) $node->nodeName[1];
			$jumps += $last && $level > $last + 1 ? 1 : 0;
			$last   = $level;
		}
		$out[] = self::check( $jumps ? 'warn' : 'ok', __( 'Heading hierarchy', 'espx-seo' ), $jumps ? sprintf( /* translators: %d: number of skipped levels */ _n( 'There is %d skipped level.', 'There are %d skipped levels.', $jumps, 'espx-seo' ), $jumps ) : __( 'No skipped levels.', 'espx-seo' ), '', 'V1 p.68' );

		$noalt    = $xp->query( '//img[not(@alt)]' )->length;
		$out[]    = self::check( $noalt ? 'warn' : 'ok', __( 'Images', 'espx-seo' ), $noalt ? sprintf( /* translators: %d: number of images */ _n( '%d image without an alt attribute.', '%d images without an alt attribute.', $noalt, 'espx-seo' ), $noalt ) : __( 'They all have an alt attribute.', 'espx-seo' ), '', 'V1 p.81' );
		$generic  = 0;
		$internal = 0;
		foreach ( $xp->query( '//a[@href]' ) as $link ) {
			$internal += '' !== Support::path( $link->getAttribute( 'href' ) ) ? 1 : 0;
			$generic  += self::generic( $link->nodeValue ) && ! $link->getAttribute( 'aria-label' ) ? 1 : 0;
		}
		$out[] = self::check( $generic ? 'warn' : 'ok', __( 'Links', 'espx-seo' ), $generic ? sprintf( /* translators: 1: internal links, 2: links with generic text */ __( 'Internal links: %1$d. With generic text: %2$d.', 'espx-seo' ), $internal, $generic ) : sprintf( /* translators: %d: internal links */ __( 'Internal links: %d. All with descriptive text.', 'espx-seo' ), $internal ), '', 'V1 p.68' );

		// Datos estructurados: que se puedan leer, sin tipos duplicados y con el mismo precio que ve el cliente.
		$types = array();
		$price = array();
		$bad   = 0;
		foreach ( $xp->query( '//script[@type="application/ld+json"]' ) as $script ) {
			$data = json_decode( $script->nodeValue, true );
			if ( ! is_array( $data ) ) {
				++$bad;
				continue;
			}
			$nodes = isset( $data['@graph'] ) ? $data['@graph'] : ( isset( $data[0] ) ? $data : array( $data ) );
			foreach ( $nodes as $node ) {
				$type    = implode( '/', (array) ( $node['@type'] ?? '?' ) );
				$types[] = $type;
				if ( in_array( $type, array( 'Product', 'ProductGroup' ), true ) ) {
					array_walk_recursive(
						$node,
						static function ( $value, $key ) use ( &$price ) {
							if ( in_array( $key, array( 'price', 'lowPrice' ), true ) ) {
								$price[] = (float) $value;
							}
						}
					);
				}
			}
		}
		$repeat = array_keys( array_filter( array_count_values( $types ), static fn( $n ) => $n > 1 ) );
		$repeat = array_intersect( $repeat, array( 'Product', 'ProductGroup', 'Organization', 'OnlineStore', 'WebSite', 'BreadcrumbList', 'FAQPage' ) );
		if ( $bad ) {
			$out[] = self::check( 'error', __( 'Structured data', 'espx-seo' ), self::problem( 'markup_broken', array( $bad ) ), '', 'V1 p.72', 'markup_broken', array( $bad ) );
		}
		$out[] = self::check( $repeat ? 'error' : ( $types ? 'ok' : 'warn' ), __( 'Markup types', 'espx-seo' ), $repeat ? self::problem( 'markup_repeat', array( implode( ', ', $repeat ) ) ) : ( $types ? implode( ', ', array_unique( $types ) ) . '.' : __( 'There is no structured data.', 'espx-seo' ) ), '', 'V2 p.94', 'markup_repeat', array( implode( ', ', $repeat ) ) );
		if ( $price && Plugin::woo() ) {
			$shown = array();
			foreach ( $xp->query( '//*[contains(concat(" ",normalize-space(@class)," ")," price ")]//*[contains(@class,"woocommerce-Price-amount")]' ) as $node ) {
				$shown[] = (float) str_replace( wc_get_price_decimal_separator(), '.', preg_replace( '/[^\d' . preg_quote( wc_get_price_decimal_separator(), '/' ) . ']/', '', $node->nodeValue ) );
			}
			$match = ! $shown || array_filter( $shown, static fn( $p ) => abs( $p - min( $price ) ) < 0.011 );
			$out[] = self::check( $match ? 'ok' : 'error', __( 'Consistent price', 'espx-seo' ), $match ? __( 'The markup and the page show the same price.', 'espx-seo' ) : self::problem( 'price', array( min( $price ) ) ), '', 'V2 p.95', 'price', array( min( $price ) ) );
		}

		$third = array();
		foreach ( $xp->query( '//script[@src]/@src | //link[@rel="stylesheet"]/@href | //iframe/@src' ) as $node ) {
			$host = (string) wp_parse_url( $node->nodeValue, PHP_URL_HOST );
			if ( $host && wp_parse_url( home_url(), PHP_URL_HOST ) !== $host ) {
				$third[ $host ] = true;
			}
		}
		$out[] = self::check( count( $third ) > 5 ? 'warn' : 'ok', __( 'Third-party resources', 'espx-seo' ), $third ? implode( ', ', array_keys( $third ) ) . '.' : __( 'None.', 'espx-seo' ), '', 'V1 p.52' );
		$size  = strlen( $html ) / 1024;
		$out[] = self::check( $size > 500 ? 'warn' : 'ok', __( 'HTML size', 'espx-seo' ), sprintf( /* translators: %s: size in kilobytes */ __( '%s KB.', 'espx-seo' ), number_format_i18n( $size ) ), '', 'V2 p.100' );
		$words = str_word_count( remove_accents( implode( ' ', $text( '//main//p | //main//li | //main//td' ) ) ) );
		$out[] = self::check( $words < 50 ? 'warn' : 'ok', __( 'Content without JavaScript', 'espx-seo' ), sprintf( /* translators: %d: number of words */ __( '%d readable words in the initial HTML.', 'espx-seo' ), $words ), '', 'V1 p.65' );
		return $out;
	}

	/* ---------- Pantalla ---------- */

	/**
	 * Pinta la pantalla de auditoría.
	 */
	public static function page(): void {
		global $wpdb;
		$table  = Support::table( 'audit' );
		$issues = self::issues();
		Menu::open( 'espx-seo-audit', __( 'Audit', 'espx-seo' ) );

		echo '<section class="espx-card"><h2>' . esc_html__( 'Inspect a URL', 'espx-seo' ) . '</h2><p class="espx-lead">' . esc_html__( 'Downloads the page as a search engine would and checks the final HTML, not the settings.', 'espx-seo' ) . '</p><form class="espx-inline" id="espx-inspect"><label class="screen-reader-text" for="espx-url">URL</label><input type="text" id="espx-url" class="regular-text" placeholder="' . esc_attr( home_url( '/' ) ) . '"><button class="button">' . esc_html__( 'Inspect', 'espx-seo' ) . '</button></form><div id="espx-inspect-out" aria-live="polite"></div>';
		Reader::button();
		echo '</section>';
		Access::card();
		Assistant::card();

		$state = (array) get_option( 'espx_seo_audit', array() );
		echo '<section class="espx-card"><h2>' . esc_html__( 'Content', 'espx-seo' ) . '</h2><p class="espx-lead">' . ( empty( $state['finished'] ) ? esc_html__( 'It has not been analyzed yet.', 'espx-seo' ) : esc_html( sprintf( /* translators: 1: date, 2: number of items */ __( 'Last analysis: %1$s, %2$s items.', 'espx-seo' ), date_i18n( 'j M Y, H:i', $state['finished'] + (int) ( (float) get_option( 'gmt_offset' ) * HOUR_IN_SECONDS ) ), number_format_i18n( $state['items'] ) ) ) ) . '</p><p><button type="button" class="button button-primary" id="espx-scan">' . esc_html__( 'Analyze all content', 'espx-seo' ) . '</button> <span id="espx-scan-out" aria-live="polite"></span></p>';

		$counts  = self::counts();
		$current = sanitize_key( $_GET['issue'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification -- Solo lectura o comprobado en guard().
		if ( isset( $issues[ $current ] ) ) {
			$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT otype, oid, label, kw FROM %i WHERE FIND_IN_SET(%s, issues) ORDER BY kw, label LIMIT 300', $table, $current ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
			echo '<h3>' . esc_html( $issues[ $current ][1] ) . ' (' . (int) ( $counts[ $current ] ?? 0 ) . ') <a class="espx-back" href="' . esc_url( admin_url( 'admin.php?page=espx-seo-audit' ) ) . '">' . esc_html__( 'Back to the list', 'espx-seo' ) . '</a></h3><table class="widefat striped"><thead><tr><th>' . esc_html__( 'Content', 'espx-seo' ) . '</th><th>' . esc_html__( 'Type', 'espx-seo' ) . '</th><th>' . esc_html__( 'Keyword', 'espx-seo' ) . '</th><th></th></tr></thead><tbody>';
			foreach ( $rows as $row ) {
				$term = taxonomy_exists( $row->otype );
				$edit = $term ? get_edit_term_link( (int) $row->oid, $row->otype ) : get_edit_post_link( (int) $row->oid );
				$view = $term ? get_term_link( (int) $row->oid, $row->otype ) : get_permalink( (int) $row->oid );
				printf( '<tr><td><a href="%s"><strong>%s</strong></a></td><td>%s</td><td>%s</td><td><a href="%s" target="_blank">' . esc_html__( 'View', 'espx-seo' ) . '</a></td></tr>', esc_url( (string) $edit ), esc_html( $row->label ? $row->label : __( '(no title)', 'espx-seo' ) ), esc_html( $row->otype ), esc_html( $row->kw ), esc_url( is_wp_error( $view ) ? '' : (string) $view ) );
			}
			echo '</tbody></table>';
		} elseif ( $counts ) {
			$order = array(
				'error' => 0,
				'warn'  => 1,
				'info'  => 2,
			);
			$codes = array_keys( array_intersect_key( $issues, $counts ) );
			usort( $codes, static fn( $a, $b ) => array( $order[ $issues[ $a ][0] ], -$counts[ $a ] ) <=> array( $order[ $issues[ $b ][0] ], -$counts[ $b ] ) );
			echo '<ul class="espx-todo">';
			$labels = array(
				'error' => __( 'Urgent', 'espx-seo' ),
				'warn'  => __( 'Could be better', 'espx-seo' ),
				'info'  => __( 'Review', 'espx-seo' ),
			);
			foreach ( $codes as $code ) {
				printf( '<li class="espx-check-%s"><span class="espx-pill">%s</span><div><a href="%s"><strong>%s</strong></a> %s <span class="espx-ref">%s</span></div></li>', esc_attr( $issues[ $code ][0] ), esc_html( $labels[ $issues[ $code ][0] ] ), esc_url( admin_url( 'admin.php?page=espx-seo-audit&issue=' . $code ) ), esc_html( $issues[ $code ][1] ), esc_html( number_format_i18n( $counts[ $code ] ) ), esc_html( $issues[ $code ][2] ) );
			}
			echo '</ul>';
		} elseif ( ! empty( $state['finished'] ) ) {
			echo '<p>' . esc_html__( 'No problems were found.', 'espx-seo' ) . '</p>';
		}
		echo '</section><section class="espx-card"><h2>' . esc_html__( 'Site', 'espx-seo' ) . '</h2><ul class="espx-todo">';
		$checks = self::site_checks();
		$order  = array(
			'error' => 0,
			'warn'  => 1,
			'info'  => 2,
			'ok'    => 3,
		);
		usort( $checks, static fn( $a, $b ) => $order[ $a['status'] ] <=> $order[ $b['status'] ] );
		array_map( array( self::class, 'check_item' ), $checks );
		echo '</ul></section>';
		Menu::close();
	}
}
