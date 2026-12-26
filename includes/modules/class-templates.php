<?php
/**
 * Resuelve las plantillas de títulos y descripciones.
 *
 * @package EspxSeo
 */

namespace Espx\SEO\Modules;

use Espx\SEO\Options;
use Espx\SEO\Plugin;
use Espx\SEO\Support;

defined( 'ABSPATH' ) || exit;

/** Resuelve las plantillas de títulos y descripciones. */
final class Templates {

	/**
	 * Sustituye las variables de una plantilla.
	 *
	 * @param string $template Plantilla.
	 * @param array  $target   Clase e identificador del objeto: array( 'post', 12 ).
	 * @param array  $drop     Variables que se omiten.
	 * @return string
	 */
	public static function render( string $template, array $target, array $drop = array() ): string {
		if ( false === strpos( $template, '%' ) ) {
			return trim( $template );
		}
		$vars = null;
		$get  = static function ( string $name ) use ( &$vars, $target, $drop ): string {
			$vars = $vars ?? self::vars( $target );
			if ( in_array( $name, $drop, true ) || ! isset( $vars[ $name ] ) ) {
				return '';
			}
			return trim( (string) ( is_callable( $vars[ $name ] ) ? $vars[ $name ]() : $vars[ $name ] ) );
		};
		$fill = static fn( string $text ): string => preg_replace_callback( '/%([a-z_]+)%/', static fn( $m ) => $get( $m[1] ), $text );

		// Los segmentos entre corchetes desaparecen si alguna de sus variables está vacía.
		$out = preg_replace_callback(
			'/\[([^\[\]]*%[a-z_]+%[^\[\]]*)\]/u',
			static function ( $m ) use ( $get, $fill ): string {
				preg_match_all( '/%([a-z_]+)%/', $m[1], $names );
				foreach ( $names[1] as $name ) {
					if ( 'sep' !== $name && '' === $get( $name ) ) {
						return '';
					}
				}
				return $fill( $m[1] );
			},
			$template
		);
		$out = preg_replace( '/\s+/u', ' ', $fill( $out ) );
		$sep = preg_quote( (string) Options::get( 'sep' ), '/' );
		$out = preg_replace( "/(\s*(?:$sep|–))+\s*((?:$sep|–)\s*)/u", ' $2', $out );
		$out = preg_replace( '/\.{2}(?!\.)/', '.', $out );
		return trim( $out, " \t|–-·" );
	}

	/**
	 * Título que respeta los 60 caracteres: primero cae el beneficio y luego la marca.
	 *
	 * @param string $template Plantilla.
	 * @param array  $target   Objeto o destino.
	 * @return string
	 */
	public static function title( string $template, array $target ): string {
		$title = self::render( $template, $target );
		if ( ! Options::on( 'autofit' ) || mb_strlen( $title ) <= 60 ) {
			return $title;
		}
		foreach ( array( array( 'benefit' ), array( 'benefit', 'sitename' ) ) as $drop ) {
			$short = self::render( $template, $target, $drop );
			if ( '' !== $short && mb_strlen( $short ) <= 60 ) {
				return $short;
			}
		}
		return Support::either( self::render( $template, $target, array( 'benefit', 'sitename' ) ), $title );
	}

	/**
	 * Variables disponibles para un objeto.
	 *
	 * @param array $target Objeto o destino.
	 * @return array
	 */
	private static function vars( array $target ): array {
		list( $kind, $id ) = $target;

		$vars = array(
			'sitename' => html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ),
			'sep'      => (string) Options::get( 'sep' ),
			'benefit'  => static fn() => rtrim( Options::t( 'benefit' ), '. ' ),
			'year'     => wp_date( 'Y' ),
			'month'    => wp_date( 'F' ),
		);

		if ( 'post' === $kind && $id ) {
			$post             = get_post( $id );
			$vars['title']    = html_entity_decode( wp_strip_all_tags( get_the_title( $id ) ), ENT_QUOTES, 'UTF-8' );
			$vars['term']     = $vars['title'];
			$vars['excerpt']  = static fn() => $post ? self::excerpt( $post ) : '';
			$vars['category'] = static function () use ( $id ): string {
				$taxonomy = 'product' === get_post_type( $id ) ? 'product_cat' : 'category';
				$terms    = get_the_terms( $id, $taxonomy );
				$chosen   = Breadcrumbs::chosen( $id, $taxonomy );
				if ( $chosen ) {
					return html_entity_decode( $chosen->name, ENT_QUOTES, 'UTF-8' );
				}
				return $terms && ! is_wp_error( $terms ) ? html_entity_decode( $terms[0]->name, ENT_QUOTES, 'UTF-8' ) : '';
			};
			if ( $post && 'product' === $post->post_type && Plugin::woo() ) {
				$product       = wc_get_product( $id );
				$vars['brand'] = static function () use ( $product, $vars ): string {
					$brand = $product ? Support::brand( $product ) : '';
					return '' !== $brand && false === mb_stripos( $vars['title'], $brand ) ? $brand : '';
				};
				$vars['price'] = static fn() => $product && '' !== $product->get_price()
					? trim( html_entity_decode( wp_strip_all_tags( wc_price( wc_get_price_to_display( $product ) ) ), ENT_QUOTES, 'UTF-8' ) )
					: '';
			}
		} elseif ( 'term' === $kind && $id ) {
			$term = get_term( $id );
			if ( $term && ! is_wp_error( $term ) ) {
				$vars['term']  = html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' );
				$vars['title'] = $vars['term'];
				// WooCommerce guarda aparte el recuento con subcategorías.
				$count           = 'product_cat' === $term->taxonomy ? (int) get_term_meta( $id, 'product_count_product_cat', true ) : 0;
				$count           = $count ? $count : (int) $term->count;
				$vars['count']   = $count > 1 ? (string) $count : '';
				$vars['excerpt'] = static fn() => Support::cut( Support::plain( $term->description ? $term->description : (string) Support::meta( 'term', $id, 'intro' ) ), 155 );
				$vars['brands']  = static fn() => 'product_cat' === $term->taxonomy ? self::brands( $term ) : '';
			}
		} elseif ( 'user' === $kind && $id ) {
			$vars['title']   = get_the_author_meta( 'display_name', $id );
			$vars['term']    = $vars['title'];
			$vars['excerpt'] = Support::cut( Support::plain( (string) get_the_author_meta( 'description', $id ) ), 155 );
		}
		return (array) apply_filters( 'espx_seo_variables', $vars, $target );
	}

	/**
	 * Extracto de un contenido para la meta descripción.
	 *
	 * @param \WP_Post $post Contenido.
	 * @return string
	 */
	public static function excerpt( \WP_Post $post ): string {
		if ( post_password_required( $post ) ) {
			return '';
		}
		$text = Support::plain( $post->post_excerpt );
		if ( mb_strlen( $text ) < 50 ) {
			$text = trim( $text . ' ' . Support::plain( (string) Support::meta( 'post', $post->ID, 'what' ) ) . ' ' . Support::plain( (string) preg_replace( array( '/<h([1-6])\b.*?<\/h\1>/is', '/<span[^>]*\bdata-nosnippet\b.*?<\/span>/is' ), ' ', Support::expand( $post->post_content, array_merge( Support::SILENT, array( 'nosnippet' ) ) ) ) ) );
		}
		return Support::cut( $text, 155 );
	}

	/**
	 * Las tres marcas con más productos de la categoría.
	 *
	 * @param \WP_Term $term Categoría o etiqueta.
	 * @return string
	 */
	private static function brands( \WP_Term $term ): string {
		if ( ! taxonomy_exists( 'product_brand' ) ) {
			return '';
		}
		$key  = 'espx_brands_' . $term->term_id;
		$text = get_transient( $key );
		if ( false === $text ) {
			$ids   = get_posts(
				array(
					'post_type'      => 'product',
					'fields'         => 'ids',
					'posts_per_page' => 200, // phpcs:ignore WordPress.WP.PostsPerPage -- Límite intencionado.
					'no_found_rows'  => true,
					'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery -- Consulta acotada y poco frecuente.
						array(
							'taxonomy' => 'product_cat',
							'terms'    => $term->term_id,
						),
					),
				)
			); // phpcs:ignore WordPress.DB.SlowDBQuery -- Consulta acotada y poco frecuente.
			$count = array();
			foreach ( $ids ? (array) wp_get_object_terms( $ids, 'product_brand', array( 'fields' => 'all_with_object_id' ) ) : array() as $brand ) {
				if ( $brand instanceof \WP_Term ) {
					$count[ $brand->name ] = ( $count[ $brand->name ] ?? 0 ) + 1;
				}
			}
			arsort( $count );
			$text = implode( ', ', array_slice( array_map( static fn( $n ) => html_entity_decode( (string) $n, ENT_QUOTES, 'UTF-8' ), array_keys( $count ) ), 0, 3 ) );
			set_transient( $key, $text, DAY_IN_SECONDS );
		}
		return (string) $text;
	}
}
