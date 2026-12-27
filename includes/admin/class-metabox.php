<?php
/**
 * Panel de SEO en contenidos, categorías y perfiles de usuario.
 *
 * @package EspxSeo
 */

namespace Espx\SEO\Admin;

use Espx\SEO\Fields;
use Espx\SEO\Modules\Catalog;
use Espx\SEO\Modules\Meta;
use Espx\SEO\Modules\Redirects;
use Espx\SEO\Support;

defined( 'ABSPATH' ) || exit;

/** Panel de SEO en contenidos, categorías y perfiles de usuario. */
final class Metabox {

	/**
	 * Conecta el módulo con WordPress.
	 */
	public static function register(): void {
		add_action( 'add_meta_boxes', array( self::class, 'add' ) );
		add_action( 'save_post', array( self::class, 'save_post' ), 10, 2 );
		add_action( 'admin_init', array( self::class, 'terms' ), 20 );
		add_action( 'show_user_profile', array( self::class, 'user' ) );
		add_action( 'edit_user_profile', array( self::class, 'user' ) );
		add_action( 'personal_options_update', array( self::class, 'save_user' ) );
		add_action( 'edit_user_profile_update', array( self::class, 'save_user' ) );
	}

	/**
	 * Añade la caja a cada tipo de contenido.
	 */
	public static function add(): void {
		foreach ( Support::post_types() as $type ) {
			add_meta_box( 'espx-seo', 'Espx SEO', array( self::class, 'post' ), $type, 'normal', 'default' );
		}
	}

	/**
	 * Añade el panel a cada taxonomía.
	 */
	public static function terms(): void {
		foreach ( Support::taxonomies() as $taxonomy ) {
			add_action( "{$taxonomy}_edit_form", array( self::class, 'term' ), 20, 2 );
		}
		add_action( 'edited_term', array( self::class, 'save_term' ), 10, 3 );
	}

	/**
	 * Pinta el panel de un contenido.
	 *
	 * @param \WP_Post $post Contenido.
	 */
	public static function post( \WP_Post $post ): void {
		self::panel( 'post', $post->ID, $post->post_type, 'auto-draft' === $post->post_status ? '' : (string) get_permalink( $post ) );
	}

	/**
	 * Pinta el panel de una categoría o etiqueta.
	 *
	 * @param \WP_Term $term     Categoría o etiqueta.
	 * @param string   $taxonomy Taxonomía.
	 */
	public static function term( \WP_Term $term, string $taxonomy ): void {
		echo '<h2>Espx SEO</h2>';
		self::panel( 'term', $term->term_id, $taxonomy, (string) get_term_link( $term ) );
	}

	/**
	 * Pinta la vista previa y los grupos de campos.
	 *
	 * @param string $kind    Clase de objeto o de visita.
	 * @param int    $id      Identificador.
	 * @param string $context Tipo de contenido o taxonomía.
	 * @param string $url     Dirección de la página.
	 */
	private static function panel( string $kind, int $id, string $context, string $url ): void {
		wp_nonce_field( 'espx_meta_' . $kind . $id, 'espx_nonce' );
		list( $title, $desc ) = Meta::for_object( array( $kind, $id ) );
		echo '<div class="espx-panel" data-auto-title="' . esc_attr( $title ) . '" data-auto-desc="' . esc_attr( $desc ) . '">';
		if ( $url ) {
			echo '<div class="espx-serp" aria-label="' . esc_attr__( 'Search result preview', 'espx-seo' ) . '"><span class="espx-serp-url">' . esc_html( rawurldecode( $url ) ) . '</span><span class="espx-serp-title">' . esc_html( $title ) . '</span><span class="espx-serp-desc">' . esc_html( $desc ) . '</span></div>';
			if ( 'term' === $kind || 'publish' === get_post_status( $id ) ) {
				Reader::button( $url );
			}
		}
		$first = true;
		foreach ( Fields::meta( $kind, $context ) as $group => $fields ) {
			$filled = false;
			foreach ( array_keys( $fields ) as $key ) {
				$filled = $filled || ! in_array( Support::meta( $kind, $id, $key ), array( '', '0', 0, array() ), true );
			}
			echo '<details class="espx-group"' . ( $first ? ' open' : '' ) . '><summary>' . esc_html( $group ) . ( $filled && ! $first ? ' <span class="espx-dot">' . esc_html__( 'has data', 'espx-seo' ) . '</span>' : '' ) . '</summary>';
			Assistant::button( $kind, $id, $fields );
			foreach ( $fields as $key => $field ) {
				Form::row( 'espx_meta', $key, $field, Support::meta( $kind, $id, $key ) );
			}
			if ( isset( $fields['life'] ) ) {
				$date = 'discontinued' === Support::meta( 'post', $id, 'life' ) ? Catalog::redirect_date( $id ) : '';
				echo $date ? '<p class="espx-help">' . esc_html( sprintf( /* translators: %s: date */ __( 'Scheduled redirect: %s.', 'espx-seo' ), date_i18n( get_option( 'date_format' ), strtotime( $date ) ) ) ) . '</p>' : '';
			}
			echo '</details>';
			$first = false;
		}
		echo '</div>';
	}

	/**
	 * Guarda los campos de un contenido.
	 *
	 * @param int      $id   Identificador.
	 * @param \WP_Post $post Contenido.
	 */
	public static function save_post( int $id, \WP_Post $post ): void {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			return;
		}
		self::save( 'post', $id, $post->post_type );
	}

	/**
	 * Guarda los campos de una categoría o etiqueta.
	 *
	 * @param int    $id       Identificador.
	 * @param int    $tt_id    Identificador de la relación con la taxonomía.
	 * @param string $taxonomy Taxonomía.
	 */
	public static function save_term( int $id, int $tt_id, string $taxonomy ): void {
		if ( current_user_can( 'edit_term', $id ) ) {
			self::save( 'term', $id, $taxonomy );
		}
	}

	/**
	 * Comprueba el nonce y guarda los campos recibidos.
	 *
	 * @param string $kind    Clase de objeto o de visita.
	 * @param int    $id      Identificador.
	 * @param string $context Tipo de contenido o taxonomía.
	 */
	private static function save( string $kind, int $id, string $context ): void {
		if ( ! isset( $_POST['espx_nonce'], $_POST['espx_meta'] ) || ! wp_verify_nonce( sanitize_key( $_POST['espx_nonce'] ), 'espx_meta_' . $kind . $id ) ) {
			return;
		}
		$input = wp_unslash( (array) $_POST['espx_meta'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Fields::sanitize() según el tipo.
		foreach ( Fields::meta( $kind, $context ) as $fields ) {
			foreach ( $fields as $key => $field ) {
				if ( array_key_exists( $key, $input ) ) {
					self::store( $kind, $id, $key, Fields::sanitize( $field, $input[ $key ] ) );
				}
			}
		}
	}

	/**
	 * Guarda o borra: los valores vacíos no ocupan sitio en la base de datos.
	 *
	 * @param string $kind  Clase de objeto o de visita.
	 * @param int    $id    Identificador.
	 * @param string $key   Clave.
	 * @param mixed  $value Valor.
	 */
	public static function store( string $kind, int $id, string $key, mixed $value ): void {
		if ( 'life' === $key && 'post' === $kind && Support::meta( 'post', $id, 'life' ) !== $value ) {
			if ( 'discontinued' === $value ) {
				update_post_meta( $id, '_espx_life_since', time() );
			} else {
				delete_post_meta( $id, '_espx_life_since' );
			}
		}
		if ( '' === $value || 0 === $value || array() === $value ) {
			delete_metadata( $kind, $id, '_espx_' . $key );
		} else {
			update_metadata( $kind, $id, '_espx_' . $key, wp_slash( $value ) );
		}
		if ( 'main_cat' === $key && 'post' === $kind ) {
			Redirects::compare_post( $id ); // La categoría principal puede formar parte de la dirección.
		}
	}

	/**
	 * Pinta los campos de autoría en el perfil.
	 *
	 * @param \WP_User $user Usuario.
	 */
	public static function user( \WP_User $user ): void {
		echo '<h2>' . esc_html__( 'Authorship (Espx SEO)', 'espx-seo' ) . '</h2><p class="description">' . esc_html__( 'Used in the author box and in the structured data. The biography is the “Biographical Info” field.', 'espx-seo' ) . '</p><div class="espx-panel">';
		wp_nonce_field( 'espx_meta_user' . $user->ID, 'espx_nonce' );
		foreach ( Fields::user() as $key => $field ) {
			Form::row( 'espx_meta', $key, $field, Support::meta( 'user', $user->ID, $key ) );
		}
		echo '</div>';
	}

	/**
	 * Guarda los campos de autoría.
	 *
	 * @param int $id Identificador.
	 */
	public static function save_user( int $id ): void {
		if ( ! current_user_can( 'edit_user', $id ) || ! isset( $_POST['espx_nonce'], $_POST['espx_meta'] ) || ! wp_verify_nonce( sanitize_key( $_POST['espx_nonce'] ), 'espx_meta_user' . $id ) ) {
			return;
		}
		$input = wp_unslash( (array) $_POST['espx_meta'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Fields::sanitize() según el tipo.
		foreach ( Fields::user() as $key => $field ) {
			self::store( 'user', $id, $key, Fields::sanitize( $field, $input[ $key ] ?? '' ) );
		}
	}
}
