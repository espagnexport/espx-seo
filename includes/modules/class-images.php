<?php
/**
 * Texto alternativo de reserva, nombres de archivo limpios y formatos modernos.
 *
 * @package EspxSeo
 */

namespace Espx\SEO\Modules;

use Espx\SEO\Options;

defined( 'ABSPATH' ) || exit;

/** Texto alternativo de reserva, nombres de archivo limpios y formatos modernos. */
final class Images {

	/**
	 * Conecta el módulo con WordPress.
	 */
	public static function register(): void {
		if ( Options::on( 'img_alt' ) ) {
			add_filter( 'wp_get_attachment_image_attributes', array( self::class, 'alt' ), 20, 2 );
		}
		if ( Options::on( 'img_rename' ) ) {
			add_filter( 'sanitize_file_name', array( self::class, 'filename' ), 20 );
		}
		if ( Options::on( 'img_webp' ) ) {
			add_filter(
				'image_editor_output_format',
				static fn( $formats ) => array_merge(
					(array) $formats,
					array(
						'image/jpeg' => 'image/webp',
						'image/png'  => 'image/webp',
					)
				)
			);
		}
		if ( (int) Options::get( 'img_max' ) > 600 ) {
			add_filter( 'big_image_size_threshold', static fn() => (int) Options::get( 'img_max' ) );
		}
	}

	/**
	 * Solo rellena el alt cuando la imagen es la destacada, la de la galería o la de una categoría: ahí el nombre
	 * del contenido describe la imagen. Una imagen decorativa con alt vacío a propósito no se toca.
	 *
	 * @param array    $attr  Atributos de la imagen.
	 * @param \WP_Post $image Imagen.
	 * @return array
	 */
	public static function alt( array $attr, \WP_Post $image ): array {
		if ( '' !== trim( (string) ( $attr['alt'] ?? '' ) ) ) {
			return $attr;
		}
		$name = '';
		$post = get_post();
		if ( isset( $GLOBALS['product'] ) && $GLOBALS['product'] instanceof \WC_Product ) {
			$product = $GLOBALS['product'];
			if ( (int) $product->get_image_id() === $image->ID || in_array( $image->ID, array_map( 'intval', $product->get_gallery_image_ids() ), true ) ) {
				$name = $product->get_name();
			}
		}
		if ( '' === $name && $post && (int) get_post_thumbnail_id( $post ) === $image->ID ) {
			$name = get_the_title( $post );
		}
		if ( '' !== $name ) {
			$attr['alt'] = esc_attr( wp_strip_all_tags( $name ) );
		}
		return $attr;
	}

	/**
	 * Limpia el nombre de un archivo de imagen.
	 *
	 * @param string $name Nombre.
	 * @return string
	 */
	public static function filename( string $name ): string {
		$ext = pathinfo( $name, PATHINFO_EXTENSION );
		if ( ! in_array( strtolower( $ext ), array( 'jpg', 'jpeg', 'png', 'gif', 'webp', 'avif' ), true ) ) {
			return $name;
		}
		$base = strtolower( remove_accents( pathinfo( $name, PATHINFO_FILENAME ) ) );
		$base = trim( preg_replace( '/-{2,}/', '-', preg_replace( '/[^a-z0-9]+/', '-', $base ) ), '-' );
		return '' === $base ? $name : $base . '.' . strtolower( $ext );
	}
}
