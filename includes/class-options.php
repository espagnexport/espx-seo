<?php
/**
 * Acceso a los ajustes: una única opción autocargada, combinada con los valores por defecto de Fields.
 *
 * @package EspxSeo
 */

namespace Espx\SEO;

defined( 'ABSPATH' ) || exit;

/** Acceso a los ajustes: una única opción autocargada, combinada con los valores por defecto de Fields. */
final class Options {

	public const KEY = 'espx_seo';

	/**
	 * Ajustes ya leídos.
	 *
	 * @var array|null
	 */
	private static ?array $cache = null;

	/**
	 * Todos los ajustes con sus valores por defecto.
	 *
	 * @return array
	 */
	public static function all(): array {
		if ( null === self::$cache ) {
			self::$cache = array_merge( Fields::defaults(), (array) get_option( self::KEY, array() ) );
		}
		return self::$cache;
	}

	/**
	 * Valor de un ajuste.
	 *
	 * @param string $key      Clave.
	 * @param mixed  $fallback Valor de reserva.
	 * @return mixed
	 */
	public static function get( string $key, mixed $fallback = '' ): mixed {
		return self::all()[ $key ] ?? $fallback;
	}

	/**
	 * Indica si una casilla está activada.
	 *
	 * @param string $key Clave.
	 * @return bool
	 */
	public static function on( string $key ): bool {
		return ! empty( self::all()[ $key ] );
	}

	/**
	 * Valor de texto traducible con Polylang o WPML.
	 *
	 * @param string $key Clave.
	 * @return string
	 */
	public static function t( string $key ): string {
		$value = (string) self::get( $key );
		if ( '' === $value ) {
			return '';
		}
		return Languages::text( $key, $value );
	}

	/**
	 * Páginas sin valor de búsqueda, con sus traducciones.
	 *
	 * @return array
	 */
	public static function noindex_pages(): array {
		return Languages::with_translations( array_filter( array_map( 'intval', (array) self::get( 'noindex_pages' ) ) ) );
	}

	/**
	 * Lista desde un área de texto: una entrada por línea o separadas por comas.
	 *
	 * @param string $key Clave.
	 * @return array
	 */
	public static function lines( string $key ): array {
		return Support::split( (string) self::get( $key ) );
	}

	/**
	 * Guarda varios ajustes sin tocar el resto.
	 *
	 * @param array $values Valores.
	 */
	public static function update( array $values ): void {
		self::$cache = null;
		$values      = array_merge( self::all(), $values );
		$defaults    = Fields::defaults();
		foreach ( Fields::TEXT_DEFAULTS as $key ) {
			if ( ( $values[ $key ] ?? '' ) === $defaults[ $key ] ) {
				unset( $values[ $key ] ); // Sin guardar, sigue al idioma del sitio.
			}
		}
		update_option( self::KEY, $values, true );
		self::flush();
	}

	/**
	 * Olvida los ajustes ya leídos.
	 */
	public static function flush(): void {
		Key_Pages::flush();
		self::$cache = null;
	}

	/**
	 * Registra los textos editables para traducirlos desde Polylang o WPML.
	 */
	public static function register_translations(): void {
		add_action(
			'admin_init',
			static function (): void {
				foreach ( Fields::translatable() as $key ) {
					$value = (string) self::get( $key );
					if ( '' === $value ) {
						continue;
					}
					if ( function_exists( 'pll_register_string' ) ) {
						pll_register_string( $key, $value, 'Espx SEO', strlen( $value ) > 60 );
					}
					do_action( 'wpml_register_single_string', 'espx-seo', $key, $value ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- Filtro de WPML.
				}
			}
		);
	}
}
