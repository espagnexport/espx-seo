<?php
/**
 * Muestra el texto que recibe un asistente al abrir una página.
 *
 * @package EspxSeo
 */

namespace Espx\SEO\Admin;

use Espx\SEO\Support;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Propiedades nativas de DOMDocument.

/**
 * Muestra el texto que recibe un asistente al abrir una página.
 *
 * Es una aproximación: cada servicio extrae el contenido a su manera. Por eso no se da una nota, solo hechos comprobables.
 */
final class Reader {

	private const BLOCKS = array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'li', 'tr', 'blockquote', 'dt', 'dd', 'summary', 'pre' );

	/**
	 * Conecta el módulo con WordPress.
	 */
	public static function register(): void {
		add_action( 'wp_ajax_espx_read', array( self::class, 'ajax' ) );
	}

	/**
	 * Botón que muestra la vista previa.
	 *
	 * @param string $url Dirección; vacía para usar la escrita en el inspector.
	 */
	public static function button( string $url = '' ): void {
		echo '<button type="button" class="button espx-read" data-url="' . esc_attr( $url ) . '">' . esc_html__( 'See what an assistant reads', 'espx-seo' ) . '</button><div class="espx-read-out" aria-live="polite"></div>';
	}

	/**
	 * Atiende la petición del botón.
	 */
	public static function ajax(): void {
		check_ajax_referer( 'espx_ajax' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( null, 403 );
		}
		$url = esc_url_raw( trim( (string) wp_unslash( $_POST['url'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Sanitizado según su tipo.
		$url = '' === $url ? home_url( '/' ) : ( '/' === $url[0] ? home_url( $url ) : $url );
		ob_start();
		self::view( $url );
		wp_send_json_success( ob_get_clean() );
	}

	/**
	 * Descarga la página y pinta las comprobaciones y el texto.
	 *
	 * @param string $url Dirección de este sitio.
	 */
	private static function view( string $url ): void {
		if ( '' === Support::path( $url ) ) {
			echo '<p>' . esc_html__( 'Only addresses on this site can be inspected.', 'espx-seo' ) . '</p>';
			return;
		}
		$response = wp_remote_get(
			$url,
			array(
				'timeout'     => 20,
				'redirection' => 0,
				'sslverify'   => 'local' !== wp_get_environment_type(),
				'user-agent'  => 'Espx SEO Inspector',
			)
		);
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			$reason = is_wp_error( $response ) ? $response->get_error_message() : (string) wp_remote_retrieve_response_code( $response );
			echo '<p>' . esc_html( sprintf( /* translators: 1: page path, 2: error or HTTP status code */ __( 'Could not download %1$s: %2$s', 'espx-seo' ), wp_make_link_relative( $url ), $reason ) ) . '</p>';
			return;
		}
		$page = self::extract( (string) wp_remote_retrieve_body( $response ) );
		echo '<ul class="espx-todo">';
		array_map( array( Audit::class, 'check_item' ), self::checks( $page ) );
		echo '</ul><p class="espx-help">' . esc_html__( 'This is an approximation: each assistant extracts the text in its own way, and good results here don’t guarantee being cited.', 'espx-seo' ) . '</p><pre class="espx-read-text" tabindex="0">' . esc_html( implode( "\n\n", $page['lines'] ) ) . '</pre>';
	}

	/**
	 * Separa el contenido principal del resto de la página.
	 *
	 * @param string $html Página completa.
	 * @return array
	 */
	public static function extract( string $html ): array {
		$dom = new \DOMDocument();
		libxml_use_internal_errors( true );
		$dom->loadHTML( '<?xml encoding="UTF-8">' . $html );
		libxml_clear_errors();
		$xp   = new \DOMXPath( $dom );
		$data = array(
			'type'   => '',
			'date'   => '',
			'author' => '',
		);
		foreach ( $xp->query( '//script[@type="application/ld+json"]' ) as $script ) {
			$json = json_decode( $script->nodeValue, true );
			foreach ( is_array( $json ) ? ( $json['@graph'] ?? array( $json ) ) : array() as $node ) {
				if ( ! is_array( $node ) ) {
					continue;
				}
				$data['date'] = $data['date'] ? $data['date'] : ( is_string( $node['dateModified'] ?? null ) ? $node['dateModified'] : '' );
				if ( in_array( $node['@type'] ?? '', array( 'BlogPosting', 'Article', 'NewsArticle' ), true ) ) {
					$data['type']   = 'article';
					$data['author'] = is_string( $node['author']['name'] ?? null ) ? $node['author']['name'] : '';
				}
			}
		}
		foreach ( iterator_to_array( $xp->query( '//script | //style | //noscript | //template | //nav | //aside | //form | //svg | //header[not(ancestor::main or ancestor::article)] | //footer[not(ancestor::main or ancestor::article)] | //*[@aria-hidden="true"]' ) ) as $node ) {
			if ( $node->parentNode ) {
				$node->parentNode->removeChild( $node );
			}
		}
		$root = $xp->query( '//main | //*[@role="main"]' )->item( 0 ) ?? $xp->query( '//article' )->item( 0 ) ?? $xp->query( '//body' )->item( 0 );
		if ( ! $root ) {
			return $data + array(
				'lines'   => array(),
				'words'   => 0,
				'opening' => 0,
				'heads'   => 0,
				'links'   => 0,
			);
		}

		$is    = 'self::' . implode( ' or self::', self::BLOCKS );
		$above = 'ancestor::p or ancestor::li or ancestor::tr or ancestor::blockquote or ancestor::dd or ancestor::summary';
		$lines = array();
		$open  = 0;
		$heads = 0;
		$total = 0;
		foreach ( $xp->query( ".//*[({$is}) and not({$above})]", $root ) as $node ) {
			$cells = 'tr' === $node->nodeName ? iterator_to_array( $xp->query( './th | ./td', $node ) ) : array( $node );
			$text  = implode( ' | ', array_filter( array_map( static fn( $cell ) => trim( (string) preg_replace( '/\s+/u', ' ', $cell->textContent ) ), $cells ), 'strlen' ) );
			if ( '' === $text ) {
				continue;
			}
			$words  = str_word_count( remove_accents( $text ) );
			$total += $words;
			if ( preg_match( '/^h([1-6])$/', $node->nodeName, $level ) ) {
				$heads += (int) $level[1] > 1 ? 1 : 0;
				$text   = str_repeat( '#', (int) $level[1] ) . ' ' . $text;
			} elseif ( 'li' === $node->nodeName ) {
				$text = '- ' . $text;
			} elseif ( ! $open && 'p' === $node->nodeName && $words >= 8 && ! preg_match( '/\bprice\b/', $node->getAttribute( 'class' ) ) ) {
				$open = $words; // Los párrafos muy cortos suelen ser fechas, precios o avisos.
			}
			$lines[] = $text;
		}
		$links = array();
		foreach ( $xp->query( './/a[starts-with(@href,"http")]/@href', $root ) as $href ) {
			if ( '' === Support::path( $href->nodeValue ) ) {
				$links[ $href->nodeValue ] = true;
			}
		}
		$size  = 0;
		$shown = array();
		foreach ( $lines as $line ) {
			$size += mb_strlen( $line );
			if ( $size > 12000 ) {
				$shown[] = '[…]';
				break;
			}
			$shown[] = $line;
		}
		return $data + array(
			'lines'   => $shown,
			'words'   => $total,
			'opening' => $open,
			'heads'   => $heads,
			'links'   => count( $links ),
		);
	}

	/**
	 * Comprobaciones sobre el texto extraído.
	 *
	 * @param array $page Resultado de extract().
	 * @return array
	 */
	private static function checks( array $page ): array {
		$row   = static fn( string $status, string $title, string $detail ): array => array(
			'status' => $status,
			'title'  => $title,
			'detail' => $detail,
			'link'   => '',
			'ref'    => '',
		);
		$out   = array();
		$out[] = $row( $page['words'] < 80 ? 'warn' : 'ok', __( 'Main text', 'espx-seo' ), sprintf( /* translators: %d: number of words */ __( '%d words without running JavaScript, menus and footer aside.', 'espx-seo' ), $page['words'] ) );
		if ( ! $page['opening'] ) {
			$out[] = $row( 'warn', __( 'Opening', 'espx-seo' ), __( 'There is no introductory paragraph. Start with one or two sentences that answer what the page is about.', 'espx-seo' ) );
		} else {
			$out[] = $row( $page['opening'] > 80 ? 'warn' : 'ok', __( 'Opening', 'espx-seo' ), sprintf( /* translators: %d: number of words */ __( 'The first paragraph has %d words. Check that it gives the answer and makes sense on its own.', 'espx-seo' ), $page['opening'] ) );
		}
		if ( $page['words'] > 300 ) {
			$out[] = $row( $page['heads'] ? 'ok' : 'warn', __( 'Sections', 'espx-seo' ), $page['heads'] ? sprintf( /* translators: %d: number of headings */ __( 'Headings that divide the text: %d.', 'espx-seo' ), $page['heads'] ) : __( 'The text is long and has no headings to divide it.', 'espx-seo' ) );
		}
		$time  = $page['date'] ? strtotime( $page['date'] ) : false;
		$out[] = $row( $time ? 'ok' : 'warn', __( 'Date', 'espx-seo' ), $time ? sprintf( /* translators: %s: date */ __( 'Updated on %s.', 'espx-seo' ), wp_date( get_option( 'date_format' ), $time ) ) : __( 'The markup does not say when it was updated.', 'espx-seo' ) );
		if ( 'article' === $page['type'] ) {
			$out[] = $row( $page['author'] ? 'ok' : 'warn', __( 'Author', 'espx-seo' ), $page['author'] ? $page['author'] . '.' : __( 'The article is not signed.', 'espx-seo' ) );
			$out[] = $row( $page['links'] ? 'ok' : 'info', __( 'Sources', 'espx-seo' ), $page['links'] ? sprintf( /* translators: %d: number of links */ __( 'Links to other websites: %d.', 'espx-seo' ), $page['links'] ) : __( 'It cites no other website. If you give figures or facts that aren’t yours, link to the source.', 'espx-seo' ) );
		}
		return $out;
	}
}
