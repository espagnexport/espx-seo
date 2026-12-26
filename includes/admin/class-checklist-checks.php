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
use Espx\SEO\Modules\Indexnow;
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
	 * Completa una frase traducida con cantidades en el formato del idioma.
	 *
	 * @param string $text       Frase con marcas.
	 * @param int    ...$numbers Cantidades.
	 * @return string
	 */
	private static function fmt( string $text, int ...$numbers ): string {
		return vsprintf( $text, array_map( 'number_format_i18n', $numbers ) );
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
		return self::wait( __( 'No data yet: analyze the content in Audit first.', 'espx-seo' ) );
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
			return self::review( __( 'There is no content of this type yet.', 'espx-seo' ) );
		}
		if ( 0 === $bad ) {
			return self::ok( $good );
		}
		$text = self::fmt( $text, $bad, $total );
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
		return sprintf( /* translators: 1: page title, 2: HTTP status code */ __( '“%1$s” responds with an error %2$d.', 'espx-seo' ), $page['title'], (int) $fact[1] );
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
			if ( 'error' === $check['status'] && '' !== $check['id'] ) {
				$markup[] = array( $check['id'], $check['args'] ); // Sin texto: se redacta al mostrarlo, en el idioma de quien lo lee.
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
			$answer = self::wait( __( 'No data yet: press “Check the website”.', 'espx-seo' ) );
			return array();
		}
		if ( 200 !== (int) ( $fact['code'] ?? 0 ) ) {
			$answer = self::review( sprintf( /* translators: 1: page path, 2: error or HTTP status code */ __( 'Could not download %1$s: %2$s', 'espx-seo' ), wp_make_link_relative( (string) $fact['url'] ), $fact['error'] ? $fact['error'] : (int) $fact['code'] ) );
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
			return self::fail( self::fmt( /* translators: %s: number of items */ _n( '%s URL shares a keyword with another: they compete with each other.', '%s URLs share a keyword with another: they compete with each other.', $dup, 'espx-seo' ), $dup ) );
		}
		$text = self::fmt( /* translators: 1: number of URLs, 2: total URLs */ __( '%1$s of %2$s URLs have a keyword.', 'espx-seo' ), $c['kw'], $c['all'] );
		return 0 === $c['kw'] ? self::fail( __( 'No URL has a keyword assigned.', 'espx-seo' ) ) : ( $c['kw'] < $c['all'] / 2 ? self::review( $text ) : self::ok( $text ) );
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
			return self::review( __( 'No navigation menu was recognized on the home page.', 'espx-seo' ) );
		}
		$vague = array_intersect( array_map( static fn( $t ) => remove_accents( mb_strtolower( $t ) ), $fact['nav'] ), array( 'productos', 'catalogo', 'products', 'produits', 'catalogue', 'uncategorized', 'sin categorizar', 'sin categoria', 'sample page', 'pagina de ejemplo' ) );
		return $vague ? self::review( sprintf( /* translators: %s: list of menu items */ __( 'Some menu names are not very descriptive: %s.', 'espx-seo' ), implode( ', ', $vague ) ) ) : self::review( sprintf( /* translators: 1: number of links, 2: list of menu items */ _n( 'The menu has %1$s link: %2$s Is that what your customer would call it?', 'The menu has %1$s links: %2$s Is that what your customer would call them?', count( $fact['nav'] ), 'espx-seo' ), number_format_i18n( count( $fact['nav'] ) ), Support::cut( implode( ', ', $fact['nav'] ), 140 ) ) );
	}

	/**
	 * Páginas y entradas sin enlaces internos.
	 *
	 * @return array
	 */
	private static function c_orphans(): array {
		$total = ( self::counts()['type']['page'] ?? 0 ) + ( self::counts()['type']['post'] ?? 0 );
		return self::ratio( self::issue( 'orphan' ), $total, __( 'All pages and posts receive internal links.', 'espx-seo' ), /* translators: 1: number of affected items, 2: total items */ __( '%1$s of %2$s pages and posts receive no links from content or menus.', 'espx-seo' ) );
	}

	/**
	 * Enlaces con texto genérico.
	 *
	 * @return array
	 */
	private static function c_anchors(): array {
		return self::ratio( self::issue( 'anchor' ), self::counts()['all'], __( 'There are no links with generic text.', 'espx-seo' ), /* translators: 1: number of affected items, 2: total items */ __( '%1$s of %2$s items have links such as “click here” or “see more”.', 'espx-seo' ), 0.2 );
	}

	/**
	 * Facetas estratégicas completas y con productos.
	 *
	 * @return array
	 */
	private static function c_facets(): array {
		$rules = Facets::rules();
		if ( ! $rules ) {
			return self::review( __( 'You haven’t declared any. Right now no filter is indexed: that is fine if you have already considered it.', 'espx-seo' ) );
		}
		$poor = array_filter( $rules, static fn( $r ) => ! $r['title'] || ! $r['desc'] || ! $r['intro'] );
		if ( $poor ) {
			return self::fail( self::fmt( /* translators: %s: number of items */ _n( '%s facet has no title, description or text of its own.', '%s facets have no title, description or text of their own.', count( $poor ), 'espx-seo' ), count( $poor ) ) );
		}
		$low = count( $rules ) - count( Facets::live() );
		return $low ? self::review( self::fmt( /* translators: %s: number of items */ _n( '%s facet has fewer products than the minimum.', '%s facets have fewer products than the minimum.', $low, 'espx-seo' ), $low ) ) : self::ok( self::fmt( /* translators: %s: number of items */ _n( '%s facet complete and with products.', '%s facets complete and with products.', count( $rules ), 'espx-seo' ), count( $rules ) ) );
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
			return self::ok( __( 'There are no tags.', 'espx-seo' ) );
		}
		return $thin ? self::review( self::fmt( /* translators: 1: number of tags, 2: total tags */ __( '%1$s of %2$s tags have one item or none.', 'espx-seo' ), $thin, $all ) ) : self::ok( __( 'Every tag groups several items.', 'espx-seo' ) );
	}

	/**
	 * Fecha del último análisis.
	 *
	 * @return array
	 */
	private static function c_audit(): array {
		$time = (int) ( ( (array) get_option( 'espx_seo_audit', array() ) )['finished'] ?? 0 );
		if ( ! $time ) {
			return self::fail( __( 'The content has not been analyzed yet.', 'espx-seo' ) );
		}
		$text = sprintf( /* translators: %s: date */ __( 'Last analysis: %s.', 'espx-seo' ), wp_date( get_option( 'date_format' ), $time ) );
		return $time < time() - 45 * DAY_IN_SECONDS ? self::review( $text . ' ' . __( 'Run it again.', 'espx-seo' ) ) : self::ok( $text );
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
		return 2 === count( $have ) ? self::ok( __( 'The website has the Google and Bing codes.', 'espx-seo' ) ) : self::review( ( $have ? sprintf( /* translators: %s: search engine */ __( 'Only the %s code is present.', 'espx-seo' ), $have[0] ) : __( 'There are no verification codes on the website.', 'espx-seo' ) ) . ' ' . __( 'If you verified by DNS or file, mark it as done.', 'espx-seo' ) );
	}

	/**
	 * Bloqueos y contradicciones de rastreo.
	 *
	 * @return array
	 */
	private static function c_robots(): array {
		if ( ! get_option( 'blog_public' ) ) {
			return self::fail( __( 'WordPress is asking search engines not to index the site (Settings → Reading).', 'espx-seo' ) );
		}
		foreach ( Audit::site_checks() as $check ) {
			if ( 'crawl_signals' === ( $check['id'] ?? '' ) && 'ok' !== $check['status'] ) {
				return self::fail( $check['detail'] );
			}
		}
		if ( Robots::physical() ) {
			return self::review( __( 'A physical robots.txt overrides the plugin settings: check it by hand.', 'espx-seo' ) );
		}
		return Options::on( 'bots_search' ) ? self::ok( __( 'No contradictory blocks, and AI search bots have access.', 'espx-seo' ) ) : self::review( __( 'AI search bots are blocked: they won’t be able to cite you.', 'espx-seo' ) );
	}

	/**
	 * Páginas legales fuera del índice.
	 *
	 * @return array
	 */
	private static function c_legal(): array {
		return array_filter( (array) Options::get( 'noindex_pages' ) ) ? self::ok( __( 'There are legal pages out of the index.', 'espx-seo' ) ) : self::fail( __( 'No page carries noindex.', 'espx-seo' ) );
	}

	/**
	 * Redirecciones entre variantes del dominio.
	 *
	 * @return array
	 */
	private static function c_domain(): array {
		$fact = ( (array) get_option( self::FACTS, array() ) )['domain'] ?? null;
		if ( 'https' !== wp_parse_url( home_url(), PHP_URL_SCHEME ) && 'local' !== wp_get_environment_type() ) {
			return self::fail( __( 'The site address uses http://.', 'espx-seo' ) );
		}
		if ( ! is_array( $fact ) ) {
			return self::wait( __( 'No data yet: press “Check the website”.', 'espx-seo' ) );
		}
		if ( ! empty( $fact['skip'] ) ) {
			return self::review( __( 'It can’t be checked in a local environment.', 'espx-seo' ) );
		}
		$bad   = array();
		$maybe = array();
		$path  = home_url( '/' );
		foreach ( $fact['tests'] as $url => $r ) {
			if ( 0 === $r[0] || $r[0] >= 400 ) {
				$maybe[] = sprintf( /* translators: %s: URL */ __( '%s does not respond properly', 'espx-seo' ), $url );
			} elseif ( $r[0] < 300 ) {
				$bad[] = sprintf( /* translators: %s: URL */ __( '%s shows the website without redirecting', 'espx-seo' ), $url );
			} elseif ( in_array( $r[0], array( 302, 303, 307 ), true ) ) {
				$bad[] = sprintf( /* translators: 1: URL, 2: HTTP status code */ __( '%1$s redirects with a temporary code (%2$d)', 'espx-seo' ), $url, $r[0] );
			} elseif ( untrailingslashit( $r[1] ) !== untrailingslashit( $path ) ) {
				$maybe[] = sprintf( /* translators: %s: URL */ __( '%s takes more than one hop', 'espx-seo' ), $url );
			}
		}
		return $bad ? self::fail( implode( '; ', $bad ) . '.' ) : ( $maybe ? self::review( implode( '; ', $maybe ) . '.' ) : self::ok( sprintf( /* translators: %s: URL */ __( 'All variants lead to %s in a single permanent hop.', 'espx-seo' ), $path ) ) );
	}

	/**
	 * URL largas o con caracteres raros.
	 *
	 * @return array
	 */
	private static function c_slugs(): array {
		if ( '' === get_option( 'permalink_structure' ) ) {
			return self::fail( __( 'URLs use ?p=123.', 'espx-seo' ) );
		}
		if ( ! self::scanned() ) {
			return self::no_scan();
		}
		$n = self::issue( 'slug_chars' );
		$l = self::issue( 'slug_long' );
		return $n || $l ? self::review( self::fmt( /* translators: 1: number of URLs with odd characters, 2: number of long URLs */ __( 'URLs with underscores or odd characters: %1$s. Too long: %2$s.', 'espx-seo' ), $n, $l ) ) : self::ok( __( 'URLs are short and readable.', 'espx-seo' ) );
	}

	/**
	 * Errores 404 repetidos y redirecciones a la portada.
	 *
	 * @return array
	 */
	private static function c_notfound(): array {
		global $wpdb;
		if ( ! Options::on( 'log_404' ) ) {
			return self::review( __( 'The 404 error log is turned off.', 'espx-seo' ) );
		}
		$table = Support::table( 'notfound' );
		$n     = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE hits > 1', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
		$home  = 0;
		foreach ( $wpdb->get_col( $wpdb->prepare( 'SELECT target FROM %i WHERE code <> 410', Support::table( 'redirects' ) ) ) as $target ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
			$home += '/' === Support::path( $target ) ? 1 : 0;
		}
		if ( $home ) {
			return self::fail( self::fmt( /* translators: %s: number of items */ _n( '%s redirect leads to the home page.', '%s redirects lead to the home page.', $home, 'espx-seo' ), $home ) );
		}
		return $n ? self::review( self::fmt( /* translators: %s: number of items */ _n( '%s broken URL has had more than one visit.', '%s broken URLs have had more than one visit.', $n, 'espx-seo' ), $n ) ) : self::ok( __( 'There are no repeated 404 errors.', 'espx-seo' ) );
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
			return $fact['words'] < 80 ? self::fail( self::fmt( /* translators: %s: number of words */ __( 'The home page has only %s words without running scripts.', 'espx-seo' ), $fact['words'] ) ) : self::ok( __( 'The home page text is in the initial HTML.', 'espx-seo' ) );
		}
		$fact = self::page( 'product', $no );
		if ( $no ) {
			return $no;
		}
		if ( ! isset( $fact['has_name'] ) ) {
			return self::review( __( 'The sample product could not be read.', 'espx-seo' ) );
		}
		$lost = array_keys(
			array_filter(
				array(
					__( 'name', 'espx-seo' )        => ! $fact['has_name'],
					__( 'price', 'espx-seo' )       => ! $fact['has_price'],
					__( 'description', 'espx-seo' ) => ! $fact['has_text'],
				)
			)
		);
		return $lost ? self::fail( sprintf( /* translators: %s: list of missing data */ __( 'Missing from the initial HTML of the sample product page: %s.', 'espx-seo' ), implode( ', ', $lost ) ) ) : self::ok( __( 'Name, price and description are in the initial HTML of the sample product page.', 'espx-seo' ) );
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
				foreach ( array_filter( $fact['markup'], 'is_array' ) as $problem ) {
					$bad[] = wp_make_link_relative( $fact['url'] ) . ' → ' . Audit::problem( ...$problem );
				}
			}
		}
		if ( ! $seen ) {
			return self::wait( __( 'No data yet: press “Check the website”.', 'espx-seo' ) );
		}
		return $bad ? self::fail( implode( ' ', array_slice( $bad, 0, 3 ) ) ) : self::ok( self::fmt( /* translators: %s: number of items */ _n( 'No errors on %s sample page. Google validation is still needed.', 'No errors on %s sample pages. Google validation is still needed.', $seen, 'espx-seo' ), $seen ) );
	}

	/**
	 * Gestión de las versiones por idioma.
	 *
	 * @return array
	 */
	private static function c_languages(): array {
		$by = Hreflang::handled();
		if ( $by ) {
			return self::review( sprintf( /* translators: %s: multilingual plugin */ __( '%s manages the tags. You still need to check that the pages match correctly.', 'espx-seo' ), $by ) );
		}
		$n = self::meta_count( 'hreflang' ) + self::meta_count( 'hreflang', 'term' );
		return $n ? self::review( self::fmt( /* translators: %s: number of items */ _n( '%s item lists versions in other languages. Check that they link back.', '%s items list versions in other languages. Check that they link back.', $n, 'espx-seo' ), $n ) ) : self::review( __( 'No versions in other languages were detected.', 'espx-seo' ) );
	}

	/**
	 * Versión de PHP y tiempo de respuesta.
	 *
	 * @return array
	 */
	private static function c_hosting(): array {
		if ( version_compare( PHP_VERSION, '8.2', '<' ) ) {
			return self::fail( sprintf( /* translators: %s: PHP version */ __( 'PHP %s is outdated.', 'espx-seo' ), PHP_VERSION ) );
		}
		$fact = self::page( 'home', $no );
		if ( $no ) {
			return $no;
		}
		$text = sprintf( /* translators: 1: PHP version, 2: seconds */ __( 'PHP %1$s; the home page was generated in %2$s s, measured from the server itself.', 'espx-seo' ), PHP_VERSION, number_format_i18n( $fact['time'], 2 ) );
		return $fact['time'] > 1 ? self::review( $text . ' ' . __( 'It is slow.', 'espx-seo' ) ) : self::ok( $text );
	}

	/**
	 * Últimas mediciones de velocidad.
	 *
	 * @return array
	 */
	private static function c_vitals(): array {
		$rows = (array) get_option( 'espx_seo_vitals', array() );
		if ( ! $rows ) {
			return self::fail( __( 'There are no measurements yet.', 'espx-seo' ) );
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
			return self::fail( sprintf( /* translators: %s: list of pages and metrics */ __( 'Off target: %s.', 'espx-seo' ), implode( '; ', array_slice( $bad, 0, 4 ) ) ) );
		}
		return max( array_column( $rows, 'time' ) ) < time() - 60 * DAY_IN_SECONDS ? self::review( __( 'The last measurement is more than two months old.', 'espx-seo' ) ) : self::ok( __( 'The latest measurements are within the targets.', 'espx-seo' ) );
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
			return self::review( __( 'There are no images to measure.', 'espx-seo' ) );
		}
		$text = self::fmt( /* translators: 1: number of heavy images, 2: images checked */ __( '%1$s of the last %2$s images are over 400 KB.', 'espx-seo' ), $heavy, $seen );
		return ! $heavy ? self::ok( self::fmt( /* translators: %s: images checked */ __( 'None of the last %s images is over 400 KB.', 'espx-seo' ), $seen ) ) : ( $heavy > $seen / 4 ? self::fail( $text ) : self::review( $text ) );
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
			return self::fail( __( 'The home page loads Google Fonts from Google’s servers.', 'espx-seo' ) );
		}
		$n = count( $fact['hosts'] );
		return $n ? ( $n > 5 ? self::fail( sprintf( /* translators: 1: number of hosts, 2: list of hosts */ __( 'The home page loads resources from %1$d external servers: %2$s.', 'espx-seo' ), $n, implode( ', ', array_slice( $fact['hosts'], 0, 6 ) ) ) ) : self::review( sprintf( /* translators: %s: list of hosts */ __( 'The home page loads resources from %s. Confirm that they are needed.', 'espx-seo' ), implode( ', ', $fact['hosts'] ) ) ) ) : self::ok( __( 'The home page loads no third-party resources in the initial HTML.', 'espx-seo' ) );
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
		return $idle > 0 ? self::fail( self::fmt( /* translators: %s: number of items */ _n( '%s inactive plugin to delete.', '%s inactive plugins to delete.', $idle, 'espx-seo' ), $idle ) ) : ( $active > 30 ? self::review( self::fmt( /* translators: %s: number of plugins */ __( 'There are %s active plugins.', 'espx-seo' ), $active ) ) : self::ok( self::fmt( /* translators: %s: number of items */ _n( '%s active plugin and none inactive.', '%s active plugins and none inactive.', $active, 'espx-seo' ), $active ) ) );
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
		return $fact['viewport'] ? self::review( __( 'The website declares itself mobile-friendly. The experience has to be tested by hand.', 'espx-seo' ) ) : self::fail( __( 'The website does not declare mobile support (viewport).', 'espx-seo' ) );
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
				return self::fail( __( 'The home page has no description of its own.', 'espx-seo' ) );
			}
		}
		return self::ok( __( 'The home page has its own description.', 'espx-seo' ) );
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
			return self::fail( $fact['h1'] ? self::fmt( /* translators: %s: number of H1 headings */ __( 'The home page has %s H1 headings.', 'espx-seo' ), $fact['h1'] ) : __( 'The home page has no H1.', 'espx-seo' ) );
		}
		return $fact['words'] < 150 ? self::review( self::fmt( /* translators: %s: number of words */ __( 'The home page has one H1 but only %s words including menus and footer.', 'espx-seo' ), $fact['words'] ) ) : self::ok( __( 'There is a single H1 and enough text. Read it to see whether it explains what you sell.', 'espx-seo' ) );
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
			return self::review( __( 'There are no categories with content yet.', 'espx-seo' ) );
		}
		$out = array_filter( $terms, static fn( $t ) => ! in_array( Support::path( (string) get_term_link( $t ) ), $fact['links'], true ) );
		if ( ! $out ) {
			return self::ok( __( 'The home page links to all the main categories.', 'espx-seo' ) );
		}
		$text = sprintf( /* translators: %s: list of categories */ __( 'The home page does not link to: %s.', 'espx-seo' ), implode( ', ', array_slice( wp_list_pluck( $out, 'name' ), 0, 6 ) ) );
		return count( $out ) === count( $terms ) ? self::fail( __( 'The home page does not link to any main category.', 'espx-seo' ) ) : self::review( $text );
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
			return self::review( __( 'No search box was recognized on the home page.', 'espx-seo' ) );
		}
		$table = Support::table( 'searches' );
		$rows  = $wpdb->get_col( $wpdb->prepare( 'SELECT term FROM %i WHERE results = 0 ORDER BY hits DESC LIMIT 5', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
		if ( $rows ) {
			return self::review( sprintf( /* translators: %s: list of search terms */ __( 'Searched for with no results: %s.', 'espx-seo' ), implode( ', ', $rows ) ) );
		}
		if ( $no ) {
			return $no;
		}
		return self::ok( __( 'There is a search box on the home page and no searches without results on record.', 'espx-seo' ) );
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
			return self::review( __( 'Your theme’s product cards were not recognized.', 'espx-seo' ) );
		}
		return $fact['prices'] < $fact['cards'] || $fact['images'] < $fact['cards'] ? self::review( sprintf( /* translators: %s: page path */ __( 'On %s there are cards without a price or an image.', 'espx-seo' ), wp_make_link_relative( $fact['url'] ) ) ) : self::review( __( 'All sample cards have an image and a price. Check rating, stock and button.', 'espx-seo' ) );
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
			return self::ok( __( 'The largest category fits on one page.', 'espx-seo' ) );
		}
		return $fact['paged'] ? self::ok( __( 'The largest category links to its second page in the HTML.', 'espx-seo' ) ) : self::fail( self::fmt( /* translators: 1: products shown, 2: total products */ __( 'The largest category shows %1$s of %2$s products and does not link to the second page in the HTML.', 'espx-seo' ), $fact['cards'], $fact['total'] ) );
	}

	/**
	 * Categorías con texto propio.
	 *
	 * @return array
	 */
	private static function c_cats(): array {
		return self::ratio( self::issue( 'term_empty', 'product_cat' ), (int) ( self::counts()['type']['product_cat'] ?? 0 ), __( 'All categories have their own text.', 'espx-seo' ), /* translators: 1: number of affected items, 2: total items */ __( '%1$s of %2$s categories with products have fewer than 30 words of their own.', 'espx-seo' ) );
	}

	/**
	 * Categorías relacionadas elegidas a mano.
	 *
	 * @return array
	 */
	private static function c_relations(): array {
		$n = self::meta_count( 'related', 'term' );
		return $n ? self::review( self::fmt( /* translators: %s: number of items */ _n( '%s category has hand-picked relations.', '%s categories have hand-picked relations.', $n, 'espx-seo' ), $n ) ) : self::review( __( 'No category has relations of its own: only subcategories and siblings are linked.', 'espx-seo' ) );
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
		return $n ? self::fail( self::fmt( /* translators: %s: number of items */ _n( '%s product repeats another one’s text.', '%s products repeat another one’s text.', $n, 'espx-seo' ), $n ) ) : self::review( __( 'There are no repeated texts within the store. It is not possible to tell from here whether they are copied from another website.', 'espx-seo' ) );
	}

	/**
	 * Productos con resumen citable.
	 *
	 * @return array
	 */
	private static function c_products(): array {
		return self::ratio( self::issue( 'p_what' ), (int) ( self::counts()['type']['product'] ?? 0 ), __( 'All products have a summary.', 'espx-seo' ), /* translators: 1: number of affected items, 2: total items */ __( '%1$s of %2$s products have no “What it is”. Start with your best sellers.', 'espx-seo' ), 1 );
	}

	/**
	 * Productos con atributos suficientes.
	 *
	 * @return array
	 */
	private static function c_attributes(): array {
		return self::ratio( self::issue( 'p_attrs' ), (int) ( self::counts()['type']['product'] ?? 0 ), __( 'All products have two or more visible attributes.', 'espx-seo' ), /* translators: 1: number of affected items, 2: total items */ __( '%1$s of %2$s products have fewer than two visible attributes.', 'espx-seo' ) );
	}

	/**
	 * Productos con GTIN o MPN.
	 *
	 * @return array
	 */
	private static function c_identifiers(): array {
		return self::ratio( self::issue( 'p_ids' ), (int) ( self::counts()['type']['product'] ?? 0 ), __( 'All products have a GTIN or MPN.', 'espx-seo' ), /* translators: 1: number of affected items, 2: total items */ __( '%1$s of %2$s products have no GTIN or MPN. If they are handmade or your own, that may be correct.', 'espx-seo' ), 2 );
	}

	/**
	 * Productos con varias fotos.
	 *
	 * @return array
	 */
	private static function c_photos(): array {
		$n = self::issue( 'p_image' );
		if ( self::scanned() && $n ) {
			return self::fail( self::fmt( /* translators: %s: number of items */ _n( '%s product has no image.', '%s products have no image.', $n, 'espx-seo' ), $n ) );
		}
		return self::ratio( self::issue( 'p_gallery' ), (int) ( self::counts()['type']['product'] ?? 0 ), __( 'All products have several photos.', 'espx-seo' ), /* translators: 1: number of affected items, 2: total items */ __( '%1$s of %2$s products have only one photo.', 'espx-seo' ) );
	}

	/**
	 * Comparativas preparadas.
	 *
	 * @return array
	 */
	private static function c_compare(): array {
		$n = self::meta_count( 'compare' ) + self::meta_count( 'compare', 'term' );
		return $n ? self::review( self::fmt( /* translators: %s: number of items */ _n( '%s comparison ready. Check that it helps people decide.', '%s comparisons ready. Check that they help people decide.', $n, 'espx-seo' ), $n ) ) : self::review( __( 'There are no comparisons.', 'espx-seo' ) );
	}

	/**
	 * Productos con ventas cruzadas o dirigidas.
	 *
	 * @return array
	 */
	private static function c_cross(): array {
		global $wpdb;
		$n = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT post_id) FROM %i WHERE meta_key IN ('_upsell_ids','_crosssell_ids') AND meta_value NOT IN ('','a:0:{}')", $wpdb->postmeta ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
		return $n ? self::review( self::fmt( /* translators: %s: number of items */ _n( '%s product has linked items.', '%s products have linked items.', $n, 'espx-seo' ), $n ) ) : self::review( __( 'No product has cross-sells or upsells.', 'espx-seo' ) );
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
		return $n ? self::fail( self::fmt( /* translators: %s: number of items */ _n( '%s out-of-stock product does not say whether it will be restocked or retired.', '%s out-of-stock products do not say whether they will be restocked or retired.', $n, 'espx-seo' ), $n ) ) : self::ok( __( 'A decision has been made for every out-of-stock product.', 'espx-seo' ) );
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
			return self::fail( self::fmt( /* translators: %s: number of items */ _n( '%s product has no price.', '%s products have no price.', $n, 'espx-seo' ), $n ) );
		}
		$fact = self::page( 'product', $no );
		foreach ( $no ? array() : array_filter( $fact['markup'], 'is_array' ) as $problem ) {
			if ( 'price' === $problem[0] ) {
				return self::fail( Audit::problem( ...$problem ) );
			}
		}
		return self::review( __( 'No contradictions were found within the website. The other channels have to be checked by hand.', 'espx-seo' ) );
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
				return self::fail( sprintf( /* translators: 1: page path, 2: number of H1 headings */ __( '%1$s: %2$d H1 headings found. There should be one.', 'espx-seo' ), wp_make_link_relative( $fact['url'] ), $fact['h1'] ) );
			}
		}
		if ( $bad ) {
			return self::fail( self::fmt( /* translators: %s: number of items */ _n( '%s item adds another H1 or leaves empty headings.', '%s items add another H1 or leave empty headings.', $bad, 'espx-seo' ), $bad ) );
		}
		$n = self::issue( 'h_jump' );
		return $n ? self::review( self::fmt( /* translators: %s: number of items */ _n( '%s item skips levels.', '%s items skip levels.', $n, 'espx-seo' ), $n ) ) : self::ok( __( 'No duplicate H1s, empty headings or jumps.', 'espx-seo' ) );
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
		return $long + $none + $vague ? self::review( self::fmt( /* translators: 1: with long paragraphs, 2: without headings, 3: with vague phrases */ __( 'Items with very long paragraphs: %1$s; without headings: %2$s; with vague phrases: %3$s.', 'espx-seo' ), $long, $none, $vague ) ) : self::review( __( 'There are no overly long paragraphs or vague phrases. You still need to read it through a customer’s eyes.', 'espx-seo' ) );
	}

	/**
	 * Preguntas frecuentes publicadas.
	 *
	 * @return array
	 */
	private static function c_faq(): array {
		global $wpdb;
		$n    = self::meta_count( 'faq' ) + self::meta_count( 'faq', 'term' );
		$n   += (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE post_status = 'publish' AND post_type NOT LIKE %s AND ( post_content LIKE %s OR post_content LIKE %s )", $wpdb->posts, 'wp\\_%', '%?</summary>%', '%?</span>%</h_><!-- /wp:accordion-heading -->%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
		$page = Key_Pages::get( 'faq' );
		$down = self::page_down( 'faq' );
		if ( '' !== $down ) {
			return self::fail( $down );
		}
		if ( ! $n && $page ) {
			return self::review( sprintf( /* translators: %s: page title */ __( 'There is a general page, “%s”. Specific questions still need to be added to categories and products.', 'espx-seo' ), $page['title'] ) );
		}
		return $n ? self::ok( self::fmt( /* translators: %s: number of items */ _n( '%s page has FAQs.', '%s pages have FAQs.', $n, 'espx-seo' ), $n ) ) : self::review( __( 'No page uses the plugin’s FAQ section. If you have built them another way, mark it as done.', 'espx-seo' ) );
	}

	/**
	 * Fecha de la última entrada.
	 *
	 * @return array
	 */
	private static function c_blog(): array {
		$last = get_posts( array( 'numberposts' => 1 ) );
		if ( ! $last ) {
			return self::fail( __( 'There are no published posts.', 'espx-seo' ) );
		}
		$days = (int) floor( ( time() - (int) get_post_time( 'U', true, $last[0] ) ) / DAY_IN_SECONDS );
		return $days > 90 ? self::fail( self::fmt( /* translators: %s: number of days */ __( 'The latest post is %s days old.', 'espx-seo' ), $days ) ) : self::ok( self::fmt( /* translators: %s: number of items */ _n( 'The latest post was published %s day ago.', 'The latest post was published %s days ago.', $days, 'espx-seo' ), $days ) );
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
		return self::ratio( $bad, count( $posts ), __( 'All posts link to the store.', 'espx-seo' ), /* translators: 1: number of affected items, 2: total items */ __( '%1$s of %2$s posts do not link to any product or category.', 'espx-seo' ) );
	}

	/**
	 * Entradas sin actualizar en un año.
	 *
	 * @return array
	 */
	private static function c_legacy(): array {
		return self::ratio( self::issue( 'old' ), (int) ( self::counts()['type']['post'] ?? 0 ), __( 'All posts have been updated in the last year.', 'espx-seo' ), /* translators: 1: number of affected items, 2: total items */ __( '%1$s of %2$s posts have not been touched for more than a year.', 'espx-seo' ), 0.75 );
	}

	/**
	 * Páginas de campaña con URL permanente.
	 *
	 * @return array
	 */
	private static function c_campaigns(): array {
		$year = self::issue( 'slug_year' );
		if ( self::scanned() && $year ) {
			return self::fail( self::fmt( /* translators: %s: number of items */ _n( '%s URL contains the year: each edition would start from scratch.', '%s URLs contain the year: each edition would start from scratch.', $year, 'espx-seo' ), $year ) );
		}
		$n = self::meta_count( 'is_campaign' ) + self::meta_count( 'is_campaign', 'term' );
		return $n ? self::ok( self::fmt( /* translators: %s: number of items */ _n( '%s campaign page with a permanent URL.', '%s campaign pages with a permanent URL.', $n, 'espx-seo' ), $n ) ) : self::review( __( 'No page is marked as a recurring campaign.', 'espx-seo' ) );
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
		$text  = $bad ? self::fmt( /* translators: 1: number of products, 2: total products */ __( 'Up to %1$s of %2$s products have gaps in attributes, price or image.', 'espx-seo' ), $bad, $total ) : __( 'Product pages have the basic data.', 'espx-seo' );
		return ! Schema::return_policy() ? self::review( $text . ' ' . __( 'Returns still need to be declared.', 'espx-seo' ) ) : ( $bad ? self::review( $text ) : self::ok( $text ) );
	}

	/**
	 * Estado del feed de productos.
	 *
	 * @return array
	 */
	private static function c_feed(): array {
		return Options::on( 'feed_on' ) ? self::review( __( 'The feed is on. Mark it as done when Merchant Center accepts it.', 'espx-seo' ) ) : self::fail( __( 'The feed is off.', 'espx-seo' ) );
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
					__( 'description', 'espx-seo' )       => ! Options::get( 'org_desc' ),
					__( 'town or city', 'espx-seo' )      => ! Options::get( 'org_city' ),
					__( 'phone or email', 'espx-seo' )    => ! Options::get( 'org_phone' ) && ! Options::get( 'org_email' ),
					__( 'official profiles', 'espx-seo' ) => ! Options::get( 'org_social' ),
					__( 'logo', 'espx-seo' )              => ! Options::get( 'org_logo' ) && ! get_theme_mod( 'custom_logo' ) && ! get_site_icon_url(),
				)
			)
		);
		return $lost ? self::fail( sprintf( /* translators: %s: list of missing data */ __( 'Missing: %s.', 'espx-seo' ), implode( ', ', $lost ) ) ) : self::ok( __( 'The company details are complete.', 'espx-seo' ) );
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
					__( 'returns', 'espx-seo' )  => ! Schema::return_policy(),
					__( 'shipping', 'espx-seo' ) => ! Options::get( 'shipping' ) && ! $zones,
				)
			)
		);
		return $lost ? self::fail( sprintf( /* translators: %s: list of missing data */ __( 'Missing: %s.', 'espx-seo' ), implode( ', ', $lost ) ) ) : self::ok( __( 'Returns and shipping are declared.', 'espx-seo' ) );
	}

	/**
	 * Página «Quiénes somos».
	 *
	 * @return array
	 */
	private static function c_about(): array {
		$page = Key_Pages::get( 'about' );
		if ( ! $page ) {
			return self::review( __( 'No “About us” page was recognized. If there is one, enter its URL in Settings → Key pages.', 'espx-seo' ) );
		}
		$down = self::page_down( 'about' );
		if ( '' !== $down ) {
			return self::fail( $down );
		}
		if ( ! $page['post'] ) {
			return self::review( sprintf( /* translators: %s: page path */ __( 'You entered %s, which is not WordPress content: check it by hand.', 'espx-seo' ), $page['title'] ) );
		}
		$words = str_word_count( remove_accents( Support::plain( $page['post']->post_content ) ) );
		$text  = sprintf( /* translators: 1: page title, 2: number of words */ __( '“%1$s” has %2$s words.', 'espx-seo' ), $page['title'], number_format_i18n( $words ) );
		return $words < 200 ? self::review( $text . ' ' . __( 'It seems too short to explain who you are.', 'espx-seo' ) ) : self::ok( $text );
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
		return $bad ? self::fail( sprintf( /* translators: %s: list of authors */ __( 'Incomplete profile: %s.', 'espx-seo' ), implode( ', ', array_slice( $bad, 0, 5 ) ) ) ) : self::ok( __( 'Post authors have a biography and a position.', 'espx-seo' ) );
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
				$review[] = sprintf( /* translators: %s: page name */ __( 'The page “%s” was not recognized: enter its URL in Settings → Key pages.', 'espx-seo' ), $name );
			} elseif ( '' !== $down ) {
				$fail[] = $down;
			} elseif ( ! in_array( Support::path( $page['url'] ), $fact['links'], true ) ) {
				$fail[] = sprintf( /* translators: %s: page title */ __( 'The home page does not link to “%s”.', 'espx-seo' ), $page['title'] );
			}
		}
		if ( $fail || $review ) {
			$text = implode( ' ', array_merge( $fail, $review ) );
			return $fail ? self::fail( $text ) : self::review( $text );
		}
		return $fact['contact'] ? self::ok( __( 'The home page links to the trust pages and shows a contact.', 'espx-seo' ) ) : self::review( __( 'The links are there, but no phone or email is visible.', 'espx-seo' ) );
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
			return self::fail( __( 'There are no active payment methods.', 'espx-seo' ) );
		}
		return 1 === $ways || ! $guest ? self::review( trim( ( 1 === $ways ? __( 'There is only one payment method.', 'espx-seo' ) : '' ) . ' ' . ( $guest ? '' : __( 'It forces customers to create an account.', 'espx-seo' ) ) ) ) : self::ok( self::fmt( /* translators: %s: number of payment methods */ __( '%s payment methods and guest checkout.', 'espx-seo' ), $ways ) );
	}

	/**
	 * Número y actualidad de las reseñas.
	 *
	 * @return array
	 */
	private static function c_reviews(): array {
		if ( 'yes' !== get_option( 'woocommerce_enable_reviews' ) ) {
			return self::fail( __( 'Reviews are turned off in WooCommerce.', 'espx-seo' ) );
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
			return self::fail( __( 'The store has no reviews.', 'espx-seo' ) );
		}
		$text = self::fmt( /* translators: 1: total reviews, 2: recent reviews */ __( 'Reviews: %1$s in total, %2$s in the last 90 days.', 'espx-seo' ), $all, $last );
		return $last ? self::ok( $text ) : self::review( $text );
	}

	/**
	 * Teléfono y localidad visibles en la portada.
	 *
	 * @return array
	 */
	private static function c_nap(): array {
		if ( ! Options::get( 'org_city' ) || ! Options::get( 'org_phone' ) ) {
			return self::fail( __( 'The city or phone is missing in the settings: there is nothing to compare with.', 'espx-seo' ) );
		}
		$fact = self::page( 'home', $no );
		if ( $no ) {
			return $no;
		}
		$lost = array_keys(
			array_filter(
				array(
					__( 'phone', 'espx-seo' )        => ! $fact['phone'],
					__( 'town or city', 'espx-seo' ) => ! $fact['city'],
				)
			)
		);
		return $lost ? self::review( sprintf( /* translators: %s: list of missing data */ __( 'The home page is missing details you have declared: %s. You can show them with [espx_nap].', 'espx-seo' ), implode( ', ', $lost ) ) ) : self::review( __( 'The home page matches the settings. External profiles have to be compared by hand.', 'espx-seo' ) );
	}

	/**
	 * Perfiles oficiales declarados y enlazados.
	 *
	 * @return array
	 */
	private static function c_profiles(): array {
		$n = count( Options::lines( 'org_social' ) );
		if ( ! $n ) {
			return self::fail( __( 'You haven’t entered any official profile.', 'espx-seo' ) );
		}
		$fact = self::page( 'home', $no );
		if ( $no ) {
			return $no;
		}
		return $fact['social'] ? self::review( self::fmt( /* translators: 1: declared profiles, 2: profiles linked from the home page */ __( 'Profiles declared: %1$s; linked from the home page: %2$s. They still need to be checked externally.', 'espx-seo' ), $n, $fact['social'] ) ) : self::review( self::fmt( /* translators: %s: number of items */ _n( '%s profile declared, but the home page does not link to it.', '%s profiles declared, but the home page does not link to any of them.', $n, 'espx-seo' ), $n ) );
	}

	/**
	 * Acceso de los bots de buscadores y asistentes.
	 *
	 * @return array
	 */
	private static function c_ai_access(): array {
		$found = Access::summary();
		if ( ! $found['tested'] ) {
			return self::wait( __( 'No data yet: press “Test access” in Audit.', 'espx-seo' ) );
		}
		if ( $found['serious'] ) {
			return self::fail( sprintf( /* translators: %s: list of bots */ __( 'Without access: %s.', 'espx-seo' ), implode( ', ', $found['serious'] ) ) );
		}
		return $found['minor']
			? self::review( sprintf( /* translators: %s: list of bots */ __( 'They get in, but with limitations: %s.', 'espx-seo' ), implode( ', ', $found['minor'] ) ) )
			: self::ok( self::fmt( /* translators: %s: number of bots */ __( 'The %s bots tested can open the website.', 'espx-seo' ), $found['tested'] ) );
	}

	/**
	 * Avisos de cambios con IndexNow.
	 *
	 * @return array
	 */
	private static function c_indexnow(): array {
		list( $status, $text ) = Indexnow::status();
		return match ( $status ) {
			'ok'    => self::ok( $text ),
			'wait'  => self::wait( $text ),
			default => self::fail( $text ),
		};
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
		return self::review( $n ? self::fmt( /* translators: %s: number of items */ _n( '%s visit from assistants in 30 days. You have to ask them what they say about you.', '%s visits from assistants in 30 days. You have to ask them what they say about you.', $n, 'espx-seo' ), $n ) : __( 'No visits from assistants recorded in 30 days.', 'espx-seo' ) );
	}
}
