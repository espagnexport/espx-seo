<?php
/**
 * Panel SEO en el editor del sitio, que no muestra las cajas clásicas al editar una página.
 *
 * @package EspxSeo
 */

namespace Espx\SEO\Admin;

use Espx\SEO\Fields;
use Espx\SEO\Support;

defined( 'ABSPATH' ) || exit;

/** Panel SEO en el editor del sitio. En el editor de entradas se usa la caja completa de Metabox. */
final class Site_Editor {

	private const KEYS = array( 'title', 'desc', 'kw', 'robots' );

	/**
	 * Conecta el módulo con WordPress. Los campos se registran siempre: la API REST no pasa por el panel.
	 */
	public static function register(): void {
		add_action( 'init', array( self::class, 'fields' ), 99 );
		add_action( 'enqueue_block_editor_assets', array( self::class, 'assets' ) );
	}

	/**
	 * Tipos de contenido que se editan con bloques y aceptan campos por la API REST.
	 *
	 * @return array
	 */
	private static function types(): array {
		return array_values( array_filter( Support::post_types(), static fn( $type ) => post_type_supports( $type, 'custom-fields' ) && post_type_supports( $type, 'editor' ) && ( get_post_type_object( $type )->show_in_rest ?? false ) && 'product' !== $type ) );
	}

	/**
	 * Expone los campos del panel solo a quien puede editar el contenido.
	 */
	public static function fields(): void {
		foreach ( self::types() as $type ) {
			foreach ( self::KEYS as $key ) {
				register_post_meta(
					$type,
					'_espx_' . $key,
					array(
						'type'              => 'string',
						'single'            => true,
						'default'           => '',
						'auth_callback'     => static fn( $allowed, $meta, $id ) => current_user_can( 'edit_post', $id ),
						'sanitize_callback' => static fn( $value ) => Fields::sanitize( current( Fields::meta( 'post', $type ) )[ $key ], $value ),
						'show_in_rest'      => array(
							'schema' => array(
								'type'    => 'string',
								'context' => array( 'edit' ),
							),
						),
					)
				);
			}
		}
	}

	/**
	 * Carga el panel solo en el editor del sitio.
	 */
	public static function assets(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'site-editor' !== $screen->base ) {
			return;
		}
		$list = array();
		foreach ( current( Fields::meta( 'post', 'page' ) ) as $key => $field ) {
			if ( in_array( $key, self::KEYS, true ) ) {
				$field  = Fields::field( $field );
				$list[] = array(
					'key'     => '_espx_' . $key,
					'type'    => $field['type'],
					'label'   => $field['label'],
					'help'    => $field['help'],
					'max'     => (int) ( $field['options']['max'] ?? 0 ),
					'options' => 'select' === $field['type'] ? array_map(
						static fn( $value, $label ) => array(
							'value' => (string) $value,
							'label' => $label,
						),
						array_keys( $field['options'] ),
						array_values( $field['options'] )
					) : array(),
				);
			}
		}
		wp_enqueue_script( 'espx-seo-editor', ESPX_SEO_URL . 'assets/editor.js', array( 'wp-components', 'wp-core-data', 'wp-data', 'wp-editor', 'wp-element', 'wp-plugins' ), ESPX_SEO_VERSION, true );
		wp_localize_script(
			'espx-seo-editor',
			'espxSeoEditor',
			array(
				'fields' => $list,
				'types'  => self::types(),
				'edit'   => admin_url( 'post.php?action=edit&post=' ),
				'ai'     => Assistant::ready() ? array(
					'ajax'    => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( 'espx_ajax' ),
					'run'     => __( 'Suggest with AI', 'espx-seo' ),
					'notice'  => Assistant::notice(),
					'busy'    => __( 'Asking the AI… it can take up to a minute.', 'espx-seo' ),
					'use'     => __( 'Use', 'espx-seo' ),
					'discard' => __( 'Discard', 'espx-seo' ),
					'invalid' => __( 'invalid response', 'espx-seo' ),
				) : null,
				'more'   => __( 'All the SEO fields', 'espx-seo' ),
			)
		);
	}
}
