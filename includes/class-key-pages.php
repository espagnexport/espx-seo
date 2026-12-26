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
				'label'   => 'Quiénes somos',
				'pattern' => '/quienes-somos|quen-somos|(sobre|acerca-de)-(nosotros|nos|mi)\b|\bnosotros\b|\babout(-us|-me)?\b|qui-sommes-nous|a-propos|(nuestra|notre)-(historia|histoire)|la-empresa/',
			),
			'contact'  => array(
				'label'   => 'Contacto',
				'pattern' => '/contact|nous-ecrire/',
			),
			'privacy'  => array(
				'label'   => 'Privacidad',
				'pattern' => '/privacidad|privacidade|confidentialite|privacy|proteccion-de-datos/',
			),
			'returns'  => array(
				'label'   => 'Devoluciones',
				'pattern' => '/devoluc|reembols|\bretours?\b|remboursement|refund|\breturns?\b/',
			),
			'shipping' => array(
				'label'   => 'Envíos',
				'pattern' => '/\benvios?\b|gastos-de-envio|livraison|shipping|delivery/',
			),
			'faq'      => array(
				'label'   => 'Preguntas frecuentes',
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
			$id   = url_to_postid( $url );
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
		if ( $own === $id ) {
			return true;
		}
		if ( function_exists( 'pll_get_post' ) ) {
			return (int) pll_get_post( $own ) === $id;
		}
		return (int) apply_filters( 'wpml_object_id', $own, $page['post']->post_type, false ) === $id; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- Filtro de WPML.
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
		foreach ( is_array( $pages ) ? $pages : array() as $page ) {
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
			return 'No se reconoce ninguna. Indica su URL.';
		}
		if ( ! $page['manual'] ) {
			return 'Detectada automáticamente: «' . $page['title'] . '» (' . wp_make_link_relative( $page['url'] ) . '). Escribe otra URL si no es esta.';
		}
		return $page['post']
			? 'Reconocida: «' . $page['title'] . '».'
			: 'No corresponde a ningún contenido publicado en WordPress. Se comprobará que responde y que está enlazada.';
	}

	/**
	 * Olvida lo calculado, después de cambiar los ajustes.
	 */
	public static function flush(): void {
		self::$found = array();
	}
}
