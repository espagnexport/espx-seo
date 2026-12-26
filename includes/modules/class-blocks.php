<?php
/**
 * Editor de bloques: fragmentos fuera de los extractos y preguntas escritas con bloques nativos.
 *
 * @package EspxSeo
 */

namespace Espx\SEO\Modules;

use Espx\SEO\Options;

defined( 'ABSPATH' ) || exit;

/** Editor de bloques: fragmentos fuera de los extractos y preguntas escritas con bloques nativos. */
final class Blocks {

	/**
	 * Preguntas pintadas con los bloques Detalles y Acordeón.
	 *
	 * @var array
	 */
	private static array $questions = array();

	/**
	 * Conecta el módulo con WordPress.
	 */
	public static function register(): void {
		add_action( 'enqueue_block_editor_assets', array( self::class, 'assets' ) );
		add_action( 'enqueue_block_assets', array( self::class, 'mark' ) );
		add_filter( 'render_block_core/group', array( self::class, 'nosnippet' ), 10, 2 );
		if ( Options::on( 'schema_faq' ) ) {
			add_filter( 'render_block_core/details', array( self::class, 'question' ), 10, 2 );
			add_filter( 'render_block_core/accordion-item', array( self::class, 'question' ), 10, 2 );
		}
	}

	/**
	 * Carga los controles en los editores de entradas y del sitio.
	 */
	public static function assets(): void {
		wp_enqueue_script( 'espx-seo-blocks', ESPX_SEO_URL . 'assets/blocks.js', array( 'wp-block-editor', 'wp-components', 'wp-compose', 'wp-element', 'wp-hooks', 'wp-rich-text' ), ESPX_SEO_VERSION, true );
		wp_localize_script(
			'espx-seo-blocks',
			'espxSeoBlocks',
			array(
				'label' => __( 'Do not show in Google snippets', 'espx-seo' ),
				'help'  => __( 'Google will not use this group in snippets or AI answers. The page is still indexed.', 'espx-seo' ),
			)
		);
	}

	/**
	 * Subraya en el editor los textos marcados. En la web pública no se ve nada.
	 */
	public static function mark(): void {
		if ( is_admin() ) {
			wp_register_style( 'espx-seo-nosnippet', false, array(), ESPX_SEO_VERSION );
			wp_enqueue_style( 'espx-seo-nosnippet' );
			wp_add_inline_style( 'espx-seo-nosnippet', '.espx-nosnippet{text-decoration:underline dotted;text-underline-offset:.2em}' );
		}
	}

	/**
	 * Añade data-nosnippet al grupo marcado y descarta sus preguntas. Google solo lo lee en div, section y span.
	 *
	 * @param string $html  HTML del bloque.
	 * @param array  $block Bloque.
	 * @return string
	 */
	public static function nosnippet( string $html, array $block ): string {
		if ( empty( $block['attrs']['espxNoSnippet'] ) ) {
			return $html;
		}
		$text = self::text( $html );
		foreach ( self::$questions as $key => $row ) {
			if ( str_contains( $text, $row['q'] ) ) {
				unset( self::$questions[ $key ] );
			}
		}
		$tags = new \WP_HTML_Tag_Processor( $html );
		if ( $tags->next_tag() && in_array( $tags->get_tag(), array( 'DIV', 'SECTION' ), true ) ) {
			$tags->set_attribute( 'data-nosnippet', true );
		}
		return $tags->get_updated_html();
	}

	/**
	 * Anota la pregunta de un bloque que se pinta en el contenido principal. Solo cuenta lo que termina en interrogación:
	 * un desplegable con las medidas de un producto no es una pregunta frecuente.
	 *
	 * @param string $html  HTML del bloque.
	 * @param array  $block Bloque.
	 * @return string
	 */
	public static function question( string $html, array $block ): string {
		$end = 'core/details' === $block['blockName'] ? 'summary' : 'h[1-6]';
		if ( ! is_singular() || ! doing_filter( 'the_content' ) || doing_filter( 'get_the_excerpt' ) || get_the_ID() !== get_queried_object_id() || post_password_required() || ! preg_match( "/^(.*?)<\/{$end}>(.*)$/is", $html, $part ) ) {
			return $html;
		}
		$question = self::text( (string) preg_replace( '/<span[^>]*aria-hidden="true"[^>]*>.*?<\/span>/is', '', $part[1] ) );
		$answer   = trim( wp_kses( $part[2], array_fill_keys( array( 'p', 'br', 'ul', 'ol', 'li', 'strong', 'em' ), array() ) + array( 'a' => array( 'href' => array() ) ) ) );
		if ( preg_match( '/[?？؟]$/u', $question ) && '' !== self::text( $answer ) ) {
			self::$questions[ md5( $question ) ] = array(
				'q' => $question,
				'a' => $answer,
			);
		}
		return $html;
	}

	/**
	 * Preguntas anotadas, por la misma clave que las de los campos del plugin.
	 *
	 * @return array
	 */
	public static function questions(): array {
		return self::$questions;
	}

	/**
	 * Texto de un fragmento de HTML, en una línea.
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	private static function text( string $html ): string {
		return trim( (string) preg_replace( '/[\s\x{00A0}\x{202F}]+/u', ' ', html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' ) ) );
	}
}
