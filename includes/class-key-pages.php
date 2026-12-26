<?php
/**
 * Páginas clave del sitio: quiénes somos, contacto, devoluciones…
 *
 * @package EspxSeo
 */

namespace Espx\SEO;

defined( 'ABSPATH' ) || exit;

/**
 * Localiza cada página clave: primero por la URL indicada en los ajustes y, si está vacía, por los ajustes
 * de WordPress y WooCommerce o por el nombre de la página.
 */
final class Key_Pages {

	/**
	 * Resultado ya calculado de cada página.
	 *
	 * @var array
	 */
	private static array $found = array();

	/**
	 * Páginas que se reconocen: ajuste, nombre visible y patrón de búsqueda (español, francés, inglés y gallego).
	 *
	 * @return array
	 */
	public static function all(): array {
		$pages = array(
			'about'    => array(
				'label'   => __( 'About us', 'espx-seo' ),
				'pattern' => '/quienes-somos|quen-somos|(sobre|acerca-de)-(nosotros|nos|mi)\b|\bnosotros\b|\babout(-us|-me)?\b|qui-sommes-nous|a-propos|(nuestra|notre)-(historia|histoire)|la-empresa/',
			),
			'contact'  => array(
				'label'   => __( 'Contact', 'espx-seo' ),
				'pattern' => '/contact|nous-ecrire/',
			),
			'privacy'  => array(
				'label'   => __( 'Privacy', 'espx-seo' ),
				'pattern' => '/privacidad|privacidade|confidentialite|privacy|proteccion-de-datos/',
			),
			'returns'  => array(
				'label'   => __( 'Returns', 'espx-seo' ),
				'pattern' => '/devoluc|reembols|\bretours?\b|remboursement|refund|\breturns?\b/',
			),
			'shipping' => array(
				'label'   => __( 'Shipping', 'espx-seo' ),
				'pattern' => '/\benvios?\b|gastos-de-envio|livraison|shipping|delivery/',
			),
			'faq'      => array(
				'label'   => __( 'Frequently asked questions', 'espx-seo' ),
				'pattern' => '/preguntas-frecuentes|questions-frequentes|\bfaqs?\b|foire-aux-questions/',
			),
		);
		return (array) apply_filters( 'espx_seo_key_pages', $pages );
	}

	/**
	 * Datos de una página clave.
	 *
	 * @param string $key Identificador de la página, por ejemplo «about».
	 * @return array|null url, title, post (o null si no es contenido de WordPress) y manual; null si no se encuentra.
	 */
	public static function get( string $key ): ?array {
		if ( array_key_exists( $key, self::$found ) ) {
			return self::$found[ $key ];
		}
		$url    = (string) Options::get( 'page_' . $key );
		$post   = null;
		$manual = '' !== $url;
		if ( $manual ) {
			$id   = Languages::post_by_url( $url );
			$post = $id ? get_post( $id ) : null;
		} else {
			$post = self::detect( $key );
		}
		if ( $post && 'publish' !== $post->post_status ) {
			$post = null;
		}
		if ( ! $manual && ! $post ) {
			self::$found[ $key ] = null;
			return null;
		}
		$local = $post ? Languages::post_in( $post->ID ) : 0;
		if ( $post && $local !== $post->ID ) {
			$post = get_post( $local );
			$url  = (string) get_permalink( $post );
		}
		self::$found[ $key ] = array(
			'url'    => $manual ? $url : (string) get_permalink( $post ),
			'title'  => $post ? get_the_title( $post ) : wp_make_link_relative( $url ),
			'post'   => $post,
			'manual' => $manual,
		);
		return self::$found[ $key ];
	}

	/**
	 * Indica si un contenido es la página clave, también en sus traducciones de Polylang o WPML.
	 *
	 * @param string $key Identificador de la página.
	 * @param int    $id  Contenido que se comprueba.
	 * @return bool
	 */
	public static function is( string $key, int $id ): bool {
		$page = self::get( $key );
		if ( ! $page || ! $page['post'] || ! $id ) {
			return false;
		}
		$own = (int) $page['post']->ID;
		return $own === $id || in_array( $id, Languages::with_translations( array( $own ) ), true );
	}

	/**
	 * Busca la página en los ajustes de WordPress y WooCommerce y, después, por su nombre.
	 *
	 * @param string $key Identificador de la página.
	 * @return \WP_Post|null
	 */
	private static function detect( string $key ): ?\WP_Post {
		$id = 0;
		if ( 'privacy' === $key ) {
			$id = (int) get_option( 'wp_page_for_privacy_policy' );
		} elseif ( 'returns' === $key && Plugin::woo() ) {
			$id = (int) wc_get_page_id( 'refund_returns' );
		}
		if ( $id > 0 && 'publish' === get_post_status( $id ) ) {
			return get_post( $id );
		}
		$pattern = self::all()[ $key ]['pattern'] ?? '';
		$pages   = '' === $pattern ? array() : get_pages( array( 'number' => 500 ) );
		$pages   = is_array( $pages ) ? $pages : array();
		// Con varios idiomas, primero las páginas del idioma principal.
		usort( $pages, static fn( $a, $b ) => (int) Languages::is_main( $b->ID ) <=> (int) Languages::is_main( $a->ID ) );
		foreach ( $pages as $page ) {
			if ( preg_match( $pattern, $page->post_name ) || preg_match( $pattern, sanitize_title( $page->post_title ) ) ) {
				return $page;
			}
		}
		return null;
	}

	/**
	 * Frase que explica, bajo cada campo del formulario, qué página se está usando.
	 *
	 * @param string $key Identificador de la página.
	 * @return string
	 */
	public static function status( string $key ): string {
		$page = self::get( $key );
		if ( ! $page ) {
			return __( 'None recognized. Enter its URL.', 'espx-seo' );
		}
		if ( ! $page['manual'] ) {
			return sprintf( /* translators: 1: page title, 2: page path */ __( 'Detected automatically: “%1$s” (%2$s). Enter another URL if this is not the one.', 'espx-seo' ), $page['title'], wp_make_link_relative( $page['url'] ) );
		}
		return $page['post']
			? sprintf( /* translators: %s: page title */ __( 'Recognized: “%s”.', 'espx-seo' ), $page['title'] )
			: __( 'It does not match any published WordPress content. We will check that it responds and is linked.', 'espx-seo' );
	}

	/**
	 * Olvida lo calculado, después de cambiar los ajustes.
	 */
	public static function flush(): void {
		self::$found = array();
	}
}
