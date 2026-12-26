<?php
/**
 * Depura el sitemap nativo (/wp-sitemap.xml): solo URL canónicas, indexables y con respuesta 200.
 *
 * @package EspxSeo
 */

namespace Espx\SEO\Modules;

use Espx\SEO\Options;
use Espx\SEO\Plugin;

defined( 'ABSPATH' ) || exit;

/** Depura el sitemap nativo (/wp-sitemap.xml): solo URL canónicas, indexables y con respuesta 200. */
final class Sitemap {

	/**
	 * Conecta el módulo con WordPress.
	 */
	public static function register(): void {
		if ( ! Options::on( 'sitemap_on' ) ) {
			return;
		}
		add_filter( 'wp_sitemaps_add_provider', static fn( $provider, $name ) => 'users' === $name ? false : $provider, 10, 2 );
		add_filter( 'wp_sitemaps_post_types', array( self::class, 'exclude_types' ) );
		add_filter( 'wp_sitemaps_taxonomies', array( self::class, 'exclude_types' ) );
		add_filter( 'wp_sitemaps_posts_query_args', array( self::class, 'posts' ), 20, 2 );
		add_filter( 'wp_sitemaps_taxonomies_query_args', array( self::class, 'terms' ), 20, 2 );
		add_filter( 'wp_sitemaps_posts_entry', array( self::class, 'lastmod' ), 10, 2 );
		add_action( 'init', array( self::class, 'facets' ), 20 );
	}

	/**
	 * Quita los tipos y taxonomías excluidos.
	 *
	 * @param array $types Tipos.
	 * @return array
	 */
	public static function exclude_types( array $types ): array {
		return array_diff_key( $types, array_flip( array_merge( (array) Options::get( 'sitemap_exclude' ), array( 'elementor_library', 'e-landing-page', 'e-floating-buttons' ) ) ) );
	}

	/**
	 * Condiciones que comparte cualquier contenido o término: sin noindex y sin canonical a otra URL.
	 *
	 * @return array
	 */
	private static function indexable(): array {
		return array(
			'relation' => 'AND',
			array(
				'relation' => 'OR',
				array(
					'key'     => '_espx_robots',
					'compare' => 'NOT EXISTS',
				),
				array(
					'key'     => '_espx_robots',
					'value'   => 'noindex',
					'compare' => '!=',
				),
			),
			array(
				'relation' => 'OR',
				array(
					'key'     => '_espx_canonical',
					'compare' => 'NOT EXISTS',
				),
				array(
					'key'   => '_espx_canonical',
					'value' => '',
				),
			),
		);
	}

	/**
	 * Limita los contenidos del sitemap a los indexables.
	 *
	 * @param array  $args      Argumentos de la consulta.
	 * @param string $post_type Tipo de contenido.
	 * @return array
	 */
	public static function posts( array $args, string $post_type ): array {
		$meta = self::indexable();
		if ( 'page' === $post_type ) {
			$args['post__not_in'] = array_merge( (array) ( $args['post__not_in'] ?? array() ), array_map( 'intval', (array) Options::get( 'noindex_pages' ) ) );
		}
		if ( 'product' === $post_type && Plugin::woo() ) {
			$hidden = wc_get_product_visibility_term_ids()['exclude-from-catalog'] ?? 0;
			if ( $hidden ) {
				$args['tax_query'][] = array(
					'taxonomy' => 'product_visibility',
					'field'    => 'term_taxonomy_id',
					'terms'    => array( $hidden ),
					'operator' => 'NOT IN',
				); // phpcs:ignore WordPress.DB.SlowDBQuery -- Consulta acotada y poco frecuente.
			}
			// Lo agotado temporalmente se queda; lo descatalogado o retirado sale.
			$meta[] = array(
				'relation' => 'OR',
				array(
					'key'     => '_espx_life',
					'compare' => 'NOT EXISTS',
				),
				array(
					'key'     => '_espx_life',
					'value'   => array( 'discontinued', 'gone' ),
					'compare' => 'NOT IN',
				),
			);
		}
		$args['has_password'] = false;
		$args['meta_query']   = empty( $args['meta_query'] ) ? $meta : array( // phpcs:ignore WordPress.DB.SlowDBQuery -- Consulta acotada y poco frecuente.
			'relation' => 'AND',
			$args['meta_query'],
			$meta,
		); // phpcs:ignore WordPress.DB.SlowDBQuery -- Consulta acotada y poco frecuente.
		return $args;
	}

	/**
	 * Limita las categorías del sitemap a las indexables.
	 *
	 * @param array  $args     Argumentos de la consulta.
	 * @param string $taxonomy Taxonomía.
	 * @return array
	 */
	public static function terms( array $args, string $taxonomy ): array {
		$args['meta_query'] = empty( $args['meta_query'] ) ? self::indexable() : array( // phpcs:ignore WordPress.DB.SlowDBQuery -- Consulta acotada y poco frecuente.
			'relation' => 'AND',
			$args['meta_query'],
			self::indexable(),
		); // phpcs:ignore WordPress.DB.SlowDBQuery -- Consulta acotada y poco frecuente.
		$args['hide_empty'] = true;
		$skip               = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => true,
				'number'     => 2000,
			)
		);
		$exclude            = array();
		foreach ( is_array( $skip ) ? $skip : array() as $term ) {
			if ( '' !== Meta::term_noindex( $term ) ) {
				$exclude[] = $term->term_id;
			}
		}
		if ( $exclude ) {
			$args['exclude'] = array_merge( wp_parse_id_list( $args['exclude'] ?? array() ), $exclude );
		}
		return $args;
	}

	/**
	 * Añade la fecha de modificación si falta.
	 *
	 * @param array    $entry Entrada del sitemap.
	 * @param \WP_Post $post  Contenido.
	 * @return array
	 */
	public static function lastmod( array $entry, \WP_Post $post ): array {
		if ( empty( $entry['lastmod'] ) ) {
			$entry['lastmod'] = get_post_modified_time( DATE_W3C, true, $post );
		}
		return $entry;
	}

	/**
	 * Registra el sitemap de facetas.
	 */
	public static function facets(): void {
		if ( Plugin::woo() && Facets::rules() && function_exists( 'wp_register_sitemap_provider' ) ) {
			wp_register_sitemap_provider( 'facetas', new Facet_Sitemap() );
		}
	}
}
