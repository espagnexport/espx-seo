<?php
/**
 * Buscador interno: sinónimos y registro anónimo de lo que se busca y no se encuentra.
 *
 * @package EspxSeo
 */

namespace Espx\SEO\Modules;

use Espx\SEO\Options;
use Espx\SEO\Support;

defined( 'ABSPATH' ) || exit;

/** Buscador interno: sinónimos y registro anónimo de lo que se busca y no se encuentra. */
final class Search {

	/**
	 * Texto original antes de aplicar sinónimos.
	 *
	 * @var string
	 */
	private static string $typed = '';

	/**
	 * Conecta el módulo con WordPress.
	 */
	public static function register(): void {
		if ( Options::get( 'synonyms' ) ) {
			add_action( 'pre_get_posts', array( self::class, 'synonyms' ), 20 );
			add_filter( 'get_search_query', static fn( $text ) => '' !== self::$typed ? self::$typed : $text );
		}
		if ( Options::on( 'search_log' ) ) {
			add_action( 'template_redirect', array( self::class, 'log' ), 5 );
		}
	}

	/**
	 * Sustituye sinónimos y erratas en la búsqueda.
	 *
	 * @param \WP_Query $query Consulta o parámetros.
	 */
	public static function synonyms( \WP_Query $query ): void {
		if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() ) {
			return;
		}
		$typed = (string) $query->get( 's' );
		$text  = $typed;
		foreach ( preg_split( '/\r\n|\r|\n/', (string) Options::get( 'synonyms' ) ) as $line ) {
			$pair = array_map( 'trim', explode( '=', $line, 2 ) );
			if ( 2 === count( $pair ) && '' !== $pair[0] && '' !== $pair[1] ) {
				foreach ( Support::split( $pair[0] ) as $word ) {
					$text = preg_replace( '/(?<!\p{L})' . preg_quote( $word, '/' ) . '(?!\p{L})/iu', addcslashes( $pair[1], '\\$' ), $text );
				}
			}
		}
		if ( $text !== $typed && null !== $text ) {
			self::$typed = $typed;
			$query->set( 's', $text );
		}
	}

	/**
	 * Registra la búsqueda de forma anónima.
	 */
	public static function log(): void {
		if ( ! is_search() || is_paged() || is_user_logged_in() ) {
			return;
		}
		$agent = sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Sanitizado según su tipo.
		$term  = self::$typed ? self::$typed : get_search_query( false );
		$term  = mb_substr( mb_strtolower( trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $term ) ) ) ), 0, 100 );
		// Fuera bots y todo lo que parezca un dato personal o un ataque.
		if ( '' === $agent || preg_match( '/bot|crawl|spider|slurp/i', $agent ) || mb_strlen( $term ) < 2 || preg_match( '/@|https?:|[<>{}]|\d{7,}/', preg_replace( '/[\s.\-]/', '', $term ) ) ) {
			return;
		}
		global $wpdb;
		$table = Support::table( 'searches' );
		$wpdb->query( $wpdb->prepare( 'INSERT INTO %i (term, hits, results, last_hit) VALUES (%s, 1, %d, %s) ON DUPLICATE KEY UPDATE hits = hits + 1, results = VALUES(results), last_hit = VALUES(last_hit)', $table, $term, (int) $GLOBALS['wp_query']->found_posts, current_time( 'mysql' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
	}
}
