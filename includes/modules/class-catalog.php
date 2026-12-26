<?php
/**
 * Protocolo de stock: agotado temporal, descatalogado con alternativas y 301 diferido, o 410.
 *
 * @package EspxSeo
 */

namespace Espx\SEO\Modules;

use Espx\SEO\Options;
use Espx\SEO\Support;

defined( 'ABSPATH' ) || exit;

/** Protocolo de stock: agotado temporal, descatalogado con alternativas y 301 diferido, o 410. */
final class Catalog {

	/**
	 * Conecta el módulo con WordPress.
	 */
	public static function register(): void {
		add_filter( 'query_loop_block_query_vars', array( self::class, 'loop' ), 20 );
		add_filter( 'posts_clauses', array( self::class, 'listing' ), 2000, 2 );
		add_filter( 'woocommerce_product_is_visible', array( self::class, 'visible' ), 20, 2 );
		add_action( 'template_redirect', array( self::class, 'lifecycle' ), 2 );
		add_filter( 'woocommerce_is_purchasable', array( self::class, 'purchasable' ), 20, 2 );
		add_filter( 'woocommerce_variation_is_purchasable', array( self::class, 'purchasable' ), 20, 2 );
		add_action( 'woocommerce_single_product_summary', array( self::class, 'notice' ), 29 );
		add_action( 'woocommerce_after_single_product_summary', array( self::class, 'alternatives' ), 4 );
		add_shortcode( 'espx_alternatives', array( self::class, 'alternatives_html' ) );
	}

	/**
	 * Marca los listados de productos hechos con bloques, que no pasan por la comprobación de visibilidad de WooCommerce.
	 *
	 * @param array $query Consulta o parámetros.
	 * @return array
	 */
	public static function loop( array $query ): array {
		if ( array( 'product' ) === (array) ( $query['post_type'] ?? '' ) ) {
			$query['espx_loop'] = true;
		}
		return $query;
	}

	/**
	 * Lo retirado desaparece de los listados; lo agotado y lo descatalogado van al final, sin alterar el orden elegido.
	 *
	 * @param array     $clauses Partes de la consulta SQL.
	 * @param \WP_Query $query   Consulta o parámetros.
	 * @return array
	 */
	public static function listing( array $clauses, \WP_Query $query ): array {
		global $wpdb;
		$loop = (bool) $query->get( 'espx_loop' );
		if ( ! $loop && ( is_admin() || ! $query->is_main_query() || ! ( $query->is_post_type_archive( 'product' ) || $query->is_tax( get_object_taxonomies( 'product' ) ) ) ) ) {
			return $clauses;
		}
		$clauses['join']  .= " LEFT JOIN {$wpdb->postmeta} espx_life ON ({$wpdb->posts}.ID = espx_life.post_id AND espx_life.meta_key = '_espx_life') ";
		$clauses['where'] .= " AND (espx_life.meta_value IS NULL OR espx_life.meta_value <> 'gone') ";
		if ( ! $loop && Options::on( 'stock_last' ) ) {
			$clauses['join']   .= " LEFT JOIN {$wpdb->prefix}wc_product_meta_lookup espx_stock ON {$wpdb->posts}.ID = espx_stock.product_id ";
			$clauses['orderby'] = "(COALESCE(espx_stock.stock_status, '') = 'outofstock' OR COALESCE(espx_life.meta_value, '') = 'discontinued') ASC" . ( $clauses['orderby'] ? ', ' . $clauses['orderby'] : '' );
		}
		return $clauses;
	}

	/**
	 * Oculta los productos retirados.
	 *
	 * @param bool $visible Si el producto es visible.
	 * @param int  $id      Identificador.
	 * @return bool
	 */
	public static function visible( bool $visible, int $id ): bool {
		return $visible && 'gone' !== self::life( $id );
	}

	/**
	 * Situación del producto en su ciclo de vida.
	 *
	 * @param int $id Identificador.
	 * @return string
	 */
	private static function life( int $id ): string {
		return (string) Support::meta( 'post', $id, 'life' );
	}

	/**
	 * Fecha a partir de la que un descatalogado redirige. Cuenta desde que se marcó como tal.
	 *
	 * @param int $id Identificador.
	 * @return string
	 */
	public static function redirect_date( int $id ): string {
		$days  = (int) Options::get( 'retire_days' );
		$since = (int) get_post_meta( $id, '_espx_life_since', true );
		return $days > 0 && $since ? wp_date( 'Y-m-d', $since + $days * DAY_IN_SECONDS ) : '';
	}

	/**
	 * Aplica el 410 o la redirección del producto.
	 */
	public static function lifecycle(): void {
		if ( ! is_singular( 'product' ) || is_preview() || current_user_can( 'edit_posts' ) ) {
			return; // Quien edita siempre puede ver la ficha.
		}
		$id   = get_queried_object_id();
		$life = self::life( $id );
		if ( 'gone' === $life ) {
			Redirects::gone();
			return;
		}
		$date = 'discontinued' === $life ? self::redirect_date( $id ) : '';
		if ( '' === $date || wp_date( 'Y-m-d' ) < $date ) {
			return;
		}
		$target = (string) Support::meta( 'post', $id, 'redirect_to' );
		if ( ! $target ) {
			$term   = Breadcrumbs::main_term( $id, 'product_cat' );
			$target = $term ? (string) get_term_link( $term ) : (string) wc_get_page_permalink( 'shop' );
		}
		if ( Support::path( $target ) !== Support::current_path() ) {
			wp_redirect( $target, 301, 'Espx SEO' ); // phpcs:ignore WordPress.Security.SafeRedirect -- Destino definido por un administrador.
			exit;
		}
	}

	/**
	 * Impide comprar lo descatalogado o retirado.
	 *
	 * @param bool        $can     Si se puede comprar.
	 * @param \WC_Product $product Producto.
	 * @return bool
	 */
	public static function purchasable( bool $can, \WC_Product $product ): bool {
		return $can && ! in_array( self::life( Support::either( $product->get_parent_id(), $product->get_id() ) ), array( 'discontinued', 'gone' ), true );
	}

	/**
	 * Aviso de reposición o retirada en la ficha.
	 */
	public static function notice(): void {
		global $product;
		if ( ! $product instanceof \WC_Product || ! Options::on( 'stock_notice' ) ) {
			return;
		}
		$text = '';
		$life = self::life( $product->get_id() );
		if ( 'discontinued' === $life ) {
			$text = __( 'This product is no longer made or sold. You will find available alternatives below.', 'espx-seo' );
		} elseif ( ! $product->is_in_stock() ) {
			$date = (string) Support::meta( 'post', $product->get_id(), 'restock_date' );
			if ( $date && $date >= wp_date( 'Y-m-d' ) ) {
				/* translators: %s: date */
				$text = sprintf( __( 'Temporarily out of stock. Expected back: %s.', 'espx-seo' ), wp_date( get_option( 'date_format' ), strtotime( $date . ' 12:00' ) ) );
			} elseif ( 'restock' === $life ) {
				$text = __( 'Temporarily out of stock. It will be available again.', 'espx-seo' );
			}
		}
		if ( '' !== $text ) {
			Content::styles();
			echo '<p class="espx-stock-notice">' . esc_html( $text ) . '</p>';
		}
	}

	/**
	 * Pinta las alternativas disponibles.
	 */
	public static function alternatives(): void {
		echo Support::placed( 'espx_alternatives' ) ? '' : self::alternatives_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- Escapado en Content::cards().
	}

	/**
	 * Alternativas disponibles en HTML.
	 *
	 * @return string
	 */
	public static function alternatives_html(): string {
		$product = wc_get_product( get_the_ID() );
		$limit   = (int) Options::get( 'stock_alt' );
		if ( ! $product || $limit < 1 || ( $product->is_in_stock() && 'discontinued' !== self::life( $product->get_id() ) ) ) {
			return '';
		}
		$ids = Support::product_ids( (string) Support::meta( 'post', $product->get_id(), 'alternatives' ) );
		if ( ! $ids ) {
			// Empieza por su categoría y, si no llega, sube a las superiores.
			$term = Breadcrumbs::main_term( $product->get_id(), 'product_cat' );
			$cats = $term ? array_merge( array( $term->term_id ), get_ancestors( $term->term_id, 'product_cat', 'taxonomy' ) ) : array();
			foreach ( $cats as $cat ) {
				if ( count( $ids ) < $limit ) {
					$ids = array_merge( $ids, Content::pick( $cat, 'popularity', $limit - count( $ids ), array_merge( $ids, array( $product->get_id() ) ) ) );
				}
			}
		}
		$cards = Content::cards( array_slice( $ids, 0, $limit ) );
		if ( '' === $cards ) {
			return '';
		}
		Content::styles();
		return '<section class="espx-block espx-alternatives alignwide"><h2>' . esc_html__( 'Available alternatives', 'espx-seo' ) . '</h2>' . $cards . '</section>';
	}
}
