<?php
/**
 * Migas de pan: un único rastro para lo visible y para el marcado.
 *
 * @package EspxSeo
 */

namespace Espx\SEO\Modules;

use Espx\SEO\Languages;
use Espx\SEO\Options;
use Espx\SEO\Support;

defined( 'ABSPATH' ) || exit;

/** Migas de pan: un único rastro para lo visible y para el marcado. */
final class Breadcrumbs {

	/**
	 * Conecta el módulo con WordPress.
	 */
	public static function register(): void {
		add_shortcode( 'espx_breadcrumbs', array( self::class, 'html' ) );
		add_filter( 'post_link_category', array( self::class, 'link' ), 20, 3 );
		add_filter( 'wc_product_post_type_link_product_cat', array( self::class, 'link' ), 20, 3 );
		add_filter( 'woocommerce_breadcrumb_main_term', array( self::class, 'store' ), 20 );
		add_filter( 'block_core_breadcrumbs_post_type_settings', array( self::class, 'core' ), 20, 3 );
		if ( Options::on( 'crumbs_auto' ) ) {
			add_filter( 'the_content', array( self::class, 'prepend' ), 5 );
		}
	}

	/**
	 * Lista de array( nombre, url ). El último elemento es la página actual.
	 *
	 * @return array
	 */
	public static function trail(): array {
		if ( is_front_page() || is_404() || is_search() ) {
			return array();
		}
		$trail             = array( array( Support::either( Options::t( 'crumbs_home' ), get_bloginfo( 'name' ) ), home_url( '/' ) ) );
		list( $kind, $id ) = Support::current();

		if ( 'post' === $kind && $id ) {
			$post = get_post( $id );
			$tax  = 'product' === $post->post_type ? 'product_cat' : ( 'post' === $post->post_type ? 'category' : '' );
			if ( 'post' === $post->post_type && get_option( 'page_for_posts' ) ) {
				$blog    = Languages::post_in( (int) get_option( 'page_for_posts' ) );
				$trail[] = array( get_the_title( $blog ), get_permalink( $blog ) );
			}
			$term = $tax ? self::main_term( $id, $tax ) : null;
			if ( $term ) {
				$trail = array_merge( $trail, self::ancestors( $term ), array( array( $term->name, get_term_link( $term ) ) ) );
			}
			foreach ( array_reverse( get_post_ancestors( $post ) ) as $parent ) {
				$trail[] = array( get_the_title( $parent ), get_permalink( $parent ) );
			}
			$trail[] = array( get_the_title( $post ), get_permalink( $post ) );
		} elseif ( 'term' === $kind ) {
			$term  = get_term( $id );
			$trail = array_merge( $trail, self::ancestors( $term ), array( array( $term->name, get_term_link( $term ) ) ) );
			$facet = Facets::matched();
			if ( $facet ) {
				$trail[] = array( $facet['h1'] ? $facet['h1'] : $facet['title'], $facet['url'] );
			}
		} elseif ( 'user' === $kind ) {
			$trail[] = array( get_the_author_meta( 'display_name', $id ), get_author_posts_url( $id ) );
		} else {
			$trail[] = array( wp_strip_all_tags( get_the_archive_title() ), '' );
		}
		return (array) apply_filters( 'espx_seo_breadcrumbs', $trail );
	}

	/**
	 * Categoría principal elegida en la ficha, si el contenido sigue en ella.
	 *
	 * @param int    $id       Identificador.
	 * @param string $taxonomy Taxonomía.
	 * @return \WP_Term|null
	 */
	public static function chosen( int $id, string $taxonomy ): ?\WP_Term {
		$term  = (int) Support::meta( 'post', $id, 'main_cat' );
		$terms = $term ? get_the_terms( $id, $taxonomy ) : array();
		foreach ( is_array( $terms ) ? $terms : array() as $one ) {
			if ( $one->term_id === $term ) {
				return $one;
			}
		}
		return null;
	}

	/**
	 * Usa la categoría elegida en los enlaces permanentes que la incluyen.
	 *
	 * @param mixed $term  Categoría que usaría WordPress o WooCommerce.
	 * @param mixed $terms Categorías del contenido.
	 * @param mixed $post  Contenido.
	 * @return mixed
	 */
	public static function link( mixed $term, mixed $terms, mixed $post ): mixed {
		$post = get_post( $post );
		return $post ? Support::either( self::chosen( $post->ID, 'product' === $post->post_type ? 'product_cat' : 'category' ), $term ) : $term;
	}

	/**
	 * Usa la categoría elegida en las migas de WooCommerce, que no indican el producto.
	 *
	 * @param mixed $term Categoría que usaría WooCommerce.
	 * @return mixed
	 */
	public static function store( mixed $term ): mixed {
		return is_singular( 'product' ) ? Support::either( self::chosen( get_queried_object_id(), 'product_cat' ), $term ) : $term;
	}

	/**
	 * Usa la categoría elegida en el bloque Migas de WordPress.
	 *
	 * @param mixed $settings Ajustes del bloque.
	 * @param mixed $type     Tipo de contenido.
	 * @param mixed $id       Identificador.
	 * @return mixed
	 */
	public static function core( mixed $settings, mixed $type, mixed $id ): mixed {
		$term = 'post' === $type ? self::chosen( (int) $id, 'category' ) : null;
		return $term ? array_merge(
			(array) $settings,
			array(
				'taxonomy' => 'category',
				'term'     => $term->slug,
			)
		) : $settings;
	}

	/**
	 * Categoría principal: la elegida en la ficha, la más profunda, o la que marque el filtro del tema.
	 *
	 * @param int    $id       Identificador.
	 * @param string $taxonomy Taxonomía.
	 * @return \WP_Term|null
	 */
	public static function main_term( int $id, string $taxonomy ): ?\WP_Term {
		$terms = get_the_terms( $id, $taxonomy );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return null;
		}
		usort( $terms, static fn( $a, $b ) => count( get_ancestors( $b->term_id, $taxonomy, 'taxonomy' ) ) <=> count( get_ancestors( $a->term_id, $taxonomy, 'taxonomy' ) ) );
		return apply_filters( 'espx_seo_main_term', Support::either( self::chosen( $id, $taxonomy ), $terms[0] ), $terms, $id );
	}

	/**
	 * Categorías superiores, de la más general a la más cercana.
	 *
	 * @param \WP_Term $term Categoría o etiqueta.
	 * @return array
	 */
	private static function ancestors( \WP_Term $term ): array {
		$out = array();
		foreach ( array_reverse( get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' ) ) as $id ) {
			$parent = get_term( $id );
			$out[]  = array( $parent->name, get_term_link( $parent ) );
		}
		return $out;
	}

	/**
	 * Migas de pan en HTML.
	 *
	 * @return string
	 */
	public static function html(): string {
		$trail = self::trail();
		if ( count( $trail ) < 2 ) {
			return '';
		}
		Content::styles();
		$items = '';
		$last  = count( $trail ) - 1;
		foreach ( $trail as $i => $crumb ) {
			$name   = esc_html( wp_strip_all_tags( $crumb[0] ) );
			$items .= $i === $last ? '<li aria-current="page">' . $name . '</li>' : '<li><a href="' . esc_url( $crumb[1] ) . '">' . $name . '</a></li>';
		}
		return '<nav class="espx-breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumbs', 'espx-seo' ) . '"><ol>' . $items . '</ol></nav>';
	}

	/**
	 * Añade las migas antes del contenido.
	 *
	 * @param string $content Contenido de la entrada.
	 * @return string
	 */
	public static function prepend( string $content ): string {
		return is_singular( array( 'post', 'page' ) ) && ! is_front_page() && Support::in_main() && ! Support::placed( 'espx_breadcrumbs' ) ? self::html() . $content : $content;
	}

	/**
	 * Migas de pan como BreadcrumbList.
	 *
	 * @return array
	 */
	public static function schema(): array {
		$items = array();
		foreach ( self::trail() as $i => $crumb ) {
			$items[] = Support::clean(
				array(
					'@type'    => 'ListItem',
					'position' => $i + 1,
					'name'     => html_entity_decode( wp_strip_all_tags( $crumb[0] ), ENT_QUOTES, 'UTF-8' ),
					'item'     => is_string( $crumb[1] ) ? $crumb[1] : '',
				)
			);
		}
		return count( $items ) > 1 ? array(
			'@type'           => 'BreadcrumbList',
			'itemListElement' => $items,
		) : array();
	}
}
