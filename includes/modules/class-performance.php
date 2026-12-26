<?php
/**
 * Recortes de peso y limpieza de base de datos.
 *
 * @package EspxSeo
 */

namespace Espx\SEO\Modules;

use Espx\SEO\Options;
use Espx\SEO\Plugin;
use Espx\SEO\Support;

defined( 'ABSPATH' ) || exit;

/** Recortes de peso y limpieza de base de datos. */
final class Performance {

	/**
	 * Conecta el módulo con WordPress.
	 */
	public static function register(): void {
		if ( Options::on( 'perf_emojis' ) ) {
			add_action( 'init', array( self::class, 'emojis' ) );
		}
		if ( Options::on( 'perf_embeds' ) ) {
			add_action( 'wp_footer', static fn() => wp_dequeue_script( 'wp-embed' ), 1 );
			remove_action( 'wp_head', 'wp_oembed_add_host_js' );
		}
		if ( Options::on( 'perf_youtube' ) ) {
			add_filter( 'embed_oembed_html', array( self::class, 'facade' ), 20 );
			add_filter( 'the_content', array( self::class, 'facade' ), 40 );
		}
		add_action( 'wp_enqueue_scripts', array( self::class, 'dequeue' ), 9999 );
		add_filter( 'script_loader_tag', array( self::class, 'script' ), 20, 3 );
		if ( Options::on( 'perf_fonts' ) ) {
			add_filter( 'style_loader_tag', static fn( $tag, $handle, $href ) => preg_match( '#//fonts\.(googleapis|gstatic)\.com#', (string) $href ) ? '' : $tag, 20, 3 );
			add_filter( 'wp_resource_hints', static fn( $urls ) => array_filter( (array) $urls, static fn( $u ) => ! preg_match( '#fonts\.(googleapis|gstatic)\.com#', is_array( $u ) ? (string) ( $u['href'] ?? '' ) : (string) $u ) ) );
		}
		if ( (int) Options::get( 'db_revisions' ) >= 0 ) {
			add_filter( 'wp_revisions_to_keep', static fn() => (int) Options::get( 'db_revisions' ) );
		}
		add_action( 'espx_seo_weekly', array( self::class, 'weekly' ) );
	}

	/**
	 * Retira los scripts y estilos de emojis.
	 */
	public static function emojis(): void {
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
		remove_action( 'embed_head', 'print_emoji_detection_script' );
		remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
		remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
		add_filter( 'emoji_svg_url', '__return_false' );
	}

	/**
	 * ¿Se cumple la condición «cargar solo en…»?
	 *
	 * @param array $rule Regla.
	 * @return bool
	 */
	private static function here( array $rule ): bool {
		$woo = Plugin::woo();
		return match ( $rule['where'] ) {
			'checkout' => $woo && ( is_cart() || is_checkout() ),
			'shop'     => $woo && ( is_woocommerce() || is_cart() || is_checkout() ),
			'front'    => is_front_page(),
			'pages'    => is_page( wp_parse_id_list( $rule['ids'] ) ) || is_single( wp_parse_id_list( $rule['ids'] ) ),
			default    => false,
		};
	}

	/**
	 * Retira los scripts de WooCommerce donde no hacen falta.
	 */
	public static function dequeue(): void {
		if ( Options::on( 'perf_fragments' ) && Plugin::woo() && ! is_woocommerce() && ! is_cart() && ! is_checkout() && ! is_account_page() ) {
			foreach ( array( 'wc-cart-fragments', 'woocommerce', 'wc-add-to-cart' ) as $handle ) {
				wp_dequeue_script( $handle );
			}
		}
	}

	/**
	 * Aplica las reglas de carga a cada script.
	 *
	 * @param string $tag    Etiqueta script.
	 * @param string $handle Identificador del script.
	 * @param string $src    URL del script.
	 * @return string
	 */
	public static function script( string $tag, string $handle, string $src ): string {
		if ( is_admin() ) {
			return $tag;
		}
		foreach ( (array) Options::get( 'perf_rules' ) as $rule ) {
			if ( ! empty( $rule['match'] ) && ( $handle === $rule['match'] || false !== stripos( $src, $rule['match'] ) ) && ! self::here( $rule ) ) {
				return '';
			}
		}
		foreach ( Options::lines( 'perf_defer' ) as $match ) {
			if ( ( $handle === $match || false !== stripos( $src, $match ) ) && ! preg_match( '/\s(defer|async)[\s=>]/', $tag ) ) {
				return str_replace( ' src=', ' defer src=', $tag );
			}
		}
		return $tag;
	}

	/**
	 * Identificador de un vídeo de YouTube.
	 *
	 * @param string $url Dirección de la página.
	 * @return string
	 */
	public static function youtube_id( string $url ): string {
		return preg_match( '#(?:youtube(?:-nocookie)?\.com/(?:embed/|shorts/|watch\?(?:[^"\s]*&)?v=)|youtu\.be/)([\w-]{11})#', html_entity_decode( $url ), $m ) ? $m[1] : '';
	}

	/**
	 * Sustituye el iframe por una miniatura; sin JavaScript queda un enlace normal al vídeo.
	 *
	 * @param mixed $html Código HTML.
	 * @return mixed
	 */
	public static function facade( mixed $html ): mixed {
		if ( ! is_string( $html ) || is_admin() || is_feed() || false === stripos( $html, '<iframe' ) ) {
			return $html;
		}
		return preg_replace_callback(
			'#<iframe[^>]+src=["\']([^"\']+)["\'][^>]*>\s*</iframe>#i',
			static function ( $m ) {
				$id = self::youtube_id( $m[1] );
				if ( '' === $id || false !== strpos( $m[1], 'listType' ) ) {
					return $m[0];
				}
				Content::styles();
				wp_enqueue_script(
					'espx-seo-video',
					ESPX_SEO_URL . 'assets/video.js',
					array(),
					ESPX_SEO_VERSION,
					array(
						'strategy'  => 'defer',
						'in_footer' => true,
					)
				);
				$title = preg_match( '/title=["\']([^"\']+)/', $m[0], $t ) ? html_entity_decode( $t[1], ENT_QUOTES, 'UTF-8' ) : __( 'Watch the video', 'espx-seo' );
				return '<a class="espx-video" href="' . esc_url( 'https://www.youtube.com/watch?v=' . $id ) . '" data-id="' . esc_attr( $id ) . '"><img src="' . esc_url( "https://i.ytimg.com/vi/{$id}/hqdefault.jpg" ) . '" alt="' . esc_attr( $title ) . '" width="480" height="360" loading="lazy" decoding="async"></a>';
			},
			$html
		);
	}

	/* ---------- Base de datos ---------- */

	/**
	 * Consultas que localizan lo que se puede limpiar.
	 *
	 * @return array
	 */
	private static function queries(): array {
		global $wpdb;
		$keep = max( 5, (int) Options::get( 'db_revisions' ) );
		return array(
			'drafts'   => $wpdb->prepare( "SELECT ID FROM %i WHERE post_status = 'auto-draft' AND post_date < DATE_SUB(NOW(), INTERVAL 7 DAY) LIMIT 500", $wpdb->posts ),
			'spam'     => $wpdb->prepare( "SELECT comment_ID FROM %i WHERE comment_approved IN ('spam','trash') LIMIT 500", $wpdb->comments ),
			'revision' => $wpdb->prepare( "SELECT r.ID FROM %i r WHERE r.post_type = 'revision' AND (SELECT COUNT(*) FROM %i n WHERE n.post_type = 'revision' AND n.post_parent = r.post_parent AND n.ID > r.ID) >= %d LIMIT 500", $wpdb->posts, $wpdb->posts, $keep ),
		);
	}

	/**
	 * Cuenta lo que se puede limpiar.
	 *
	 * @return array
	 */
	public static function pending(): array {
		global $wpdb;
		$out = array();
		foreach ( self::queries() as $key => $sql ) {
			$out[ $key ] = count( $wpdb->get_col( $sql ) ); // phpcs:ignore WordPress.DB -- Consulta preparada en queries().
		}
		$out['transients'] = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE option_name LIKE %s AND option_value < %d', $wpdb->options, $wpdb->esc_like( '_transient_timeout_' ) . '%', time() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
		return $out;
	}

	/**
	 * Lotes de 500 por tipo: usa las funciones de WordPress para no dejar metadatos huérfanos.
	 *
	 * @return array
	 */
	public static function clean(): array {
		global $wpdb;
		$done = self::pending();
		foreach ( self::queries() as $key => $sql ) {
			foreach ( $wpdb->get_col( $sql ) as $id ) { // phpcs:ignore WordPress.DB -- Consulta preparada en queries().
				match ( $key ) {
					'spam'     => wp_delete_comment( (int) $id, true ),
					'revision' => wp_delete_post_revision( (int) $id ),
					default    => wp_delete_post( (int) $id, true ),
				};
			}
		}
		delete_expired_transients( true );
		return $done;
	}

	/**
	 * Tarea semanal de limpieza.
	 */
	public static function weekly(): void {
		global $wpdb;
		if ( Options::on( 'db_weekly' ) ) {
			self::clean();
		}
		// Los registros propios también caducan.
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE last_hit < %s', Support::table( 'notfound' ), wp_date( 'Y-m-d H:i:s', time() - 90 * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE day < %s', Support::table( 'visits' ), wp_date( 'Y-m-d', time() - YEAR_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE last_hit < %s', Support::table( 'searches' ), wp_date( 'Y-m-d H:i:s', time() - YEAR_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
	}
}
