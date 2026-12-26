<?php
/**
 * Feed XML para Google Merchant Center: /feed/espx-productos/. Mismos datos que la ficha y el marcado.
 *
 * @package EspxSeo
 */

namespace Espx\SEO\Modules;

use Espx\SEO\Options;
use Espx\SEO\Support;

defined( 'ABSPATH' ) || exit;

/** Feed XML para Google Merchant Center: /feed/espx-productos/. Mismos datos que la ficha y el marcado. */
final class Feed {

	public const SLUG = 'espx-productos';

	/**
	 * Conecta el módulo con WordPress.
	 */
	public static function register(): void {
		if ( ! Options::on( 'feed_on' ) ) {
			return;
		}
		add_action( 'init', static fn() => add_feed( self::SLUG, array( self::class, 'output' ) ) );
		add_filter( 'feed_content_type', static fn( $type, $feed ) => self::SLUG === $feed ? 'application/xml' : $type, 10, 2 );
	}

	/**
	 * Dirección del feed.
	 *
	 * @return string
	 */
	public static function url(): string {
		return get_feed_link( self::SLUG );
	}

	/**
	 * Sirve el feed desde la caché o lo genera.
	 */
	public static function output(): void {
		header( 'Content-Type: application/xml; charset=UTF-8' );
		header( 'X-Robots-Tag: noindex' );
		$dir  = trailingslashit( wp_upload_dir()['basedir'] ) . 'espx-seo';
		$file = $dir . '/feed-' . substr( wp_hash( get_locale() . home_url() . get_woocommerce_currency() ), 0, 16 ) . '.xml';
		$ttl  = max( 5, (int) Options::get( 'feed_minutes' ) ) * MINUTE_IN_SECONDS;
		if ( ! is_readable( $file ) || filemtime( $file ) < time() - $ttl ) {
			wp_mkdir_p( $dir );
			$temp = $file . '.' . wp_generate_password( 6, false ) . '.tmp';
			$out  = fopen( $temp, 'wb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- Escritura directa de un flujo propio.
			if ( $out ) {
				self::write( $out );
				fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- Escritura directa de un flujo propio.
				rename( $temp, $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- Escritura directa de un flujo propio.
			}
		}
		if ( is_readable( $file ) ) {
			readfile( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- Escritura directa de un flujo propio.
			return;
		}
		$out = fopen( 'php://output', 'wb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- Escritura directa de un flujo propio.
		self::write( $out );
	}

	/**
	 * Escribe el feed por lotes de 100 productos.
	 *
	 * @param resource $out Destino de escritura.
	 */
	private static function write( $out ): void {
		fwrite( $out, '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<rss version="2.0" xmlns:g="http://base.google.com/ns/1.0"><channel><title>' . self::x( Support::org_name() ) . '</title><link>' . esc_url( home_url( '/' ) ) . '</link><description>' . self::x( Support::either( Options::t( 'org_desc' ), Support::org_name() ) ) . "</description>\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- Escritura directa de un flujo propio.
		$page = 1;
		do {
			$products = wc_get_products(
				array(
					'status'     => 'publish',
					'visibility' => 'catalog',
					'limit'      => 100,
					'page'       => $page,
					'orderby'    => 'ID',
					'order'      => 'ASC',
					'type'       => array( 'simple', 'variable', 'external' ),
				)
			);
			foreach ( $products as $product ) {
				if ( in_array( Support::meta( 'post', $product->get_id(), 'life' ), array( 'discontinued', 'gone' ), true ) || 'noindex' === Support::meta( 'post', $product->get_id(), 'robots' ) ) {
					continue;
				}
				$items = $product->is_type( 'variable' ) ? array_filter( array_map( 'wc_get_product', $product->get_visible_children() ) ) : array( $product );
				foreach ( $items as $item ) {
					fwrite( $out, self::item( $item, $product ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- Escritura directa de un flujo propio.
				}
			}
			$more = 100 === count( $products );
			++$page;
			wp_cache_flush_runtime();
		} while ( $more );
		fwrite( $out, '</channel></rss>' ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- Escritura directa de un flujo propio.
	}

	/**
	 * Escapa un texto para XML.
	 *
	 * @param string $text Texto.
	 * @return string
	 */
	private static function x( string $text ): string {
		return htmlspecialchars( preg_replace( '/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $text ) ?? '', ENT_XML1 | ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * Un producto o variación en XML.
	 *
	 * @param \WC_Product $item Acción o producto.
	 * @param \WC_Product $main Producto principal.
	 * @return string
	 */
	private static function item( \WC_Product $item, \WC_Product $main ): string {
		$price = Support::price( $item );
		$image = (int) ( Support::either( $item->get_image_id(), $main->get_image_id() ) );
		if ( '' === $price || ! $image ) {
			return ''; // Sin precio o imagen, Merchant Center lo rechaza.
		}
		$currency = ' ' . get_woocommerce_currency();
		$regular  = '' !== $item->get_regular_price() ? wc_format_decimal( wc_get_price_to_display( $item, array( 'price' => $item->get_regular_price() ) ), wc_get_price_decimals() ) : $price;
		$text     = Support::plain( Support::either( $item->get_description(), ( Support::either( $main->get_description(), $main->get_short_description() ) ) ) );
		$brand    = Support::brand( $item );
		$gtin     = method_exists( $item, 'get_global_unique_id' ) ? $item->get_global_unique_id() : '';
		$mpn      = method_exists( $item, 'get_mpn' ) ? $item->get_mpn() : '';
		$term     = Breadcrumbs::main_term( $main->get_id(), 'product_cat' );
		$data     = array(
			'id'                => Support::either( $item->get_sku(), (string) $item->get_id() ),
			'title'             => Support::cut( wp_strip_all_tags( $item->get_name() ), 150 ),
			'description'       => Support::cut( $text ? $text : $item->get_name(), 5000 ),
			'link'              => $item->get_permalink(),
			'image_link'        => wp_get_attachment_image_url( $image, 'full' ),
			'availability'      => array(
				'InStock'   => 'in_stock',
				'BackOrder' => 'backorder',
			)[ Support::availability( $item ) ] ?? 'out_of_stock',
			'price'             => $regular . $currency,
			'sale_price'        => $item->is_on_sale() && $regular !== $price ? $price . $currency : '',
			'brand'             => $brand,
			'gtin'              => $gtin,
			'mpn'               => $mpn,
			'identifier_exists' => ! $gtin && ! ( $mpn && $brand ) ? 'no' : '',
			'condition'         => 'new',
			'item_group_id'     => $item->get_id() !== $main->get_id() ? ( Support::either( $main->get_sku(), (string) $main->get_id() ) ) : '',
			'product_type'      => $term ? implode( ' > ', array_map( static fn( $id ) => get_term( $id )->name, array_merge( array_reverse( get_ancestors( $term->term_id, 'product_cat', 'taxonomy' ) ), array( $term->term_id ) ) ) ) : '',
			'shipping_weight'   => $item->get_weight() ? $item->get_weight() . ' ' . get_option( 'woocommerce_weight_unit' ) : '',
		);
		foreach ( Schema::attributes( $main ) as $label => $values ) {
			if ( ( 'size' !== $values[1] || 1 === count( $values[0] ) ) && in_array( $values[1], array( 'color', 'size', 'material', 'pattern' ), true ) ) {
				$data[ $values[1] ] = implode( '/', array_slice( $values[0], 0, 3 ) );
			}
		}
		if ( $item instanceof \WC_Product_Variation ) {
			foreach ( Schema::variation_values( $item ) as $property => $value ) {
				$data[ $property ] = $value;
			}
		}
		$xml = '<item>';
		foreach ( $data as $key => $value ) {
			if ( '' !== (string) $value ) {
				$xml .= "<g:{$key}>" . self::x( html_entity_decode( (string) $value, ENT_QUOTES, 'UTF-8' ) ) . "</g:{$key}>";
			}
		}
		foreach ( array_slice( $main->get_gallery_image_ids(), 0, 10 ) as $extra ) {
			$url  = wp_get_attachment_image_url( $extra, 'full' );
			$xml .= $url ? '<g:additional_image_link>' . self::x( $url ) . '</g:additional_image_link>' : '';
		}
		return $xml . "</item>\n";
	}
}
