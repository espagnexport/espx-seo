<?php
/**
 * Archivo robots.txt virtual.
 *
 * @package EspxSeo
 */

namespace Espx\SEO\Modules;

use Espx\SEO\Options;

defined( 'ABSPATH' ) || exit;

/** Archivo robots.txt virtual. */
final class Robots {

	/**
	 * Nombre reservado que expresa el uso, no un bot (borrador del IETF draft-kelley-aipref-training-preference-signal).
	 */
	private const NO_TRAINING = '__usage_ai-training';

	/**
	 * Conecta el módulo con WordPress.
	 */
	public static function register(): void {
		if ( Options::on( 'robots_manage' ) ) {
			add_filter( 'robots_txt', array( self::class, 'build' ), 50, 2 );
		}
	}

	/**
	 * Indica si existe un robots.txt físico.
	 *
	 * @return bool
	 */
	public static function physical(): bool {
		return file_exists( trailingslashit( self::home_dir() ) . 'robots.txt' );
	}

	/**
	 * Directorio raíz del sitio.
	 *
	 * @return string
	 */
	private static function home_dir(): string {
		// get_home_path() solo existe en el admin.
		return function_exists( 'get_home_path' ) ? get_home_path() : ABSPATH;
	}

	/**
	 * Un bot con grupo propio ignora por completo el grupo «*». Por eso los bots permitidos no reciben un
	 * «Allow: /» (perderían las exclusiones generales) y solo se crean grupos para los bloqueados.
	 *
	 * @param string $output    Contenido actual de robots.txt.
	 * @param mixed  $is_public Si el sitio es visible para los buscadores.
	 * @return string
	 */
	public static function build( string $output, mixed $is_public ): string {
		if ( ! $is_public ) {
			return $output;
		}
		$rules = array();
		foreach ( Options::lines( 'robots_params' ) as $param ) {
			$param = preg_replace( '/[^A-Za-z0-9_\-\[\]]/', '', $param );
			if ( '' !== $param && false === strpos( $output, "?{$param}=" ) ) {
				$rules[] = "Disallow: /*?{$param}=";
				$rules[] = "Disallow: /*&{$param}=";
			}
		}
		foreach ( preg_split( '/\r\n|\r|\n/', (string) Options::get( 'robots_extra' ) ) as $line ) {
			if ( preg_match( '/^\s*(disallow|allow|crawl-delay)\s*:/i', $line ) ) {
				$rules[] = trim( $line );
			}
		}
		$lines = preg_split( '/\r\n|\r|\n/', trim( $output ) );
		$at    = array_search( 'user-agent: *', array_map( static fn( $l ) => strtolower( trim( $l ) ), $lines ), true );
		if ( false === $at ) {
			$lines = array_merge( $lines, array( '', 'User-agent: *' ) );
			$at    = count( $lines ) - 1;
		}
		array_splice( $lines, $at + 1, 0, $rules );

		$blocked = array();
		foreach ( Bots::catalogue() as $agent => $bot ) {
			if ( in_array( $bot['kind'], array( 'search', 'user', 'training' ), true ) && ! Options::on( 'bots_' . $bot['kind'] ) ) {
				$blocked[] = 'User-agent: ' . $agent;
			}
		}
		if ( $blocked ) {
			$lines = array_merge( $lines, array( '', __( '# AI bots blocked by Espx SEO', 'espx-seo' ) ), $blocked, array( 'Disallow: /' ) );
		}
		// Preferencia común de OpenAI, Google, Microsoft y Anthropic. El grupo «*» no la activa: necesita el suyo.
		if ( ! Options::on( 'bots_training' ) && false === stripos( $output, self::NO_TRAINING ) ) {
			$lines = array_merge( $lines, array( '', 'User-agent: ' . self::NO_TRAINING, 'Disallow: /' ) );
		}
		return implode( "\n", $lines ) . "\n";
	}
}
