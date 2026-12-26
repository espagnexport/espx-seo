<?php
/**
 * Contrasta cada acción con lo que hay en la web.
 *
 * @package EspxSeo
 */

namespace Espx\SEO\Admin;

use Espx\SEO\Modules\Bots;
use Espx\SEO\Modules\Facets;
use Espx\SEO\Modules\Hreflang;
use Espx\SEO\Modules\Robots;
use Espx\SEO\Modules\Schema;
use Espx\SEO\Key_Pages;
use Espx\SEO\Options;
use Espx\SEO\Plugin;
use Espx\SEO\Support;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Propiedades nativas de DOMDocument.

/**
 * Contrasta cada acción con lo que hay en la web.
 *
 * Tres respuestas: ok («Cumple»), review («Revisar») y fail («No cumple»). fail se reserva para hechos comprobables;
 * si solo hay indicios, o falta el dato, la respuesta es review. Los datos salen de los ajustes, del último análisis
 * de contenido y de las páginas descargadas con «Comprobar la web».
 */
final class Checklist_Checks {

	public const FACTS = 'espx_seo_facts';

	/**
	 * Totales del último análisis.
	 *
	 * @var array|null
	 */
	private static ?array $counts = null;

	/**
	 * Ejecuta una comprobación por su nombre.
	 *
	 * @param string $check Resultado o nombre de la comprobación.
	 * @return array|null
	 */
	public static function run( string $check ): ?array {
		if ( '' === $check || ! method_exists( self::class, 'c_' . $check ) ) {
			return null;
		}
		return self::{'c_' . $check}();
	}

	/**
	 * Resultado «Cumple».
	 *
	 * @param string $text Texto.
	 * @return array
	 */
	private static function ok( string $text ): array {
		return array(
			'status' => 'ok',
			'text'   => $text,
		);
	}

	/**
	 * Resultado «Revisar».
	 *
	 * @param string $text Texto.
	 * @return array
	 */
	private static function review( string $text ): array {
		return array(
			'status' => 'review',
			'text'   => $text,
		);
	}

	/**
	 * Resultado «No cumple».
	 *
	 * @param string $text Texto.
	 * @return array
	 */
	private static function fail( string $text ): array {
		return array(
			'status' => 'fail',
			'text'   => $text,
		);
	}

	/**
	 * Aún no hay datos con los que comprobar: no es un aviso sobre la web.
	 *
	 * @param string $text Texto.
	 * @return array
	 */
	private static function wait( string $text ): array {
		return array(
			'status' => 'pending',
			'text'   => $text,
		);
	}

	/**
	 * Cantidad con su nombre en singular o plural.
	 *
	 * @param int    $n    Cantidad.
	 * @param string $one  Nombre en singular.
	 * @param string $many Nombre en plural.
	 * @return string
	 */
	private static function n( int $n, string $one, string $many ): string {
		return number_format_i18n( $n ) . ' ' . ( 1 === $n ? $one : $many );
	}

	/* ---------- Datos del análisis de contenido ---------- */

	/**
	 * Indica si ya se ha analizado el contenido.
	 *
	 * @return bool
	 */
	private static function scanned(): bool {
		return ! empty( ( (array) get_option( 'espx_seo_audit', array() ) )['finished'] );
	}

	/**
	 * Respuesta cuando falta el análisis de contenido.
	 *
	 * @return array
	 */
	private static function no_scan(): array {
		return self::wait( 'Falta el dato: analiza antes el contenido en Auditoría.' );
	}

	/**
	 * Totales por tipo y por incidencia del último análisis.
	 *
	 * @return array
	 */
	private static function counts(): array {
		if ( null === self::$counts ) {
			global $wpdb;
			$table        = Support::table( 'audit' );
			self::$counts = array(
				'type'  => array(),
				'issue' => array(),
				'kw'    => 0,
				'all'   => 0,
			);
			foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT otype, issues, COUNT(*) n, SUM(kw <> '') kw FROM %i GROUP BY otype, issues", $table ) ) as $row ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
				self::$counts['type'][ $row->otype ] = ( self::$counts['type'][ $row->otype ] ?? 0 ) + (int) $row->n;
				self::$counts['kw']                 += (int) $row->kw;
				self::$counts['all']                += (int) $row->n;
				foreach ( array_filter( explode( ',', $row->issues ) ) as $code ) {
					self::$counts['issue'][ $code ]             = ( self::$counts['issue'][ $code ] ?? 0 ) + (int) $row->n;
					self::$counts['by'][ $row->otype ][ $code ] = ( self::$counts['by'][ $row->otype ][ $code ] ?? 0 ) + (int) $row->n;
				}
			}
		}
		return self::$counts;
	}

	/**
	 * Número de contenidos con una incidencia.
	 *
	 * @param string $code Código.
	 * @param string $type Tipo de contenido, taxonomía u objeto.
	 * @return int
	 */
	private static function issue( string $code, string $type = '' ): int {
		return (int) ( '' === $type ? ( self::counts()['issue'][ $code ] ?? 0 ) : ( self::counts()['by'][ $type ][ $code ] ?? 0 ) );
	}

	/**
	 * Regla habitual: 0 casos cumple, pocos se revisan y a partir de una proporción no cumple.
	 *
	 * @param int    $bad   Casos con problemas.
	 * @param int    $total Total de casos.
	 * @param string $good  Texto cuando todo está bien.
	 * @param string $text  Texto.
	 * @param float  $limit Límite.
	 * @return array
	 */
	private static function ratio( int $bad, int $total, string $good, string $text, float $limit = 0.5 ): array {
		if ( ! self::scanned() ) {
			return self::no_scan();
		}
		if ( 0 === $total ) {
			return self::review( 'Todavía no hay contenidos de este tipo.' );
		}
		if ( 0 === $bad ) {
			return self::ok( $good );
		}
		$text = number_format_i18n( $bad ) . ' de ' . number_format_i18n( $total ) . ' ' . $text;
		return $bad / $total >= $limit ? self::fail( $text ) : self::review( $text );
	}

	/* ---------- Datos de las páginas descargadas ---------- */

	/**
	 * Páginas que se descargan, una por petición.
	 *
	 * @return array
	 */
	public static function targets(): array {
		$out = array(
			'domain' => '',
			'pages'  => '',
			'home'   => home_url( '/' ),
		);
		if ( Plugin::woo() ) {
			$term = get_terms(
				array(
					'taxonomy'   => 'product_cat',
					'orderby'    => 'count',
					'order'      => 'DESC',
					'number'     => 1,
					'hide_empty' => true,
					'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
				)
			);
			if ( is_array( $term ) && $term ) {
				$out['category'] = (string) get_term_link( $term[0] );
			}
			$product = wc_get_products(
				array(
					'limit'        => 1,
					'status'       => 'publish',
					'stock_status' => 'instock',
					'visibility'   => 'catalog',
					'orderby'      => 'meta_value_num',
					'meta_key'     => 'total_sales', // phpcs:ignore WordPress.DB.SlowDBQuery -- Consulta acotada y poco frecuente.
					'order'        => 'DESC',
				)
			); // phpcs:ignore WordPress.DB.SlowDBQuery -- Consulta acotada y poco frecuente.
			if ( $product ) {
				$out['product'] = $product[0]->get_permalink();
			}
		}
		$post = get_posts( array( 'numberposts' => 1 ) );
		if ( $post ) {
			$out['post'] = (string) get_permalink( $post[0] );
		}
		return $out;
	}

	/**
	 * Descarga una URL sin seguir redirecciones.
	 *
	 * @param string $url Dirección de la página.
	 * @return array
	 */
	private static function request( string $url ): array {
		$start    = microtime( true );
		$response = wp_remote_get(
			$url,
			array(
				'timeout'     => 15,
				'redirection' => 0,
				'sslverify'   => 'local' !== wp_get_environment_type(),
				'user-agent'  => 'Espx SEO Inspector',
			)
		);
		if ( is_wp_error( $response ) ) {
			return array(
				'code'  => 0,
				'error' => $response->get_error_message(),
			);
		}
		return array(
			'code'     => (int) wp_remote_retrieve_response_code( $response ),
			'location' => (string) wp_remote_retrieve_header( $response, 'location' ),
			'body'     => (string) wp_remote_retrieve_body( $response ),
			'time'     => microtime( true ) - $start,
		);
	}

	/**
	 * Descarga y guarda los datos de un paso.
	 *
	 * @param string $key Clave.
	 */
	public static function collect( string $key ): void {
		$targets = self::targets();
		if ( ! isset( $targets[ $key ] ) ) {
			return;
		}
		$facts         = (array) get_option( self::FACTS, array() );
		$facts[ $key ] = match ( $key ) {
			'domain' => self::collect_domain(),
			'pages'  => self::collect_key_pages(),
			default  => self::collect_page( $key, $targets[ $key ] ),
		};
		$facts['time'] = time();
		update_option( self::FACTS, $facts, false );
	}

	/**
	 * Código de respuesta de cada página clave.
	 *
	 * @return array
	 */
	private static function collect_key_pages(): array {
		$out = array();
		foreach ( array_keys( Key_Pages::all() ) as $key ) {
			$page = Key_Pages::get( $key );
			if ( $page ) {
				$out[ $key ] = array( $page['url'], self::request( $page['url'] )['code'] );
			}
		}
		return $out;
	}

	/**
	 * Aviso si la última comprobación encontró la página clave caída.
	 *
	 * @param string $key Identificador de la página.
	 * @return string
	 */
	private static function page_down( string $key ): string {
		$page = Key_Pages::get( $key );
		$fact = ( (array) get_option( self::FACTS, array() ) )['pages'][ $key ] ?? null;
		if ( ! $page || ! is_array( $fact ) || $fact[0] !== $page['url'] || (int) $fact[1] < 400 ) {
			return '';
		}
		return '«' . $page['title'] . '» responde con un error ' . (int) $fact[1] . '.';
	}

	/**
	 * Prueba las variantes del dominio: http y www.
	 *
	 * @return array
	 */
	private static function collect_domain(): array {
		$home = home_url( '/' );
		$host = (string) wp_parse_url( $home, PHP_URL_HOST );
		if ( 'https' !== wp_parse_url( $home, PHP_URL_SCHEME ) || ! str_contains( $host, '.' ) || wp_parse_url( $home, PHP_URL_PORT ) ) {
			return array( 'skip' => true );
		}
		$other = str_starts_with( $host, 'www.' ) ? substr( $host, 4 ) : ( substr_count( $host, '.' ) > 1 ? '' : 'www.' . $host );
		$path  = substr( $home, strlen( 'https://' . $host ) );
		$tests = array( 'http://' . $host . $path );
		if ( '' !== $other ) {
			$tests[] = 'https://' . $other . $path;
		}
		$out = array();
		foreach ( $tests as $url ) {
			$r           = self::request( $url );
			$out[ $url ] = array( $r['code'], $r['location'] ?? '' );
		}
		return array( 'tests' => $out );
	}

	/**
	 * Descarga una página y extrae los datos que se comprueban.
	 *
	 * @param string $key Clave.
	 * @param string $url Dirección de la página.
	 * @return array
	 */
	private static function collect_page( string $key, string $url ): array {
		$r = self::request( $url );
		if ( 200 !== $r['code'] ) {
			return array(
				'url'   => $url,
				'code'  => $r['code'],
				'error' => $r['error'] ?? '',
			);
		}
		$dom = new \DOMDocument();
		libxml_use_internal_errors( true );
		$dom->loadHTML( '<?xml encoding="UTF-8">' . $r['body'] );
		libxml_clear_errors();
		$xp    = new \DOMXPath( $dom );
		$count = static fn( string $q ): int => $xp->query( $q )->length;
		$links = array();
		foreach ( $xp->query( '//a[@href]' ) as $a ) {
			$path = Support::path( $a->getAttribute( 'href' ) );
			if ( '' !== $path ) {
				$links[ $path ] = true;
			}
		}
		$hosts = array();
		foreach ( $xp->query( '//script[@src]/@src | //link[@rel="stylesheet"]/@href | //iframe/@src' ) as $node ) {
			$host = (string) wp_parse_url( $node->nodeValue, PHP_URL_HOST );
			if ( $host && wp_parse_url( home_url(), PHP_URL_HOST ) !== $host ) {
				$hosts[ $host ] = true;
			}
		}
		$markup = array();
		foreach ( Audit::inspect_html( $r['body'], $url ) as $check ) {
			if ( 'error' === $check['status'] ) {
				$markup[] = $check['title'] . ': ' . $check['detail'];
			}
		}
		$external = array();
		foreach ( $xp->query( '//a[starts-with(@href,"http")]/@href' ) as $node ) {
			$external[] = untrailingslashit( strtolower( $node->nodeValue ) );
		}
		foreach ( $xp->query( '//script | //style | //noscript | //template' ) as $node ) {
			$node->parentNode->removeChild( $node );
		}
		$text          = preg_replace( '/\s+/u', ' ', (string) ( $dom->getElementsByTagName( 'body' )->item( 0 )->textContent ?? '' ) );
		$fact          = array(
			'url'      => $url,
			'code'     => 200,
			'time'     => round( (float) $r['time'], 2 ),
			'h1'       => $count( '//h1' ),
			'words'    => str_word_count( remove_accents( $text ) ),
			'viewport' => $count( '//meta[@name="viewport"]' ),
			'search'   => $count( '//input[@type="search" or @name="s"]' ) + $count( '//*[contains(@class,"search")]//button | //button[contains(@class,"search")]' ),
			'contact'  => $count( '//a[starts-with(@href,"tel:") or starts-with(@href,"mailto:")]' ),
			'links'    => array_slice( array_keys( $links ), 0, 400 ),
			'hosts'    => array_keys( $hosts ),
			'markup'   => $markup,
			'social'   => count( array_intersect( array_map( static fn( $u ) => untrailingslashit( strtolower( $u ) ), Options::lines( 'org_social' ) ), $external ) ),
			'nav'      => array_values( array_filter( array_unique( array_map( static fn( $a ) => trim( $a->textContent ), iterator_to_array( $xp->query( '//nav//a[@href]' ) ) ) ) ) ),
		);
		$digits        = preg_replace( '/\D/', '', (string) Options::get( 'org_phone' ) );
		$flat          = mb_strtolower( $text );
		$fact['phone'] = strlen( $digits ) > 5 && str_contains( preg_replace( '/\D/', '', $text . implode( ' ', array_map( static fn( $n ) => $n->nodeValue, iterator_to_array( $xp->query( '//a[starts-with(@href,"tel:")]/@href' ) ) ) ) ), substr( $digits, -9 ) );
		$fact['city']  = '' !== Options::get( 'org_city' ) && str_contains( $flat, mb_strtolower( (string) Options::get( 'org_city' ) ) );
		if ( 'category' === $key ) {
			$fact['cards']  = $count( '//li[contains(@class,"product")]' );
			$fact['prices'] = $count( '//li[contains(@class,"product")]//*[contains(@class,"woocommerce-Price-amount")]' );
			$fact['images'] = $count( '//li[contains(@class,"product")]//img' );
			$fact['paged']  = $count( '//a[contains(@href,"/page/2") or contains(@href,"paged=2") or contains(@href,"-page=2")]' );
			$term           = get_term_by( 'slug', basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ), 'product_cat' );
			$fact['total']  = $term ? (int) ( Support::either( get_term_meta( $term->term_id, 'product_count_product_cat', true ), $term->count ) ) : 0;
		}
		if ( 'product' === $key ) {
			$id      = url_to_postid( $url );
			$product = $id ? wc_get_product( $id ) : null;
			if ( $product ) {
				$fact['has_name']  = str_contains( $flat, mb_strtolower( html_entity_decode( $product->get_name(), ENT_QUOTES, 'UTF-8' ) ) );
				$fact['has_price'] = '' === $product->get_price() || str_contains( $text, number_format( (float) Support::price( $product ), wc_get_price_decimals(), wc_get_price_decimal_separator(), wc_get_price_thousand_separator() ) );
				$words             = array_slice( preg_split( '/\s+/u', Support::plain( Support::either( $product->get_short_description(), $product->get_description() ) ) ), 0, 5 );
				$fact['has_text']  = ! array_filter( $words ) || str_contains( $flat, mb_strtolower( implode( ' ', $words ) ) );
			}
		}
		return $fact;
	}

	/**
	 * Datos de una página descargada, o la respuesta que explica por qué no los hay.
	 *
	 * @param string     $key    Clave.
	 * @param array|null $answer Respuesta que explica la falta de datos.
	 * @return array
	 */
	private static function page( string $key, ?array &$answer ): array {
		$fact = ( (array) get_option( self::FACTS, array() ) )[ $key ] ?? null;
		if ( ! is_array( $fact ) ) {
			$answer = self::wait( 'Falta el dato: pulsa «Comprobar la web».' );
			return array();
		}
		if ( 200 !== (int) ( $fact['code'] ?? 0 ) ) {
			$answer = self::review( 'No se pudo descargar ' . wp_make_link_relative( (string) $fact['url'] ) . ( $fact['error'] ? ': ' . $fact['error'] : ' (código ' . (int) $fact['code'] . ').' ) );
			return array();
		}
		return $fact;
	}

	/**
	 * Número de contenidos o categorías que usan un campo del plugin.
	 *
	 * @param string $key   Clave.
	 * @param string $table Tabla: post o term.
	 * @return int
	 */
	private static function meta_count( string $key, string $table = 'post' ): int {
		global $wpdb;
		if ( 'term' === $table ) {
			return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(DISTINCT term_id) FROM %i WHERE meta_key = %s', $wpdb->termmeta, '_espx_' . $key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
		}
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT m.post_id) FROM %i m JOIN %i p ON p.ID = m.post_id WHERE m.meta_key = %s AND p.post_status = 'publish'", $wpdb->postmeta, $wpdb->posts, '_espx_' . $key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
	}

	/* ---------- Comprobaciones ---------- */

	/**
	 * Palabras clave asignadas y repetidas.
	 *
	 * @return array
	 */
	private static function c_keywords(): array {
		if ( ! self::scanned() ) {
			return self::no_scan();
		}
		$c   = self::counts();
		$dup = self::issue( 'kw_dup' );
		if ( $dup ) {
			return self::fail( self::n( $dup, 'URL comparte', 'URL comparten' ) . ' palabra clave con otra: compiten entre sí.' );
		}
		$text = number_format_i18n( $c['kw'] ) . ' de ' . number_format_i18n( $c['all'] ) . ' URL tienen palabra clave.';
		return 0 === $c['kw'] ? self::fail( 'Ninguna URL tiene palabra clave asignada.' ) : ( $c['kw'] < $c['all'] / 2 ? self::review( $text ) : self::ok( $text ) );
	}

	/**
	 * Nombres del menú de la portada.
	 *
	 * @return array
	 */
	private static function c_menu(): array {
		$fact = self::page( 'home', $no );
		if ( $no ) {
			return $no;
		}
		if ( ! $fact['nav'] ) {
			return self::review( 'No se reconoce ningún menú de navegación en la portada.' );
		}
		$vague = array_intersect( array_map( static fn( $t ) => remove_accents( mb_strtolower( $t ) ), $fact['nav'] ), array( 'productos', 'catalogo', 'products', 'produits', 'catalogue', 'uncategorized', 'sin categorizar', 'sin categoria', 'sample page', 'pagina de ejemplo' ) );
		return $vague ? self::review( 'Hay nombres poco descriptivos en el menú: ' . implode( ', ', $vague ) . '.' ) : self::review( 'El menú tiene ' . self::n( count( $fact['nav'] ), 'enlace', 'enlaces' ) . ': ' . Support::cut( implode( ', ', $fact['nav'] ), 140 ) . ' ¿Los llamaría así tu cliente?' );
	}

	/**
	 * Páginas y entradas sin enlaces internos.
	 *
	 * @return array
	 */
	private static function c_orphans(): array {
		$total = ( self::counts()['type']['page'] ?? 0 ) + ( self::counts()['type']['post'] ?? 0 );
		return self::ratio( self::issue( 'orphan' ), $total, 'Todas las páginas y entradas reciben enlaces internos.', 'páginas y entradas no reciben enlaces desde contenidos ni menús.' );
	}

	/**
	 * Enlaces con texto genérico.
	 *
	 * @return array
	 */
	private static function c_anchors(): array {
		return self::ratio( self::issue( 'anchor' ), self::counts()['all'], 'No hay enlaces con texto genérico.', 'contenidos tienen enlaces como «haz clic aquí» o «ver más».', 0.2 );
	}

	/**
	 * Facetas estratégicas completas y con productos.
	 *
	 * @return array
	 */
	private static function c_facets(): array {
		$rules = Facets::rules();
		if ( ! $rules ) {
			return self::review( 'No has declarado ninguna. Ahora mismo ningún filtro se indexa: correcto si ya lo has valorado.' );
		}
		$poor = array_filter( $rules, static fn( $r ) => ! $r['title'] || ! $r['desc'] || ! $r['intro'] );
		if ( $poor ) {
			return self::fail( self::n( count( $poor ), 'faceta no tiene', 'facetas no tienen' ) . ' título, descripción o texto propio.' );
		}
		$low = count( $rules ) - count( Facets::live() );
		return $low ? self::review( self::n( $low, 'faceta tiene', 'facetas tienen' ) . ' menos productos que el mínimo.' ) : self::ok( self::n( count( $rules ), 'faceta completa', 'facetas completas' ) . ' y con productos.' );
	}

	/**
	 * Etiquetas con pocos contenidos.
	 *
	 * @return array
	 */
	private static function c_tags(): array {
		$thin = 0;
		$all  = 0;
		foreach ( array( 'post_tag', 'product_tag' ) as $taxonomy ) {
			$tags = taxonomy_exists( $taxonomy ) ? get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'hide_empty' => false,
					'fields'     => 'id=>parent',
				)
			) : array();
			$all += is_array( $tags ) ? count( $tags ) : 0;
			foreach ( is_array( $tags ) ? array_keys( $tags ) : array() as $id ) {
				$thin += (int) ( get_term( $id )->count ?? 0 ) < 2 ? 1 : 0;
			}
		}
		if ( ! $all ) {
			return self::ok( 'No hay etiquetas.' );
		}
		return $thin ? self::review( number_format_i18n( $thin ) . ' de ' . number_format_i18n( $all ) . ' etiquetas tienen un contenido o ninguno.' ) : self::ok( 'Todas las etiquetas agrupan varios contenidos.' );
	}

	/**
	 * Fecha del último análisis.
	 *
	 * @return array
	 */
	private static function c_audit(): array {
		$time = (int) ( ( (array) get_option( 'espx_seo_audit', array() ) )['finished'] ?? 0 );
		if ( ! $time ) {
			return self::fail( 'Todavía no se ha analizado el contenido.' );
		}
		$text = 'Último análisis: ' . wp_date( get_option( 'date_format' ), $time ) . '.';
		return $time < time() - 45 * DAY_IN_SECONDS ? self::review( $text . ' Repítelo.' ) : self::ok( $text );
	}

	/**
	 * Códigos de verificación de los buscadores.
	 *
	 * @return array
	 */
	private static function c_console(): array {
		$have = array_keys(
			array_filter(
				array(
					'Google' => Options::get( 'verify_google' ),
					'Bing'   => Options::get( 'verify_bing' ),
				)
			)
		);
		return 2 === count( $have ) ? self::ok( 'La web lleva los códigos de Google y Bing.' ) : self::review( ( $have ? 'Solo está el código de ' . $have[0] . '.' : 'No hay códigos de verificación en la web.' ) . ' Si verificaste por DNS o por archivo, márcala como hecha.' );
	}

	/**
	 * Bloqueos y contradicciones de rastreo.
	 *
	 * @return array
	 */
	private static function c_robots(): array {
		if ( ! get_option( 'blog_public' ) ) {
			return self::fail( 'WordPress pide a los buscadores que no indexen el sitio (Ajustes → Lectura).' );
		}
		foreach ( Audit::site_checks() as $check ) {
			if ( 'Señales de rastreo e indexación' === $check['title'] && 'ok' !== $check['status'] ) {
				return self::fail( $check['detail'] );
			}
		}
		if ( Robots::physical() ) {
			return self::review( 'Hay un robots.txt físico que anula los ajustes del plugin: revísalo a mano.' );
		}
		return Options::on( 'bots_search' ) ? self::ok( 'Sin bloqueos contradictorios y con acceso para los bots de búsqueda con IA.' ) : self::review( 'Los bots de búsqueda con IA están bloqueados: no podrán citarte.' );
	}

	/**
	 * Páginas legales fuera del índice.
	 *
	 * @return array
	 */
	private static function c_legal(): array {
		return array_filter( (array) Options::get( 'noindex_pages' ) ) ? self::ok( 'Hay páginas legales fuera del índice.' ) : self::fail( 'Ninguna página lleva noindex.' );
	}

	/**
	 * Redirecciones entre variantes del dominio.
	 *
	 * @return array
	 */
	private static function c_domain(): array {
		$fact = ( (array) get_option( self::FACTS, array() ) )['domain'] ?? null;
		if ( 'https' !== wp_parse_url( home_url(), PHP_URL_SCHEME ) && 'local' !== wp_get_environment_type() ) {
			return self::fail( 'La dirección del sitio usa http://.' );
		}
		if ( ! is_array( $fact ) ) {
			return self::wait( 'Falta el dato: pulsa «Comprobar la web».' );
		}
		if ( ! empty( $fact['skip'] ) ) {
			return self::review( 'No se puede comprobar en un entorno local.' );
		}
		$bad   = array();
		$maybe = array();
		$path  = home_url( '/' );
		foreach ( $fact['tests'] as $url => $r ) {
			if ( 0 === $r[0] || $r[0] >= 400 ) {
				$maybe[] = $url . ' no responde bien';
			} elseif ( $r[0] < 300 ) {
				$bad[] = $url . ' muestra la web sin redirigir';
			} elseif ( in_array( $r[0], array( 302, 303, 307 ), true ) ) {
				$bad[] = $url . ' redirige con un código temporal (' . $r[0] . ')';
			} elseif ( untrailingslashit( $r[1] ) !== untrailingslashit( $path ) ) {
				$maybe[] = $url . ' llega en más de un salto';
			}
		}
		return $bad ? self::fail( implode( '; ', $bad ) . '.' ) : ( $maybe ? self::review( implode( '; ', $maybe ) . '.' ) : self::ok( 'Todas las variantes llevan a ' . $path . ' en un salto permanente.' ) );
	}

	/**
	 * URL largas o con caracteres raros.
	 *
	 * @return array
	 */
	private static function c_slugs(): array {
		if ( '' === get_option( 'permalink_structure' ) ) {
			return self::fail( 'Las URL usan ?p=123.' );
		}
		if ( ! self::scanned() ) {
			return self::no_scan();
		}
		$n = self::issue( 'slug_chars' );
		$l = self::issue( 'slug_long' );
		return $n || $l ? self::review( self::n( $n, 'URL con guiones bajos o caracteres raros', 'URL con guiones bajos o caracteres raros' ) . ' y ' . self::n( $l, 'demasiado larga', 'demasiado largas' ) . '.' ) : self::ok( 'Las URL son cortas y legibles.' );
	}

	/**
	 * Errores 404 repetidos y redirecciones a la portada.
	 *
	 * @return array
	 */
	private static function c_notfound(): array {
		global $wpdb;
		if ( ! Options::on( 'log_404' ) ) {
			return self::review( 'El registro de errores 404 está desactivado.' );
		}
		$table = Support::table( 'notfound' );
		$n     = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE hits > 1', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
		$home  = 0;
		foreach ( $wpdb->get_col( $wpdb->prepare( 'SELECT target FROM %i WHERE code <> 410', Support::table( 'redirects' ) ) ) as $target ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
			$home += '/' === Support::path( $target ) ? 1 : 0;
		}
		if ( $home ) {
			return self::fail( self::n( $home, 'redirección lleva', 'redirecciones llevan' ) . ' a la portada.' );
		}
		return $n ? self::review( self::n( $n, 'URL rota ha recibido', 'URL rotas han recibido' ) . ' más de una visita.' ) : self::ok( 'No hay errores 404 repetidos.' );
	}

	/**
	 * Contenido presente sin ejecutar JavaScript.
	 *
	 * @return array
	 */
	private static function c_render(): array {
		if ( ! Plugin::woo() ) {
			$fact = self::page( 'home', $no );
			if ( $no ) {
				return $no;
			}
			return $fact['words'] < 80 ? self::fail( 'La portada solo tiene ' . $fact['words'] . ' palabras sin ejecutar scripts.' ) : self::ok( 'El texto de la portada está en el HTML inicial.' );
		}
		$fact = self::page( 'product', $no );
		if ( $no ) {
			return $no;
		}
		if ( ! isset( $fact['has_name'] ) ) {
			return self::review( 'No se ha podido leer el producto de muestra.' );
		}
		$lost = array_keys(
			array_filter(
				array(
					'el nombre'      => ! $fact['has_name'],
					'el precio'      => ! $fact['has_price'],
					'la descripción' => ! $fact['has_text'],
				)
			)
		);
		return $lost ? self::fail( 'En la ficha de muestra no aparece ' . implode( ' ni ', $lost ) . ' en el HTML inicial.' ) : self::ok( 'Nombre, precio y descripción están en el HTML inicial de la ficha de muestra.' );
	}

	/**
	 * Errores de marcado en las páginas de muestra.
	 *
	 * @return array
	 */
	private static function c_markup(): array {
		$bad  = array();
		$seen = 0;
		foreach ( array( 'home', 'category', 'product', 'post' ) as $key ) {
			$no   = null;
			$fact = self::page( $key, $no );
			if ( ! $no ) {
				++$seen;
				foreach ( $fact['markup'] as $text ) {
					if ( preg_match( '/^(Datos estructurados|Tipos de marcado|Precio coherente|Canonical)/', $text ) ) {
						$bad[] = wp_make_link_relative( $fact['url'] ) . ' → ' . $text;
					}
				}
			}
		}
		if ( ! $seen ) {
			return self::wait( 'Falta el dato: pulsa «Comprobar la web».' );
		}
		return $bad ? self::fail( implode( ' ', array_slice( $bad, 0, 3 ) ) ) : self::ok( 'Sin errores en ' . self::n( $seen, 'página de muestra', 'páginas de muestra' ) . '. Falta la validación en Google.' );
	}

	/**
	 * Gestión de las versiones por idioma.
	 *
	 * @return array
	 */
	private static function c_languages(): array {
		$by = Hreflang::handled();
		if ( $by ) {
			return self::review( $by . ' gestiona las etiquetas. Falta comprobar que las equivalencias son correctas.' );
		}
		$n = self::meta_count( 'hreflang' ) + self::meta_count( 'hreflang', 'term' );
		return $n ? self::review( self::n( $n, 'contenido indica', 'contenidos indican' ) . ' versiones en otros idiomas. Comprueba que enlazan de vuelta.' ) : self::review( 'No se detectan versiones en otros idiomas.' );
	}

	/**
	 * Versión de PHP y tiempo de respuesta.
	 *
	 * @return array
	 */
	private static function c_hosting(): array {
		if ( version_compare( PHP_VERSION, '8.2', '<' ) ) {
			return self::fail( 'PHP ' . PHP_VERSION . ' es antiguo.' );
		}
		$fact = self::page( 'home', $no );
		if ( $no ) {
			return $no;
		}
		$text = 'PHP ' . PHP_VERSION . '; la portada se generó en ' . number_format_i18n( $fact['time'], 2 ) . ' s, medida desde el propio servidor.';
		return $fact['time'] > 1 ? self::review( $text . ' Es lento.' ) : self::ok( $text );
	}

	/**
	 * Últimas mediciones de velocidad.
	 *
	 * @return array
	 */
	private static function c_vitals(): array {
		$rows = (array) get_option( 'espx_seo_vitals', array() );
		if ( ! $rows ) {
			return self::fail( 'Todavía no hay ninguna medición.' );
		}
		$last = array();
		foreach ( $rows as $row ) {
			$last[ $row['url'] . $row['strategy'] ] = $row;
		}
		$bad = array();
		foreach ( $last as $row ) {
			$over = array_keys(
				array_filter(
					array(
						'LCP' => null !== $row['lcp'] && $row['lcp'] > 2.5,
						'INP' => null !== $row['inp'] && $row['inp'] > 200,
						'CLS' => null !== $row['cls'] && $row['cls'] > 0.1,
					)
				)
			);
			if ( $over ) {
				$bad[] = wp_make_link_relative( $row['url'] ) . ' (' . implode( ', ', $over ) . ')';
			}
		}
		if ( $bad ) {
			return self::fail( 'Fuera de objetivo: ' . implode( '; ', array_slice( $bad, 0, 4 ) ) . '.' );
		}
		return max( array_column( $rows, 'time' ) ) < time() - 60 * DAY_IN_SECONDS ? self::review( 'La última medición tiene más de dos meses.' ) : self::ok( 'Las últimas mediciones están dentro de los objetivos.' );
	}

	/**
	 * Peso de las imágenes recientes.
	 *
	 * @return array
	 */
	private static function c_images(): array {
		$heavy = 0;
		$seen  = 0;
		foreach ( get_posts(
			array(
				'post_type'      => 'attachment',
				'post_mime_type' => 'image',
				'numberposts'    => 300, // phpcs:ignore WordPress.WP.PostsPerPage -- Límite intencionado.
				'fields'         => 'ids',
			)
		) as $id ) {
			$meta = wp_get_attachment_metadata( $id );
			if ( ! empty( $meta['filesize'] ) ) {
				++$seen;
				$heavy += $meta['filesize'] > 400 * KB_IN_BYTES ? 1 : 0;
			}
		}
		if ( ! $seen ) {
			return self::review( 'No hay imágenes que medir.' );
		}
		$text = number_format_i18n( $heavy ) . ' de las últimas ' . number_format_i18n( $seen ) . ' imágenes pesan más de 400 KB.';
		return ! $heavy ? self::ok( 'Ninguna de las últimas ' . number_format_i18n( $seen ) . ' imágenes pasa de 400 KB.' ) : ( $heavy > $seen / 4 ? self::fail( $text ) : self::review( $text ) );
	}

	/**
	 * Recursos de terceros en la portada.
	 *
	 * @return array
	 */
	private static function c_scripts(): array {
		$fact = self::page( 'home', $no );
		if ( $no ) {
			return $no;
		}
		$fonts = array_filter( $fact['hosts'], static fn( $h ) => str_contains( $h, 'fonts.g' ) );
		if ( $fonts ) {
			return self::fail( 'La portada carga Google Fonts desde los servidores de Google.' );
		}
		$n = count( $fact['hosts'] );
		return $n ? ( $n > 5 ? self::fail( 'La portada carga recursos de ' . $n . ' servidores ajenos: ' . implode( ', ', array_slice( $fact['hosts'], 0, 6 ) ) . '.' ) : self::review( 'La portada carga recursos de ' . implode( ', ', $fact['hosts'] ) . '. Confirma que hacen falta.' ) ) : self::ok( 'La portada no carga recursos de terceros en el HTML inicial.' );
	}

	/**
	 * Plugins inactivos.
	 *
	 * @return array
	 */
	private static function c_plugins(): array {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		$active = count( (array) get_option( 'active_plugins', array() ) );
		$idle   = count( get_plugins() ) - $active - count( (array) get_site_option( 'active_sitewide_plugins', array() ) );
		return $idle > 0 ? self::fail( self::n( $idle, 'plugin inactivo', 'plugins inactivos' ) . ' por borrar.' ) : ( $active > 30 ? self::review( 'Hay ' . $active . ' plugins activos.' ) : self::ok( self::n( $active, 'plugin activo', 'plugins activos' ) . ' y ninguno inactivo.' ) );
	}

	/**
	 * Declaración de adaptación al móvil.
	 *
	 * @return array
	 */
	private static function c_mobile(): array {
		$fact = self::page( 'home', $no );
		if ( $no ) {
			return $no;
		}
		return $fact['viewport'] ? self::review( 'La web se declara adaptada al móvil. La experiencia hay que probarla a mano.' ) : self::fail( 'La web no declara la adaptación al móvil (viewport).' );
	}

	/**
	 * Descripción de la portada.
	 *
	 * @return array
	 */
	private static function c_home_meta(): array {
		if ( '' === Options::get( 'home_desc' ) ) {
			$id = (int) get_option( 'page_on_front' );
			if ( ! $id || '' === Support::meta( 'post', $id, 'desc' ) ) {
				return self::fail( 'La portada no tiene descripción propia.' );
			}
		}
		return self::ok( 'La portada tiene descripción propia.' );
	}

	/**
	 * H1 y texto de la portada.
	 *
	 * @return array
	 */
	private static function c_home_text(): array {
		$fact = self::page( 'home', $no );
		if ( $no ) {
			return $no;
		}
		if ( 1 !== $fact['h1'] ) {
			return self::fail( $fact['h1'] ? 'La portada tiene ' . $fact['h1'] . ' H1.' : 'La portada no tiene H1.' );
		}
		return $fact['words'] < 150 ? self::review( 'La portada tiene un H1, pero solo ' . $fact['words'] . ' palabras contando menús y pie.' ) : self::ok( 'Hay un único H1 y texto suficiente. Lee si explica lo que vendes.' );
	}

	/**
	 * Categorías principales enlazadas desde la portada.
	 *
	 * @return array
	 */
	private static function c_home_links(): array {
		$fact = self::page( 'home', $no );
		if ( $no ) {
			return $no;
		}
		$taxonomy = Plugin::woo() ? 'product_cat' : 'category';
		$terms    = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'parent'     => 0,
				'hide_empty' => true,
				'exclude'    => array( (int) get_option( 'default_' . $taxonomy ) ),
			)
		);
		if ( ! is_array( $terms ) || ! $terms ) {
			return self::review( 'Todavía no hay categorías con contenido.' );
		}
		$out = array_filter( $terms, static fn( $t ) => ! in_array( Support::path( (string) get_term_link( $t ) ), $fact['links'], true ) );
		if ( ! $out ) {
			return self::ok( 'La portada enlaza todas las categorías principales.' );
		}
		$text = 'La portada no enlaza: ' . implode( ', ', array_slice( wp_list_pluck( $out, 'name' ), 0, 6 ) ) . '.';
		return count( $out ) === count( $terms ) ? self::fail( 'La portada no enlaza ninguna categoría principal.' ) : self::review( $text );
	}

	/**
	 * Buscador visible y búsquedas sin resultados.
	 *
	 * @return array
	 */
	private static function c_search(): array {
		global $wpdb;
		$fact = self::page( 'home', $no );
		if ( ! $no && ! $fact['search'] ) {
			return self::review( 'No se reconoce ningún buscador en la portada.' );
		}
		$table = Support::table( 'searches' );
		$rows  = $wpdb->get_col( $wpdb->prepare( 'SELECT term FROM %i WHERE results = 0 ORDER BY hits DESC LIMIT 5', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
		if ( $rows ) {
			return self::review( 'Se buscan sin encontrar nada: ' . implode( ', ', $rows ) . '.' );
		}
		if ( $no ) {
			return $no;
		}
		return self::ok( 'Hay buscador en la portada y no constan búsquedas sin resultados.' );
	}

	/**
	 * Imagen y precio en las tarjetas de producto.
	 *
	 * @return array
	 */
	private static function c_grid(): array {
		$fact = self::page( 'category', $no );
		if ( $no ) {
			return $no;
		}
		if ( ! $fact['cards'] ) {
			return self::review( 'No se reconocen las tarjetas de producto de tu tema.' );
		}
		return $fact['prices'] < $fact['cards'] || $fact['images'] < $fact['cards'] ? self::review( 'En ' . wp_make_link_relative( $fact['url'] ) . ' hay tarjetas sin precio o sin imagen.' ) : self::review( 'Todas las tarjetas de muestra tienen imagen y precio. Comprueba valoración, stock y botón.' );
	}

	/**
	 * Enlace a la segunda página de la categoría más grande.
	 *
	 * @return array
	 */
	private static function c_pagination(): array {
		$fact = self::page( 'category', $no );
		if ( $no ) {
			return $no;
		}
		if ( ! $fact['cards'] || $fact['total'] <= $fact['cards'] ) {
			return self::ok( 'La categoría más grande cabe en una página.' );
		}
		return $fact['paged'] ? self::ok( 'La categoría más grande enlaza su segunda página en el HTML.' ) : self::fail( 'La categoría más grande muestra ' . $fact['cards'] . ' de ' . $fact['total'] . ' productos y no enlaza la segunda página en el HTML.' );
	}

	/**
	 * Categorías con texto propio.
	 *
	 * @return array
	 */
	private static function c_cats(): array {
		return self::ratio( self::issue( 'term_empty', 'product_cat' ), (int) ( self::counts()['type']['product_cat'] ?? 0 ), 'Todas las categorías tienen texto propio.', 'categorías con productos tienen menos de 30 palabras de texto propio.' );
	}

	/**
	 * Categorías relacionadas elegidas a mano.
	 *
	 * @return array
	 */
	private static function c_relations(): array {
		$n = self::meta_count( 'related', 'term' );
		return $n ? self::review( self::n( $n, 'categoría tiene', 'categorías tienen' ) . ' relaciones elegidas a mano.' ) : self::review( 'Ninguna categoría tiene relaciones propias: solo se enlazan subcategorías y hermanas.' );
	}

	/**
	 * Textos repetidos entre productos.
	 *
	 * @return array
	 */
	private static function c_supplier(): array {
		$n = self::issue( 'body_dup', 'product' );
		if ( ! self::scanned() ) {
			return self::no_scan();
		}
		return $n ? self::fail( self::n( $n, 'producto repite', 'productos repiten' ) . ' el texto de otro.' ) : self::review( 'No hay textos repetidos dentro de la tienda. No se puede saber desde aquí si están copiados de otra web.' );
	}

	/**
	 * Productos con resumen citable.
	 *
	 * @return array
	 */
	private static function c_products(): array {
		return self::ratio( self::issue( 'p_what' ), (int) ( self::counts()['type']['product'] ?? 0 ), 'Todos los productos tienen resumen.', 'productos no tienen «Qué es». Empieza por los que más vendes.', 1 );
	}

	/**
	 * Productos con atributos suficientes.
	 *
	 * @return array
	 */
	private static function c_attributes(): array {
		return self::ratio( self::issue( 'p_attrs' ), (int) ( self::counts()['type']['product'] ?? 0 ), 'Todos los productos tienen dos o más atributos visibles.', 'productos tienen menos de dos atributos visibles.' );
	}

	/**
	 * Productos con GTIN o MPN.
	 *
	 * @return array
	 */
	private static function c_identifiers(): array {
		return self::ratio( self::issue( 'p_ids' ), (int) ( self::counts()['type']['product'] ?? 0 ), 'Todos los productos tienen GTIN o MPN.', 'productos no tienen GTIN ni MPN. Si son artesanales o propios, puede ser correcto.', 2 );
	}

	/**
	 * Productos con varias fotos.
	 *
	 * @return array
	 */
	private static function c_photos(): array {
		$n = self::issue( 'p_image' );
		if ( self::scanned() && $n ) {
			return self::fail( self::n( $n, 'producto no tiene', 'productos no tienen' ) . ' ninguna imagen.' );
		}
		return self::ratio( self::issue( 'p_gallery' ), (int) ( self::counts()['type']['product'] ?? 0 ), 'Todos los productos tienen varias fotos.', 'productos tienen una sola foto.' );
	}

	/**
	 * Comparativas preparadas.
	 *
	 * @return array
	 */
	private static function c_compare(): array {
		$n = self::meta_count( 'compare' ) + self::meta_count( 'compare', 'term' );
		return $n ? self::review( self::n( $n, 'comparativa preparada', 'comparativas preparadas' ) . '. Comprueba que ayudan a decidir.' ) : self::review( 'No hay ninguna comparativa.' );
	}

	/**
	 * Productos con ventas cruzadas o dirigidas.
	 *
	 * @return array
	 */
	private static function c_cross(): array {
		global $wpdb;
		$n = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT post_id) FROM %i WHERE meta_key IN ('_upsell_ids','_crosssell_ids') AND meta_value NOT IN ('','a:0:{}')", $wpdb->postmeta ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
		return $n ? self::review( self::n( $n, 'producto tiene', 'productos tienen' ) . ' artículos vinculados.' ) : self::review( 'Ningún producto tiene ventas cruzadas ni dirigidas.' );
	}

	/**
	 * Productos agotados sin decisión.
	 *
	 * @return array
	 */
	private static function c_stock(): array {
		if ( ! self::scanned() ) {
			return self::no_scan();
		}
		$n = self::issue( 'p_oos' );
		return $n ? self::fail( self::n( $n, 'producto agotado no indica', 'productos agotados no indican' ) . ' si se repone o se retira.' ) : self::ok( 'Todos los productos agotados tienen una decisión tomada.' );
	}

	/**
	 * Precio presente y coherente con el marcado.
	 *
	 * @return array
	 */
	private static function c_sync(): array {
		if ( ! self::scanned() ) {
			return self::no_scan();
		}
		$n = self::issue( 'p_price' );
		if ( $n ) {
			return self::fail( self::n( $n, 'producto no tiene', 'productos no tienen' ) . ' precio.' );
		}
		$fact = self::page( 'product', $no );
		foreach ( $no ? array() : $fact['markup'] as $text ) {
			if ( str_starts_with( $text, 'Precio coherente' ) ) {
				return self::fail( $text );
			}
		}
		return self::review( 'Dentro de la web no se ven contradicciones. Los demás canales hay que mirarlos a mano.' );
	}

	/**
	 * Jerarquía de encabezados.
	 *
	 * @return array
	 */
	private static function c_headings(): array {
		if ( ! self::scanned() ) {
			return self::no_scan();
		}
		$bad = self::issue( 'h1_body' ) + self::issue( 'h_empty' );
		$no  = null;
		foreach ( array( 'category', 'product', 'post' ) as $key ) {
			$fact = self::page( $key, $no );
			if ( $fact && 1 !== $fact['h1'] ) {
				return self::fail( wp_make_link_relative( $fact['url'] ) . ( $fact['h1'] ? ' tiene ' . $fact['h1'] . ' H1.' : ' no tiene H1.' ) );
			}
		}
		if ( $bad ) {
			return self::fail( self::n( $bad, 'contenido añade otro H1 o deja', 'contenidos añaden otro H1 o dejan' ) . ' encabezados vacíos.' );
		}
		$n = self::issue( 'h_jump' );
		return $n ? self::review( self::n( $n, 'contenido se salta', 'contenidos se saltan' ) . ' niveles.' ) : self::ok( 'Sin H1 duplicados, títulos vacíos ni saltos.' );
	}

	/**
	 * Párrafos largos y frases vagas.
	 *
	 * @return array
	 */
	private static function c_extract(): array {
		if ( ! self::scanned() ) {
			return self::no_scan();
		}
		$long  = self::issue( 'para_long' );
		$none  = self::issue( 'h_none' );
		$vague = self::issue( 'vague' );
		return $long + $none + $vague ? self::review( self::n( $long, 'contenido con párrafos muy largos', 'contenidos con párrafos muy largos' ) . ', ' . $none . ' sin encabezados y ' . $vague . ' con frases vagas.' ) : self::review( 'No hay párrafos demasiado largos ni frases vagas. Falta leerlo con ojos de cliente.' );
	}

	/**
	 * Preguntas frecuentes publicadas.
	 *
	 * @return array
	 */
	private static function c_faq(): array {
		$n    = self::meta_count( 'faq' ) + self::meta_count( 'faq', 'term' );
		$page = Key_Pages::get( 'faq' );
		$down = self::page_down( 'faq' );
		if ( '' !== $down ) {
			return self::fail( $down );
		}
		if ( ! $n && $page ) {
			return self::review( 'Hay una página general, «' . $page['title'] . '». Falta añadir preguntas propias en categorías y productos.' );
		}
		return $n ? self::ok( self::n( $n, 'página tiene', 'páginas tienen' ) . ' preguntas frecuentes.' ) : self::review( 'Ninguna página usa el apartado de preguntas frecuentes del plugin. Si las has maquetado de otra forma, márcala como hecha.' );
	}

	/**
	 * Fecha de la última entrada.
	 *
	 * @return array
	 */
	private static function c_blog(): array {
		$last = get_posts( array( 'numberposts' => 1 ) );
		if ( ! $last ) {
			return self::fail( 'No hay ninguna entrada publicada.' );
		}
		$days = (int) floor( ( time() - (int) get_post_time( 'U', true, $last[0] ) ) / DAY_IN_SECONDS );
		return $days > 90 ? self::fail( 'La última entrada tiene ' . $days . ' días.' ) : self::ok( 'La última entrada es de hace ' . self::n( $days, 'día', 'días' ) . '.' );
	}

	/**
	 * Entradas que enlazan con la tienda.
	 *
	 * @return array
	 */
	private static function c_blog_links(): array {
		if ( ! self::scanned() ) {
			return self::no_scan();
		}
		global $wpdb;
		$table = Support::table( 'audit' );
		$shop  = array_flip( $wpdb->get_col( $wpdb->prepare( "SELECT url_key FROM %i WHERE otype IN ('product','product_cat')", $table ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
		$posts = $wpdb->get_results( $wpdb->prepare( "SELECT oid, links FROM %i WHERE otype = 'post' ORDER BY oid DESC LIMIT 1000", $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
		$bad   = 0;
		foreach ( $posts as $row ) {
			$linked = array_filter( explode( ',', $row->links ), static fn( $key ) => isset( $shop[ $key ] ) );
			$bad   += $linked || Support::meta( 'post', (int) $row->oid, 'products' ) ? 0 : 1;
		}
		return self::ratio( $bad, count( $posts ), 'Todas las entradas enlazan con la tienda.', 'entradas no enlazan a ningún producto ni categoría.' );
	}

	/**
	 * Entradas sin actualizar en un año.
	 *
	 * @return array
	 */
	private static function c_legacy(): array {
		return self::ratio( self::issue( 'old' ), (int) ( self::counts()['type']['post'] ?? 0 ), 'Todas las entradas se han actualizado en el último año.', 'entradas llevan más de un año sin tocarse.', 0.75 );
	}

	/**
	 * Páginas de campaña con URL permanente.
	 *
	 * @return array
	 */
	private static function c_campaigns(): array {
		$year = self::issue( 'slug_year' );
		if ( self::scanned() && $year ) {
			return self::fail( self::n( $year, 'URL lleva', 'URL llevan' ) . ' el año: cada edición empezaría de cero.' );
		}
		$n = self::meta_count( 'is_campaign' ) + self::meta_count( 'is_campaign', 'term' );
		return $n ? self::ok( self::n( $n, 'página de campaña', 'páginas de campaña' ) . ' con URL permanente.' ) : self::review( 'No hay ninguna página marcada como campaña recurrente.' );
	}

	/**
	 * Datos básicos que necesita un agente de compra.
	 *
	 * @return array
	 */
	private static function c_agents(): array {
		if ( ! self::scanned() ) {
			return self::no_scan();
		}
		$total = (int) ( self::counts()['type']['product'] ?? 0 );
		$bad   = max( self::issue( 'p_attrs' ), self::issue( 'p_price' ), self::issue( 'p_image' ) );
		$text  = $bad ? 'Hasta ' . number_format_i18n( $bad ) . ' de ' . number_format_i18n( $total ) . ' fichas tienen huecos en atributos, precio o imagen.' : 'Las fichas tienen los datos básicos.';
		return ! Schema::return_policy() ? self::review( $text . ' Falta declarar las devoluciones.' ) : ( $bad ? self::review( $text ) : self::ok( $text ) );
	}

	/**
	 * Estado del feed de productos.
	 *
	 * @return array
	 */
	private static function c_feed(): array {
		return Options::on( 'feed_on' ) ? self::review( 'El feed está activo. Márcala como hecha cuando Merchant Center lo acepte.' ) : self::fail( 'El feed está desactivado.' );
	}

	/**
	 * Datos de la empresa completos.
	 *
	 * @return array
	 */
	private static function c_entity(): array {
		$lost = array_keys(
			array_filter(
				array(
					'descripción'       => ! Options::get( 'org_desc' ),
					'localidad'         => ! Options::get( 'org_city' ),
					'teléfono o correo' => ! Options::get( 'org_phone' ) && ! Options::get( 'org_email' ),
					'perfiles'          => ! Options::get( 'org_social' ),
					'logotipo'          => ! Options::get( 'org_logo' ) && ! get_theme_mod( 'custom_logo' ) && ! get_site_icon_url(),
				)
			)
		);
		return $lost ? self::fail( 'Falta: ' . implode( ', ', $lost ) . '.' ) : self::ok( 'Los datos de la empresa están completos.' );
	}

	/**
	 * Devoluciones y envíos declarados.
	 *
	 * @return array
	 */
	private static function c_policies(): array {
		$zones = class_exists( 'WC_Shipping_Zones' ) ? count( \WC_Shipping_Zones::get_zones() ) : 0;
		$lost  = array_keys(
			array_filter(
				array(
					'las devoluciones' => ! Schema::return_policy(),
					'los envíos'       => ! Options::get( 'shipping' ) && ! $zones,
				)
			)
		);
		return $lost ? self::fail( 'Falta declarar ' . implode( ' y ', $lost ) . '.' ) : self::ok( 'Devoluciones y envíos están declarados.' );
	}

	/**
	 * Página «Quiénes somos».
	 *
	 * @return array
	 */
	private static function c_about(): array {
		$page = Key_Pages::get( 'about' );
		if ( ! $page ) {
			return self::review( 'No se reconoce una página «Quiénes somos». Si existe, indica su URL en Ajustes → Páginas clave.' );
		}
		$down = self::page_down( 'about' );
		if ( '' !== $down ) {
			return self::fail( $down );
		}
		if ( ! $page['post'] ) {
			return self::review( 'Has indicado ' . $page['title'] . ', que no es un contenido de WordPress: revísala a mano.' );
		}
		$words = str_word_count( remove_accents( Support::plain( $page['post']->post_content ) ) );
		$text  = '«' . $page['title'] . '» tiene ' . $words . ' palabras';
		return $words < 200 ? self::review( $text . ': parece corta para explicar quién eres.' ) : self::ok( $text . '.' );
	}

	/**
	 * Perfiles de quienes firman entradas.
	 *
	 * @return array
	 */
	private static function c_authors(): array {
		$bad = array();
		foreach ( get_users(
			array(
				'has_published_posts' => array( 'post' ),
				'number'              => 50,
			)
		) as $user ) {
			if ( '' === get_the_author_meta( 'description', $user->ID ) || '' === Support::meta( 'user', $user->ID, 'job' ) || 'admin' === strtolower( $user->display_name ) ) {
				$bad[] = $user->display_name;
			}
		}
		return $bad ? self::fail( 'Perfil incompleto: ' . implode( ', ', array_slice( $bad, 0, 5 ) ) . '.' ) : self::ok( 'Quienes firman entradas tienen biografía y cargo.' );
	}

	/**
	 * Páginas de confianza enlazadas y contacto visible.
	 *
	 * @return array
	 */
	private static function c_footer(): array {
		$fact = self::page( 'home', $no );
		if ( $no ) {
			return $no;
		}
		$fail   = array();
		$review = array();
		$needed = Plugin::woo() ? array( 'privacy', 'contact', 'returns', 'shipping' ) : array( 'privacy', 'contact' );
		foreach ( $needed as $key ) {
			$name = Key_Pages::all()[ $key ]['label'];
			$page = Key_Pages::get( $key );
			$down = self::page_down( $key );
			if ( ! $page ) {
				$review[] = 'no se reconoce la página «' . $name . '»: indica su URL en Ajustes → Páginas clave';
			} elseif ( '' !== $down ) {
				$fail[] = rtrim( $down, '.' );
			} elseif ( ! in_array( Support::path( $page['url'] ), $fact['links'], true ) ) {
				$fail[] = 'la portada no enlaza «' . $page['title'] . '»';
			}
		}
		if ( $fail || $review ) {
			$text = implode( '; ', array_merge( $fail, $review ) ) . '.';
			$text = mb_strtoupper( mb_substr( $text, 0, 1 ) ) . mb_substr( $text, 1 );
			return $fail ? self::fail( $text ) : self::review( $text );
		}
		return $fact['contact'] ? self::ok( 'La portada enlaza las páginas de confianza y muestra un contacto.' ) : self::review( 'Los enlaces están, pero no hay teléfono ni correo a la vista.' );
	}

	/**
	 * Métodos de pago y compra como invitado.
	 *
	 * @return array
	 */
	private static function c_checkout(): array {
		$ways  = count( WC()->payment_gateways()->get_available_payment_gateways() );
		$guest = 'yes' === get_option( 'woocommerce_enable_guest_checkout' );
		if ( ! $ways ) {
			return self::fail( 'No hay ningún método de pago activo.' );
		}
		return 1 === $ways || ! $guest ? self::review( ( 1 === $ways ? 'Solo hay un método de pago. ' : '' ) . ( $guest ? '' : 'Obliga a crear una cuenta.' ) ) : self::ok( $ways . ' métodos de pago y compra como invitado.' );
	}

	/**
	 * Número y actualidad de las reseñas.
	 *
	 * @return array
	 */
	private static function c_reviews(): array {
		if ( 'yes' !== get_option( 'woocommerce_enable_reviews' ) ) {
			return self::fail( 'Las reseñas están desactivadas en WooCommerce.' );
		}
		$all  = (int) get_comments(
			array(
				'type'   => 'review',
				'status' => 'approve',
				'count'  => true,
			)
		);
		$last = (int) get_comments(
			array(
				'type'       => 'review',
				'status'     => 'approve',
				'count'      => true,
				'date_query' => array( array( 'after' => '90 days ago' ) ),
			)
		);
		if ( ! $all ) {
			return self::fail( 'La tienda no tiene ninguna reseña.' );
		}
		$text = self::n( $all, 'reseña', 'reseñas' ) . ', ' . $last . ' en los últimos 90 días.';
		return $last ? self::ok( $text ) : self::review( $text );
	}

	/**
	 * Teléfono y localidad visibles en la portada.
	 *
	 * @return array
	 */
	private static function c_nap(): array {
		if ( ! Options::get( 'org_city' ) || ! Options::get( 'org_phone' ) ) {
			return self::fail( 'Faltan la localidad o el teléfono en los ajustes: no hay con qué comparar.' );
		}
		$fact = self::page( 'home', $no );
		if ( $no ) {
			return $no;
		}
		$lost = array_keys(
			array_filter(
				array(
					'el teléfono'  => ! $fact['phone'],
					'la localidad' => ! $fact['city'],
				)
			)
		);
		return $lost ? self::review( 'En la portada no aparece ' . implode( ' ni ', $lost ) . ' que has declarado. Puedes mostrarlos con [espx_nap].' ) : self::review( 'La portada coincide con los ajustes. Los perfiles externos hay que compararlos a mano.' );
	}

	/**
	 * Perfiles oficiales declarados y enlazados.
	 *
	 * @return array
	 */
	private static function c_profiles(): array {
		$n = count( Options::lines( 'org_social' ) );
		if ( ! $n ) {
			return self::fail( 'No has indicado ningún perfil oficial.' );
		}
		$fact = self::page( 'home', $no );
		if ( $no ) {
			return $no;
		}
		return $fact['social'] ? self::review( self::n( $n, 'perfil declarado', 'perfiles declarados' ) . ' y ' . $fact['social'] . ' en la portada. Falta revisarlos por fuera.' ) : self::review( self::n( $n, 'perfil declarado', 'perfiles declarados' ) . ', pero la portada no enlaza ninguno.' );
	}

	/**
	 * Visitas desde asistentes de IA.
	 *
	 * @return array
	 */
	private static function c_llm(): array {
		$n = 0;
		foreach ( Bots::totals() as $row ) {
			$n += 'referral' === $row['kind'] ? (int) $row['hits'] : 0;
		}
		return self::review( $n ? self::n( $n, 'visita', 'visitas' ) . ' desde asistentes en 30 días. Lo que dicen de ti hay que preguntarlo.' : 'Sin visitas registradas desde asistentes en 30 días.' );
	}
}
