<?php
/**
 * Catálogo de bots y contador diario agregado de rastreadores y visitas desde asistentes.
 *
 * @package EspxSeo
 */

namespace Espx\SEO\Modules;

use Espx\SEO\Options;
use Espx\SEO\Support;

defined( 'ABSPATH' ) || exit;

/** Catálogo de bots y contador diario agregado de rastreadores y visitas desde asistentes. */
final class Bots {

	private const RANGES = 'espx_seo_bot_ips';

	/**
	 * Conecta el módulo con WordPress.
	 */
	public static function register(): void {
		if ( Options::on( 'bot_log' ) ) {
			add_action( 'template_redirect', array( self::class, 'count' ), 0 );
			add_action( 'espx_seo_weekly', array( self::class, 'refresh_lists' ) );
		}
	}

	/**
	 * Bots conocidos y su clase: classic, search (respuestas citadas), user (a petición de una persona) o training.
	 *
	 * @return array
	 */
	public static function catalogue(): array {
		return (array) apply_filters(
			'espx_seo_bots',
			array(
				'Googlebot'          => array( 'kind' => 'classic' ),
				'Bingbot'            => array( 'kind' => 'classic' ),
				'OAI-SearchBot'      => array( 'kind' => 'search' ),
				'Claude-SearchBot'   => array( 'kind' => 'search' ),
				'PerplexityBot'      => array( 'kind' => 'search' ),
				'DuckAssistBot'      => array( 'kind' => 'search' ),
				'ChatGPT-User'       => array( 'kind' => 'user' ),
				'Claude-User'        => array( 'kind' => 'user' ),
				'Perplexity-User'    => array( 'kind' => 'user' ),
				'GPTBot'             => array( 'kind' => 'training' ),
				'ClaudeBot'          => array( 'kind' => 'training' ),
				'Google-Extended'    => array( 'kind' => 'training' ), // Token de control: no visita con ese nombre.
				'Applebot-Extended'  => array( 'kind' => 'training' ), // Ídem.
				'CCBot'              => array( 'kind' => 'training' ),
				'meta-externalagent' => array( 'kind' => 'training' ),
				'Bytespider'         => array( 'kind' => 'training' ),
			)
		);
	}

	/**
	 * Dominios de asistentes y su nombre visible.
	 *
	 * @return array
	 */
	public static function assistants(): array {
		return array(
			'chatgpt.com'           => 'ChatGPT',
			'chat.openai.com'       => 'ChatGPT',
			'perplexity.ai'         => 'Perplexity',
			'gemini.google.com'     => 'Gemini',
			'copilot.microsoft.com' => 'Copilot',
			'claude.ai'             => 'Claude',
		);
	}

	/**
	 * Cuenta la visita si es de un bot o llega desde un asistente.
	 */
	public static function count(): void {
		if ( is_user_logged_in() || is_feed() ) {
			return;
		}
		$agent = sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Sanitizado según su tipo.
		foreach ( self::catalogue() as $name => $bot ) {
			if ( false !== stripos( $agent, $name ) ) {
				if ( str_ends_with( $agent, $name . '/1.0)' ) && ! self::verified( $name ) && self::testing() ) {
					return; // Prueba de acceso lanzada desde la auditoría.
				}
				self::hit( $name, $bot['kind'], self::verified( $name ) );
				return;
			}
		}
		$referrer = wp_parse_url( sanitize_url( wp_unslash( $_SERVER['HTTP_REFERER'] ?? '' ) ), PHP_URL_HOST );
		$campaign = is_string( $_GET['utm_source'] ?? null ) ? sanitize_text_field( wp_unslash( $_GET['utm_source'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- Solo lectura en una visita pública.
		$source   = strtolower( $referrer . ' ' . $campaign );
		foreach ( self::assistants() as $host => $name ) {
			if ( false !== strpos( $source, $host ) ) {
				self::hit( $name, 'referral' );
				return;
			}
		}
	}

	/**
	 * Suma una visita al total del día.
	 *
	 * @param string $agent Nombre del bot o asistente.
	 * @param string $kind  Clase de objeto o de visita.
	 * @param bool   $real  La dirección IP está en la lista que publica la empresa del bot.
	 */
	private static function hit( string $agent, string $kind, bool $real = false ): void {
		global $wpdb;
		$table = Support::table( 'visits' );
		$wpdb->query( $wpdb->prepare( 'INSERT INTO %i (day, agent, kind, hits, verified) VALUES (%s, %s, %s, 1, %d) ON DUPLICATE KEY UPDATE hits = hits + 1, verified = verified + VALUES(verified)', $table, wp_date( 'Y-m-d' ), $agent, $kind, $real ? 1 : 0 ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
	}

	/**
	 * Listas oficiales de direcciones IP, por bot.
	 *
	 * @return array
	 */
	private static function lists(): array {
		$anthropic = 'https://claude.com/crawling/bots.json';
		return array(
			'ClaudeBot'        => $anthropic,
			'Claude-User'      => $anthropic,
			'Claude-SearchBot' => $anthropic,
			'GPTBot'           => 'https://openai.com/gptbot.json',
			'OAI-SearchBot'    => 'https://openai.com/searchbot.json',
			'ChatGPT-User'     => 'https://openai.com/chatgpt-user.json',
		);
	}

	/**
	 * Descarga las listas oficiales. Si una falla, conserva la anterior.
	 */
	public static function refresh_lists(): void {
		if ( ! Options::on( 'bot_log' ) ) {
			return;
		}
		$saved = (array) get_option( self::RANGES, array() );
		foreach ( array_unique( self::lists() ) as $url ) {
			$response = wp_remote_get( $url, array( 'timeout' => 10 ) );
			$data     = is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ? null : json_decode( wp_remote_retrieve_body( $response ), true );
			$ranges   = array();
			foreach ( is_array( $data ) ? (array) ( $data['prefixes'] ?? array() ) : array() as $prefix ) {
				$range = is_array( $prefix ) ? ( $prefix['ipv4Prefix'] ?? ( $prefix['ipv6Prefix'] ?? '' ) ) : '';
				if ( is_string( $range ) && preg_match( '#^[0-9a-f.:]+/\d{1,3}$#i', $range ) ) {
					$ranges[] = $range;
				}
			}
			if ( $ranges ) {
				$saved[ $url ] = array_slice( $ranges, 0, 2000 );
			}
		}
		update_option( self::RANGES, $saved, false );
	}

	/**
	 * Comprueba si la visita llega desde una dirección oficial del bot. La dirección no se guarda.
	 *
	 * @param string $name Nombre del bot.
	 * @return bool
	 */
	private static function verified( string $name ): bool {
		$url = self::lists()[ $name ] ?? '';
		$ip  = filter_var( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ), FILTER_VALIDATE_IP ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- filter_var() valida la dirección.
		if ( '' === $url || ! $ip ) {
			return false;
		}
		foreach ( (array) ( ( (array) get_option( self::RANGES, array() ) )[ $url ] ?? array() ) as $range ) {
			if ( self::in_range( $ip, $range ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Indica si una dirección pertenece a un rango CIDR.
	 *
	 * @param string $ip    Dirección IPv4 o IPv6.
	 * @param string $range Rango, por ejemplo 192.0.2.0/24.
	 * @return bool
	 */
	public static function in_range( string $ip, string $range ): bool {
		list( $net, $bits ) = array_pad( explode( '/', $range, 2 ), 2, '' );

		$ip   = inet_pton( $ip );
		$net  = filter_var( $net, FILTER_VALIDATE_IP ) ? inet_pton( $net ) : false;
		$bits = (int) $bits;
		if ( false === $ip || false === $net || strlen( $ip ) !== strlen( $net ) || $bits < 1 || $bits > 8 * strlen( $ip ) ) {
			return false;
		}
		$whole = intdiv( $bits, 8 );
		$rest  = $bits % 8;
		if ( 0 !== strncmp( $ip, $net, $whole ) ) {
			return false;
		}
		$mask = 0xFF << ( 8 - $rest ) & 0xFF;
		return 0 === $rest || ( ord( $ip[ $whole ] ) & $mask ) === ( ord( $net[ $whole ] ) & $mask );
	}

	/**
	 * Indica si hay una prueba de acceso en marcha, para no contarla como visita.
	 *
	 * @return bool
	 */
	private static function testing(): bool {
		return (bool) get_transient( 'espx_access_test' );
	}

	/**
	 * Visitas de un bot, con las verificadas si su empresa publica las direcciones.
	 *
	 * @param array $row Fila de totals().
	 * @return string
	 */
	public static function visits_text( array $row ): string {
		$hits = number_format_i18n( (int) $row['hits'] );
		return isset( self::lists()[ $row['agent'] ] )
			? sprintf( /* translators: 1: visits, 2: visits verified by IP address */ __( '%1$s (verified: %2$s)', 'espx-seo' ), $hits, number_format_i18n( (int) $row['verified'] ) )
			: $hits;
	}

	/**
	 * Totales de los últimos días, agrupados por agente.
	 *
	 * @param int $days Número de días.
	 * @return array
	 */
	public static function totals( int $days = 30 ): array {
		global $wpdb;
		$table = Support::table( 'visits' );
		return (array) $wpdb->get_results( $wpdb->prepare( 'SELECT agent, kind, SUM(hits) hits, SUM(verified) verified, MAX(day) last FROM %i WHERE day >= %s GROUP BY agent, kind ORDER BY hits DESC', $table, wp_date( 'Y-m-d', time() - $days * DAY_IN_SECONDS ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
	}

	/**
	 * Pedidos de los últimos días cuya atribución nativa de WooCommerce apunta a un asistente.
	 *
	 * @param int $days Número de días.
	 * @return array
	 */
	public static function orders( int $days = 30 ): array {
		if ( ! function_exists( 'wc_get_orders' ) ) {
			return array();
		}
		$or = array( 'relation' => 'OR' );
		foreach ( array_keys( self::assistants() ) as $host ) {
			$or[] = array(
				'key'     => '_wc_order_attribution_utm_source',
				'value'   => $host,
				'compare' => 'LIKE',
			);
			$or[] = array(
				'key'     => '_wc_order_attribution_referrer',
				'value'   => $host,
				'compare' => 'LIKE',
			);
		}
		$orders = wc_get_orders(
			array(
				'limit'        => 200,
				'type'         => 'shop_order',
				'status'       => array( 'processing', 'completed' ),
				'date_created' => '>' . ( time() - $days * DAY_IN_SECONDS ),
				'meta_query'   => $or, // phpcs:ignore WordPress.DB.SlowDBQuery -- Consulta acotada y poco frecuente.
			)
		); // phpcs:ignore WordPress.DB.SlowDBQuery -- Consulta acotada y poco frecuente.
		$total  = 0.0;
		foreach ( $orders as $order ) {
			$total += (float) $order->get_total();
		}
		return array(
			'count' => count( $orders ),
			'total' => $total,
		);
	}
}
