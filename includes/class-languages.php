<?php
/**
 * Idiomas: traducciones del plugin y compatibilidad con los plugins multilingües.
 *
 * @package EspxSeo
 */

namespace Espx\SEO;

defined( 'ABSPATH' ) || exit;

/**
 * Idiomas: traducciones del plugin y compatibilidad con los plugins multilingües.
 *
 * Los textos del código están en inglés y se traducen con el sistema de WordPress: cada usuario ve el panel en su idioma.
 */
final class Languages {

	/**
	 * Metadatos de categorías que se pueden traducir en Bogo. En los repetidores se indican sus columnas.
	 */
	private const TERM_META = array(
		'title'    => array(),
		'desc'     => array(),
		'intro'    => array(),
		'guide'    => array(),
		'faq'      => array( 'q', 'a' ),
		'links'    => array( 'label', 'url' ),
		'related'  => array( 'anchor' ),
		'campaign' => array( 'title', 'desc' ),
	);

	/**
	 * Conecta el módulo con WordPress.
	 */
	public static function register(): void {
		self::load();
		add_action( 'init', array( self::class, 'load' ), 1 );
		add_action( 'change_locale', array( self::class, 'load' ) );
		add_filter( 'bogo_terms_translation', array( self::class, 'bogo_items' ) );
		add_filter( 'bogo_rel_alternate_hreflang', array( self::class, 'bogo_hreflang' ) );
	}

	/**
	 * Carga las traducciones del idioma actual y olvida los textos ya preparados en otro idioma.
	 */
	public static function load(): void {
		$locale = determine_locale();
		$file   = self::file( $locale );
		load_plugin_textdomain( 'espx-seo', false, dirname( plugin_basename( ESPX_SEO_FILE ) ) . '/languages' );
		// Las variantes regionales (fr_BE, fr_CA, es_MX…) usan la traducción general si no tienen la suya.
		if ( '' !== $file && $file !== $locale && ! is_readable( WP_LANG_DIR . '/plugins/espx-seo-' . $locale . '.mo' ) ) {
			load_textdomain( 'espx-seo', ESPX_SEO_DIR . 'languages/espx-seo-' . $file . '.mo', $locale );
		}
		Fields::flush();
		Options::flush();
		Admin\Checklist_Items::flush();
	}

	/**
	 * Traducción incluida que corresponde a un idioma de WordPress.
	 *
	 * @param string $locale Idioma, por ejemplo fr_BE.
	 * @return string Cadena vacía si se usa el inglés.
	 */
	private static function file( string $locale ): string {
		$language = strtolower( (string) strtok( $locale, '_' ) );
		if ( in_array( $language, array( 'es', 'gl', 'ca', 'eu', 'ast', 'arg' ), true ) ) {
			return 'es_ES';
		}
		return in_array( $language, array( 'fr', 'bre', 'oci', 'co' ), true ) ? 'fr_FR' : '';
	}

	/**
	 * Texto destinado a los visitantes: en el panel se toma del idioma del sitio, no del idioma del usuario.
	 *
	 * @param string $translated Texto en el idioma actual.
	 * @param string $source     Texto original, tal como está en el código.
	 * @return string
	 */
	public static function site_text( string $translated, string $source ): string {
		static $catalogues = array();
		if ( ! is_admin() || determine_locale() === get_locale() ) {
			return $translated;
		}
		$file = self::file( get_locale() );
		if ( '' === $file ) {
			return $source;
		}
		if ( ! isset( $catalogues[ $file ] ) ) {
			$catalogues[ $file ] = new \MO();
			$catalogues[ $file ]->import_from_file( ESPX_SEO_DIR . 'languages/espx-seo-' . $file . '.mo' );
		}
		return $catalogues[ $file ]->translate( $source );
	}

	/**
	 * Plugin multilingüe activo.
	 *
	 * @return string Cadena vacía si no hay ninguno.
	 */
	public static function plugin(): string {
		if ( defined( 'POLYLANG_VERSION' ) ) {
			return 'Polylang';
		}
		if ( defined( 'ICL_SITEPRESS_VERSION' ) ) {
			return 'WPML';
		}
		if ( defined( 'BOGO_VERSION' ) ) {
			return 'Bogo';
		}
		return defined( 'TRP_PLUGIN_VERSION' ) ? 'TranslatePress' : '';
	}

	/**
	 * Dirección del sitio sin el prefijo de idioma que añaden los plugins multilingües.
	 *
	 * @param string $path Ruta que se añade.
	 * @return string
	 */
	public static function home( string $path = '/' ): string {
		$home   = (string) get_option( 'home' );
		$scheme = is_ssl() ? 'https' : (string) wp_parse_url( $home, PHP_URL_SCHEME );
		return untrailingslashit( set_url_scheme( $home, $scheme ) ) . '/' . ltrim( $path, '/' );
	}

	/**
	 * Idioma de una entrada o página.
	 *
	 * @param int $id Identificador.
	 * @return string Cadena vacía si no hay plugin multilingüe.
	 */
	public static function of_post( int $id ): string {
		if ( function_exists( 'pll_get_post_language' ) ) {
			return (string) pll_get_post_language( $id );
		}
		if ( function_exists( 'bogo_get_post_locale' ) ) {
			return bogo_is_localizable_post_type( (string) get_post_type( $id ) ) ? (string) bogo_get_post_locale( $id ) : '';
		}
		$details = apply_filters( 'wpml_post_language_details', null, $id ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- Filtro de WPML.
		return is_array( $details ) ? (string) ( $details['language_code'] ?? '' ) : '';
	}

	/**
	 * Idioma de una categoría o etiqueta.
	 *
	 * @param int $id Identificador.
	 * @return string Cadena vacía si las categorías no se separan por idioma.
	 */
	public static function of_term( int $id ): string {
		return function_exists( 'pll_get_term_language' ) ? (string) pll_get_term_language( $id ) : '';
	}

	/**
	 * Indica si un contenido está en el idioma principal del sitio.
	 *
	 * @param int $id Identificador.
	 * @return bool
	 */
	public static function is_main( int $id ): bool {
		$language = self::of_post( $id );
		if ( '' === $language ) {
			return true;
		}
		if ( function_exists( 'pll_default_language' ) ) {
			return pll_default_language() === $language;
		}
		if ( function_exists( 'bogo_get_default_locale' ) ) {
			return bogo_get_default_locale() === $language;
		}
		return apply_filters( 'wpml_default_language', $language ) === $language; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- Filtro de WPML.
	}

	/**
	 * Versión de un contenido en el idioma de la página actual.
	 *
	 * @param int $id Identificador.
	 * @return int El mismo identificador si no hay traducción publicada.
	 */
	public static function post_in( int $id ): int {
		if ( is_admin() || ! $id ) {
			return $id;
		}
		$found = 0;
		if ( function_exists( 'pll_get_post' ) ) {
			$found = (int) pll_get_post( $id );
		} elseif ( function_exists( 'bogo_get_post_translation' ) ) {
			$post  = bogo_get_post_locale( $id ) === get_locale() ? null : bogo_get_post_translation( $id, get_locale() );
			$found = $post ? (int) $post->ID : 0;
		} else {
			$found = (int) apply_filters( 'wpml_object_id', $id, get_post_type( $id ), false ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- Filtro de WPML.
		}
		return $found && 'publish' === get_post_status( $found ) ? $found : $id;
	}

	/**
	 * Añade a una lista de contenidos sus traducciones.
	 *
	 * @param array $ids Identificadores.
	 * @return array
	 */
	public static function with_translations( array $ids ): array {
		$out = $ids;
		foreach ( $ids as $id ) {
			if ( function_exists( 'pll_get_post_translations' ) ) {
				$out = array_merge( $out, array_values( pll_get_post_translations( $id ) ) );
			} elseif ( function_exists( 'bogo_get_post_translations' ) ) {
				$out = array_merge( $out, array_values( wp_list_pluck( Support::either( bogo_get_post_translations( $id ), array() ), 'ID' ) ) );
			}
		}
		return array_values( array_unique( array_map( 'intval', $out ) ) );
	}

	/**
	 * Contenido al que corresponde una URL. En Bogo, dos idiomas pueden compartir la parte final de la dirección.
	 *
	 * @param string $url Dirección completa.
	 * @return int
	 */
	public static function post_by_url( string $url ): int {
		$id = url_to_postid( $url );
		if ( ! function_exists( 'bogo_get_lang_from_url' ) ) {
			return $id;
		}
		$slug   = (string) bogo_get_lang_from_url( $url );
		$locale = $slug ? (string) bogo_get_closest_locale( $slug ) : (string) bogo_get_default_locale();
		if ( $id && bogo_get_post_locale( $id ) === $locale ) {
			return $id;
		}
		$path = trim( Support::path( $url ), '/' );
		$path = $slug ? trim( substr( $path, strlen( $slug ) ), '/' ) : $path;
		$post = '' === $path ? null : bogo_get_page_by_path( $path, $locale );
		return $post ? (int) $post->ID : $id;
	}

	/**
	 * Ajuste traducido al idioma de la página actual.
	 *
	 * @param string $key   Nombre del ajuste.
	 * @param string $value Texto en el idioma principal.
	 * @return string
	 */
	public static function text( string $key, string $value ): string {
		if ( function_exists( 'pll__' ) ) {
			return (string) pll__( $value );
		}
		if ( function_exists( 'bogo_translate' ) ) {
			return self::bogo( 'espx-seo:' . $key, 'espx-seo', $value );
		}
		return (string) apply_filters( 'wpml_translate_single_string', $value, 'espx-seo', $key ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- Filtro de WPML.
	}

	/* ---------- Bogo ---------- */

	/**
	 * Traducción guardada en Bogo → Terms Translation.
	 *
	 * Su formulario solo tiene campos de una línea: los saltos se muestran como « | » y aquí se deshacen.
	 *
	 * @param string $name     Nombre del texto.
	 * @param string $context  Grupo al que pertenece.
	 * @param string $original Texto en el idioma principal.
	 * @return string
	 */
	private static function bogo( string $name, string $context, string $original ): string {
		if ( is_admin() ) {
			return $original; // El panel siempre trabaja con el texto original.
		}
		$text = wp_unslash( (string) bogo_translate( $name, $context, '' ) );
		if ( '' === $text || $name === $text ) {
			return $original;
		}
		return str_contains( $original, "\n" ) ? implode( "\n", array_map( 'trim', explode( ' | ', $text ) ) ) : $text;
	}

	/**
	 * Metadato de una categoría en el idioma de la página actual. Bogo no duplica las categorías: traduce sus textos.
	 *
	 * @param int    $id    Identificador de la categoría.
	 * @param string $key   Metadato.
	 * @param mixed  $value Valor en el idioma principal.
	 * @return mixed
	 */
	public static function term_meta( int $id, string $key, mixed $value ): mixed {
		if ( is_admin() || ! function_exists( 'bogo_translate' ) || ! isset( self::TERM_META[ $key ] ) || ! $value ) {
			return $value;
		}
		$name = "espx-seo-term:{$id}:{$key}";
		if ( ! is_array( $value ) ) {
			return self::bogo( $name, 'espx-seo-term', (string) $value );
		}
		foreach ( $value as $i => $row ) {
			foreach ( self::TERM_META[ $key ] as $column ) {
				if ( is_array( $row ) && ! empty( $row[ $column ] ) ) {
					$value[ $i ][ $column ] = self::bogo( "{$name}:{$i}:{$column}", 'espx-seo-term', (string) $row[ $column ] );
				}
			}
		}
		return $value;
	}

	/**
	 * Añade los textos de Espx SEO a la pantalla de traducción de Bogo.
	 *
	 * @param array $items Textos que ya muestra Bogo.
	 * @return array
	 */
	public static function bogo_items( array $items ): array {
		$cap = Plugin::cap();
		$add = static function ( string $name, string $original, string $label, string $cap ) use ( &$items ): void {
			$saved   = wp_unslash( (string) bogo_translate( $name, (string) strtok( $name, ':' ), '' ) );
			$items[] = array(
				'name'       => $name,
				'original'   => preg_replace( '/\s*\R\s*/u', ' | ', $original ),
				'translated' => $saved === $name ? '' : $saved,
				'context'    => 'Espx SEO · ' . $label,
				'cap'        => $cap,
			);
		};
		foreach ( Fields::tabs() as $tab ) {
			foreach ( $tab['fields'] as $key => $field ) {
				$value = empty( $field[6] ) ? '' : (string) Options::get( $key );
				// Las plantillas que solo tienen variables no necesitan traducción.
				if ( preg_match( '/\p{L}/u', (string) preg_replace( '/%[a-z_]+%/', '', $value ) ) ) {
					$add( 'espx-seo:' . $key, $value, $field[1], $cap );
				}
			}
		}
		foreach ( Support::taxonomies() as $taxonomy ) {
			$labels = array();
			foreach ( Fields::meta( 'term', $taxonomy ) as $group ) {
				$labels += $group;
			}
			$terms = get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'hide_empty' => false,
				)
			);
			foreach ( is_array( $terms ) ? $terms : array() as $term ) {
				foreach ( self::TERM_META as $key => $columns ) {
					$value = Support::meta( 'term', $term->term_id, $key );
					$name  = "espx-seo-term:{$term->term_id}:{$key}";
					$label = $term->name . ' · ' . ( $labels[ $key ][1] ?? $key );
					$edit  = get_taxonomy( $taxonomy )->cap->edit_terms;
					if ( is_string( $value ) && '' !== $value ) {
						$add( $name, $value, $label, $edit );
					}
					foreach ( is_array( $value ) ? $value : array() as $i => $row ) {
						foreach ( $columns as $column ) {
							if ( ! empty( $row[ $column ] ) ) {
								$add( "{$name}:{$i}:{$column}", (string) $row[ $column ], $label . ' · ' . ( $labels[ $key ][4][ $column ][1] ?? $column ), $edit );
							}
						}
					}
				}
			}
		}
		return $items;
	}

	/**
	 * Corrige las versiones que declara Bogo: nada en páginas con noindex, ni enlaces a borradores o a direcciones que no existen.
	 *
	 * @param mixed $languages Versiones que va a escribir Bogo.
	 * @return array
	 */
	public static function bogo_hreflang( mixed $languages ): array {
		if ( '' !== Modules\Meta::noindex_reason() ) {
			return array();
		}
		$term = get_queried_object();
		if ( $term instanceof \WP_Term && ! array_filter( get_taxonomy( $term->taxonomy )->object_type, 'bogo_is_localizable_post_type' ) ) {
			return array(); // Bogo no crea direcciones por idioma para esta taxonomía.
		}
		if ( is_home() && ! is_front_page() ) {
			// La página del blog tiene una dirección distinta en cada idioma y Bogo escribe la misma en todos.
			$id        = get_queried_object_id();
			$languages = array();
			foreach ( Support::either( bogo_get_post_translations( $id ), array() ) + array( get_locale() => get_post( $id ) ) as $locale => $post ) {
				if ( 'publish' === get_post_status( $post ) ) {
					$languages[] = array(
						'hreflang' => bogo_language_tag( $locale ),
						'href'     => get_permalink( $post ),
					);
				}
			}
			return $languages;
		}
		$hidden = array();
		foreach ( is_singular() ? Support::either( bogo_get_post_translations( get_queried_object_id() ), array() ) : array() as $post ) {
			if ( 'publish' !== get_post_status( $post ) ) {
				$hidden[] = get_permalink( $post );
			}
		}
		return array_values( array_filter( (array) $languages, static fn( $item ) => ! in_array( $item['href'] ?? '', $hidden, true ) ) );
	}
}
