<?php
/**
 * Etiquetas hreflang manuales. Con Polylang, WPML o TranslatePress no hace nada: ya lo emiten ellos.
 *
 * @package EspxSeo
 */

namespace Espx\SEO\Modules;

use Espx\SEO\Support;

defined( 'ABSPATH' ) || exit;

/** Etiquetas hreflang manual. Con Polylang, WPML o TranslatePress no hace nada: ya lo emiten ellos. */
final class Hreflang {

	/**
	 * Conecta el módulo con WordPress.
	 */
	public static function register(): void {
		add_action( 'wp_head', array( self::class, 'output' ), 2 );
	}

	/**
	 * Plugin multilingüe que ya emite las etiquetas, si lo hay.
	 *
	 * @return string
	 */
	public static function handled(): string {
		if ( defined( 'POLYLANG_VERSION' ) ) {
			return 'Polylang';
		}
		if ( defined( 'ICL_SITEPRESS_VERSION' ) ) {
			return 'WPML';
		}
		return defined( 'TRP_PLUGIN_VERSION' ) ? 'TranslatePress' : '';
	}

	/**
	 * Emite las etiquetas hreflang.
	 */
	public static function output(): void {
		list( $kind, $id ) = Support::current();
		if ( self::handled() || ! $id || 'user' === $kind || is_paged() || Facets::is_filtered() || Facets::matched() || '' !== Meta::noindex_reason() ) {
			return;
		}
		$urls = array();
		foreach ( (array) Support::meta( $kind, $id, 'hreflang' ) as $row ) {
			if ( ! is_array( $row ) || empty( $row['url'] ) || ! preg_match( '/^(x-default|[a-z]{2,3}(-[a-z0-9]{2,8})*)$/i', $row['lang'] ) ) {
				continue;
			}
			$urls[ strtolower( $row['lang'] ) ] = $row['url'];
		}
		if ( ! $urls ) {
			return;
		}
		$own = strtolower( str_replace( '_', '-', get_locale() ) );
		if ( ! isset( $urls[ $own ] ) && ! isset( $urls[ substr( $own, 0, 2 ) ] ) ) {
			$urls = array( substr( $own, 0, 2 ) => Meta::canonical() ) + $urls;
		}
		foreach ( $urls as $lang => $url ) {
			printf( "<link rel=\"alternate\" hreflang=\"%s\" href=\"%s\">\n", esc_attr( $lang ), esc_url( $url ) );
		}
	}
}
