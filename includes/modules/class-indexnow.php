<?php
/**
 * IndexNow: avisa a Bing y a otros buscadores de las páginas publicadas o modificadas.
 *
 * @package EspxSeo
 */

namespace Espx\SEO\Modules;

use Espx\SEO\Languages;
use Espx\SEO\Options;
use Espx\SEO\Support;

defined( 'ABSPATH' ) || exit;

/**
 * IndexNow: avisa a Bing y a otros buscadores de las páginas publicadas o modificadas.
 *
 * Los cambios se acumulan y se envían juntos unos minutos después, para no repetir avisos mientras se edita.
 */
final class Indexnow {

	public const STATE = 'espx_seo_indexnow';

	private const QUEUE = 'espx_seo_indexnow_queue';
	private const EVENT = 'espx_seo_indexnow_send';

	/**
	 * Conecta el módulo con WordPress.
	 */
	public static function register(): void {
		if ( ! Options::on( 'indexnow_on' ) ) {
			return;
		}
		add_action( 'init', array( self::class, 'key_file' ), 0 );
		add_action( 'transition_post_status', array( self::class, 'post' ), 20, 3 );
		add_action( 'wp_trash_post', array( self::class, 'trashed' ) );
		add_action( 'edited_term', array( self::class, 'term' ), 20, 3 );
		add_action( self::EVENT, array( self::class, 'send' ) );
	}

	/**
	 * Clave del sitio. No es secreta: el buscador la lee en un archivo público para comprobar que el aviso es legítimo.
	 *
	 * @return string
	 */
	public static function key(): string {
		$state = (array) get_option( self::STATE, array() );
		if ( empty( $state['key'] ) ) {
			$state['key'] = strtolower( wp_generate_password( 32, false ) );
			update_option( self::STATE, $state, true );
		}
		return (string) $state['key'];
	}

	/**
	 * Dirección del archivo de la clave.
	 *
	 * @return string
	 */
	public static function key_url(): string {
		return Languages::home( '/' . self::key() . '.txt' );
	}

	/**
	 * Sirve el archivo de la clave sin crearlo en el servidor.
	 */
	public static function key_file(): void {
		if ( '/' . self::key() . '.txt' !== Support::current_path() ) {
			return;
		}
		nocache_headers();
		header( 'Content-Type: text/plain; charset=utf-8' );
		echo esc_html( self::key() );
		exit;
	}

	/**
	 * Indica si se puede avisar: solo una web pública y en producción.
	 *
	 * @return bool
	 */
	public static function allowed(): bool {
		return 'production' === wp_get_environment_type() && (bool) get_option( 'blog_public' );
	}

	/**
	 * Anota un contenido publicado, modificado o retirado.
	 *
	 * @param string   $to   Estado nuevo.
	 * @param string   $from Estado anterior.
	 * @param \WP_Post $post Contenido.
	 */
	public static function post( string $to, string $from, \WP_Post $post ): void {
		if ( ( 'publish' !== $to && 'publish' !== $from ) || 'trash' === $to || ! in_array( $post->post_type, Support::post_types(), true ) ) {
			return;
		}
		if ( 'publish' === $to && ! self::indexable( $post ) ) {
			return;
		}
		$copy              = clone $post;
		$copy->post_status = 'publish'; // Un contenido retirado ya no tiene su dirección definitiva.
		self::add( (string) get_permalink( $copy ) );
	}

	/**
	 * Anota un contenido antes de que la papelera cambie su dirección.
	 *
	 * @param int $id Identificador.
	 */
	public static function trashed( int $id ): void {
		if ( 'publish' === get_post_status( $id ) && in_array( get_post_type( $id ), Support::post_types(), true ) ) {
			self::add( (string) get_permalink( $id ) );
		}
	}

	/**
	 * Anota una categoría modificada.
	 *
	 * @param int    $id       Identificador.
	 * @param int    $tt_id    Identificador de la relación.
	 * @param string $taxonomy Taxonomía.
	 */
	public static function term( int $id, int $tt_id, string $taxonomy ): void {
		$link = in_array( $taxonomy, Support::taxonomies(), true ) && '' === Meta::term_noindex( get_term( $id, $taxonomy ) ) ? get_term_link( $id, $taxonomy ) : '';
		if ( is_string( $link ) && '' !== $link ) {
			self::add( $link );
		}
	}

	/**
	 * Indica si un contenido publicado debe aparecer en los buscadores.
	 *
	 * @param \WP_Post $post Contenido.
	 * @return bool
	 */
	private static function indexable( \WP_Post $post ): bool {
		return '' === $post->post_password
			&& 'noindex' !== Support::meta( 'post', $post->ID, 'robots' )
			&& '' === Support::meta( 'post', $post->ID, 'canonical' )
			&& ! in_array( $post->ID, Options::noindex_pages(), true );
	}

	/**
	 * Añade una dirección a la lista y programa el envío.
	 *
	 * @param string $url Dirección completa.
	 */
	private static function add( string $url ): void {
		if ( ! self::allowed() || '' === Support::path( $url ) ) {
			return;
		}
		$queue = (array) get_option( self::QUEUE, array() );
		if ( ! in_array( $url, $queue, true ) && count( $queue ) < 10000 ) {
			$queue[] = $url;
			update_option( self::QUEUE, $queue, false );
		}
		self::schedule( 5 * MINUTE_IN_SECONDS );
	}

	/**
	 * Programa el envío si no lo está ya.
	 *
	 * @param int $delay Espera en segundos.
	 */
	private static function schedule( int $delay ): void {
		if ( ! wp_next_scheduled( self::EVENT ) ) {
			wp_schedule_single_event( time() + $delay, self::EVENT );
		}
	}

	/**
	 * Envía las direcciones pendientes.
	 */
	public static function send(): void {
		$urls = array_values( array_filter( (array) get_option( self::QUEUE, array() ), 'is_string' ) );
		if ( ! $urls || ! self::allowed() ) {
			return;
		}
		$response = wp_remote_post(
			'https://api.indexnow.org/indexnow',
			array(
				'timeout' => 20,
				'headers' => array( 'Content-Type' => 'application/json; charset=utf-8' ),
				'body'    => wp_json_encode(
					array(
						'host'        => (string) wp_parse_url( Languages::home(), PHP_URL_HOST ),
						'key'         => self::key(),
						'keyLocation' => self::key_url(),
						'urlList'     => $urls,
					)
				),
			)
		);
		$code     = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );

		$state         = (array) get_option( self::STATE, array() );
		$state['time'] = time();
		$state['code'] = $code;
		$state['sent'] = count( $urls );
		update_option( self::STATE, $state, true );

		if ( 0 === $code || 429 === $code || $code >= 500 ) {
			self::schedule( HOUR_IN_SECONDS ); // Fallo pasajero: se conserva la lista.
			return;
		}
		// Se conserva lo que se haya añadido mientras se enviaba.
		wp_cache_delete( self::QUEUE, 'options' );
		$left = array_values( array_diff( (array) get_option( self::QUEUE, array() ), $urls ) );
		update_option( self::QUEUE, $left, false );
		if ( $left ) {
			self::schedule( 5 * MINUTE_IN_SECONDS );
		}
	}

	/**
	 * Explica el resultado del último envío.
	 *
	 * @return array Estado (ok, wait o fail) y texto.
	 */
	public static function status(): array {
		if ( ! Options::on( 'indexnow_on' ) ) {
			return array( 'fail', __( 'IndexNow is turned off.', 'espx-seo' ) );
		}
		if ( ! self::allowed() ) {
			return array( 'wait', __( 'Nothing is sent from a test website or one hidden from search engines.', 'espx-seo' ) );
		}
		$state = (array) get_option( self::STATE, array() );
		if ( empty( $state['time'] ) ) {
			return array( 'wait', __( 'Nothing has been sent yet: it will happen a few minutes after the next change.', 'espx-seo' ) );
		}
		$date = wp_date( 'j M Y, H:i', (int) $state['time'] );
		if ( in_array( (int) $state['code'], array( 200, 202 ), true ) ) {
			return array( 'ok', sprintf( /* translators: 1: date and time, 2: number of URLs */ __( 'Last notice accepted on %1$s. URLs sent: %2$d.', 'espx-seo' ), $date, $state['sent'] ) );
		}
		if ( 403 === (int) $state['code'] ) {
			return array( 'fail', __( 'The key was rejected: check that the key file opens in the browser.', 'espx-seo' ) );
		}
		return array( 'fail', sprintf( /* translators: 1: date and time, 2: HTTP status code */ __( 'The notice on %1$s failed with code %2$d.', 'espx-seo' ), $date, $state['code'] ) );
	}

	/**
	 * Cancela el envío programado.
	 */
	public static function stop(): void {
		wp_clear_scheduled_hook( self::EVENT );
	}
}
