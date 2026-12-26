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

	/**
	 * Conecta el módulo con WordPress.
	 */
	public static function register(): void {
		if ( Options::on( 'bot_log' ) ) {
			add_action( 'template_redirect', array( self::class, 'count' ), 0 );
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
				self::hit( $name, $bot['kind'] );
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
	 */
	private static function hit( string $agent, string $kind ): void {
		global $wpdb;
		$table = Support::table( 'visits' );
		$wpdb->query( $wpdb->prepare( 'INSERT INTO %i (day, agent, kind, hits) VALUES (%s, %s, %s, 1) ON DUPLICATE KEY UPDATE hits = hits + 1', $table, wp_date( 'Y-m-d' ), $agent, $kind ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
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
		return (array) $wpdb->get_results( $wpdb->prepare( 'SELECT agent, kind, SUM(hits) hits, MAX(day) last FROM %i WHERE day >= %s GROUP BY agent, kind ORDER BY hits DESC', $table, wp_date( 'Y-m-d', time() - $days * DAY_IN_SECONDS ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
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
