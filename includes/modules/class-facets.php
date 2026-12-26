<?php
/**
 * Navegación por facetas: decide qué combinaciones de filtros merecen existir para el buscador.
 *
 * @package EspxSeo
 */

namespace Espx\SEO\Modules;

use Espx\SEO\Languages;
use Espx\SEO\Options;
use Espx\SEO\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Navegación por facetas: decide qué combinaciones de filtros merecen existir para el buscador.
 *
 * Una URL filtrada es «estratégica» (tiene ficha propia en los ajustes y productos suficientes) o es «filtrada»
 * y recibe la política general. Los parámetros de orden y seguimiento desaparecen en el canonical.
 */
final class Facets {

	/**
	 * Clasificación de la petición actual.
	 *
	 * @var array|null
	 */
	private static ?array $state = null;
	/**
	 * Si ya se ha pintado el texto de la faceta.
	 *
	 * @var bool
	 */
	private static bool $intro = false;

	/**
	 * Conecta el módulo con WordPress.
	 */
	public static function register(): void {
		add_filter( 'woocommerce_layered_nav_term_html', array( self::class, 'nofollow' ), 30, 3 );
		add_filter( 'woocommerce_page_title', array( self::class, 'heading' ), 20 );
		add_filter( 'get_the_archive_title', array( self::class, 'heading' ), 20 );
		add_action( 'woocommerce_archive_description', array( self::class, 'intro' ), 5 );
		add_action( 'woocommerce_before_shop_loop', array( self::class, 'intro' ), 5 );
	}

	/**
	 * Parámetros de filtro presentes, ordenados: ?a=1&b=2 y ?b=2&a=1 son la misma página.
	 *
	 * @param array $query Consulta o parámetros.
	 * @return array
	 */
	private static function active( array $query ): array {
		$found = array();
		foreach ( $query as $name => $value ) {
			if ( is_array( $value ) || '' === (string) $value ) {
				continue;
			}
			foreach ( Options::lines( 'facet_params' ) as $param ) {
				$match = '*' === substr( $param, -1 ) ? 0 === strpos( $name, rtrim( $param, '*' ) ) : $name === $param;
				if ( $match ) {
					$values = explode( ',', strtolower( rawurldecode( (string) $value ) ) );
					sort( $values );
					$found[ strtolower( $name ) ] = implode( ',', $values );
					break;
				}
			}
		}
		// query_type_* solo indica el operador y no cambia nada con un único valor.
		foreach ( array_keys( $found ) as $name ) {
			if ( 0 === strpos( $name, 'query_type_' ) && false === strpos( $found[ 'filter_' . substr( $name, 11 ) ] ?? '', ',' ) ) {
				unset( $found[ $name ] );
			}
		}
		ksort( $found );
		return $found;
	}

	/**
	 * Clasifica la petición actual: limpia, filtrada o estratégica.
	 *
	 * @return array
	 */
	private static function state(): array {
		if ( null !== self::$state ) {
			return self::$state;
		}
		$none = array(
			'filtered' => false,
			'rule'     => null,
		);
		if ( is_admin() || ! did_action( 'wp' ) ) {
			return $none; // Aún no se conoce la petición: no se memoriza.
		}
		self::$state = $none;
		if ( is_singular() || is_404() ) {
			return self::$state;
		}
		$active = self::active( wp_unslash( $_GET ) ); // phpcs:ignore WordPress.Security.NonceVerification -- Solo lectura o comprobado en guard().
		if ( ! $active ) {
			return self::$state;
		}
		self::$state['filtered'] = true;
		$rule                    = self::find( self::base_path(), $active );
		if ( $rule && (int) $GLOBALS['wp_query']->found_posts >= (int) Options::get( 'facet_min' ) ) {
			self::$state = array(
				'filtered' => false,
				'rule'     => $rule,
			);
		}
		return self::$state;
	}

	/**
	 * Ruta actual sin la paginación.
	 *
	 * @return string
	 */
	private static function base_path(): string {
		return (string) preg_replace( '#/page/\d+$#', '', Support::current_path() );
	}

	/**
	 * Busca la regla que coincide con una ruta y sus filtros.
	 *
	 * @param string $path   Ruta normalizada.
	 * @param array  $active Filtros activos.
	 * @return array|null
	 */
	private static function find( string $path, array $active ): ?array {
		foreach ( self::rules() as $rule ) {
			if ( $rule['path'] === $path && $rule['active'] === $active ) {
				return $rule;
			}
		}
		return null;
	}

	/**
	 * Reglas configuradas, con su URL normalizada.
	 *
	 * @return array
	 */
	public static function rules(): array {
		static $rules = null;
		if ( null === $rules ) {
			$rules = array();
			foreach ( (array) Options::get( 'facets' ) as $row ) {
				$url = (string) ( $row['url'] ?? '' );
				parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query );
				$active = self::active( $query );
				$path   = Support::path( $url );
				if ( ! $active || '' === $path ) {
					continue;
				}
				$row['path']   = $path;
				$row['active'] = $active;
				$row['url']    = Languages::home( user_trailingslashit( $path ) ) . '?' . str_replace( '%2C', ',', http_build_query( $active ) );
				$rules[]       = $row;
			}
		}
		return $rules;
	}

	/**
	 * Reglas que hoy tienen productos suficientes: las únicas que se enlazan y entran en el sitemap.
	 *
	 * @return array
	 */
	public static function live(): array {
		return array_values( array_filter( self::rules(), static fn( $rule ) => self::count( $rule ) >= (int) Options::get( 'facet_min' ) ) );
	}

	/**
	 * Productos visibles de una faceta de atributos. Si la regla usa otro tipo de filtro no se puede contar aquí y se da por buena.
	 *
	 * @param array $rule Regla.
	 * @return int
	 */
	private static function count( array $rule ): int {
		$tax  = array( 'relation' => 'AND' );
		$slug = basename( $rule['path'] );
		foreach ( Support::taxonomies() as $taxonomy ) {
			$term = is_object_in_taxonomy( 'product', $taxonomy ) ? get_term_by( 'slug', $slug, $taxonomy ) : false;
			if ( $term && Support::path( (string) get_term_link( $term ) ) === $rule['path'] ) {
				$tax[] = array(
					'taxonomy' => $taxonomy,
					'terms'    => $term->term_id,
				);
				break;
			}
		}
		foreach ( $rule['active'] as $name => $value ) {
			if ( 0 === strpos( $name, 'query_type_' ) ) {
				continue;
			}
			$taxonomy = 'pa_' . substr( $name, 7 );
			if ( 0 !== strpos( $name, 'filter_' ) || ! taxonomy_exists( $taxonomy ) ) {
				return PHP_INT_MAX;
			}
			$any   = 'or' === ( $rule['active'][ 'query_type_' . substr( $name, 7 ) ] ?? 'and' );
			$tax[] = array(
				'taxonomy' => $taxonomy,
				'field'    => 'slug',
				'terms'    => explode( ',', $value ),
				'operator' => $any ? 'IN' : 'AND',
			);
		}
		$hidden = wc_get_product_visibility_term_ids()['exclude-from-catalog'] ?? 0;
		if ( $hidden ) {
			$tax[] = array(
				'taxonomy' => 'product_visibility',
				'field'    => 'term_taxonomy_id',
				'terms'    => array( $hidden ),
				'operator' => 'NOT IN',
			);
		}
		$query = new \WP_Query(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'fields'         => 'ids',
				'posts_per_page' => 1,
				'tax_query'      => $tax, // phpcs:ignore WordPress.DB.SlowDBQuery -- Consulta acotada y poco frecuente.
			)
		); // phpcs:ignore WordPress.DB.SlowDBQuery -- Consulta acotada y poco frecuente.
		return (int) $query->found_posts;
	}

	/**
	 * Faceta estratégica de la petición actual.
	 *
	 * @return array|null
	 */
	public static function matched(): ?array {
		return self::state()['rule'];
	}

	/**
	 * Indica si la petición lleva filtros sin valor SEO.
	 *
	 * @return bool
	 */
	public static function is_filtered(): bool {
		return self::state()['filtered'];
	}

	/**
	 * Página «limpia»: sin filtros y en la primera página. Solo ahí se muestran los módulos de categoría.
	 *
	 * @return bool
	 */
	public static function is_clean(): bool {
		return ! self::is_filtered() && ! self::matched() && ! is_paged() && ! is_search();
	}

	/**
	 * Sustituye el encabezado en una faceta estratégica.
	 *
	 * @param string $title Título.
	 * @return string
	 */
	public static function heading( string $title ): string {
		$rule = self::matched();
		if ( ! $rule || '' === $rule['h1'] || ( doing_filter( 'get_the_archive_title' ) && ! in_the_loop() && ! is_main_query() ) ) {
			return $title;
		}
		return esc_html( $rule['h1'] );
	}

	/**
	 * Pinta el texto propio de la faceta.
	 */
	public static function intro(): void {
		$rule = self::matched();
		if ( ! self::$intro && $rule && '' !== $rule['intro'] && ! is_paged() ) {
			self::$intro = true;
			echo '<div class="espx-intro alignwide">' . wp_kses_post( wpautop( $rule['intro'] ) ) . '</div>';
			remove_action( 'woocommerce_archive_description', 'woocommerce_taxonomy_archive_description', 10 );
		}
	}

	/**
	 * Aplica nofollow solo en filtros sin valor; los enlaces a facetas estratégicas quedan limpios.
	 *
	 * @param string $html Código HTML.
	 * @param mixed  $term Categoría o etiqueta.
	 * @param mixed  $link Enlace del panel.
	 * @return string
	 */
	public static function nofollow( string $html, mixed $term = null, mixed $link = '' ): string {
		if ( ! is_string( $link ) || '' === $link ) {
			return $html;
		}
		parse_str( (string) wp_parse_url( html_entity_decode( $link ), PHP_URL_QUERY ), $query );
		$strategic = (bool) self::find( Support::path( $link ), self::active( $query ) );
		if ( $strategic ) {
			return str_replace( array( ' rel="nofollow"', " rel='nofollow'" ), '', $html );
		}
		if ( Options::on( 'facet_nofollow' ) && false === stripos( $html, 'nofollow' ) ) {
			return str_replace( '<a ', '<a rel="nofollow" ', $html );
		}
		return $html;
	}
}
