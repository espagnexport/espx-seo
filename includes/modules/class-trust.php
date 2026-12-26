<?php
/**
 * Señales EEAT visibles: autoría, fecha de actualización, datos de empresa y garantías.
 *
 * @package EspxSeo
 */

namespace Espx\SEO\Modules;

use Espx\SEO\Options;
use Espx\SEO\Support;

defined( 'ABSPATH' ) || exit;

/** Señales EEAT visibles: autoría, fecha de actualización, datos de empresa y garantías. */
final class Trust {

	/**
	 * Conecta el módulo con WordPress.
	 */
	public static function register(): void {
		add_shortcode( 'espx_nap', array( self::class, 'nap' ) );
		add_shortcode( 'espx_author', static fn() => self::author( (int) get_post_field( 'post_author', get_the_ID() ) ) );
		add_shortcode( 'espx_updated', array( self::class, 'updated' ) );
		add_shortcode( 'espx_trust', array( self::class, 'lines' ) );
		add_filter( 'the_content', array( self::class, 'wrap' ), 35 );
		add_action(
			'woocommerce_single_product_summary',
			static function (): void {
				echo self::lines(); // phpcs:ignore WordPress.Security.EscapeOutput -- lines() escapa su salida.
			},
			35
		);
	}

	/**
	 * Nombre, dirección y teléfono de la empresa.
	 *
	 * @return string
	 */
	public static function nap(): string {
		$line  = trim( Options::get( 'org_zip' ) . ' ' . Options::get( 'org_city' ) );
		$parts = array_filter(
			array(
				'<strong>' . esc_html( Support::org_name() ) . '</strong>',
				esc_html( (string) Options::get( 'org_street' ) ),
				esc_html( trim( $line . ( Options::get( 'org_region' ) ? ' (' . Options::get( 'org_region' ) . ')' : '' ) ) ),
				Options::get( 'org_phone' ) ? '<a href="tel:' . esc_attr( preg_replace( '/[^+\d]/', '', (string) Options::get( 'org_phone' ) ) ) . '">' . esc_html( (string) Options::get( 'org_phone' ) ) . '</a>' : '',
				Options::get( 'org_email' ) ? '<a href="mailto:' . esc_attr( antispambot( (string) Options::get( 'org_email' ) ) ) . '">' . esc_html( antispambot( (string) Options::get( 'org_email' ) ) ) . '</a>' : '',
			)
		);
		return '<address class="espx-nap">' . implode( '<br>', $parts ) . '</address>';
	}

	/**
	 * Caja de autor.
	 *
	 * @param int $user Usuario.
	 * @return string
	 */
	public static function author( int $user ): string {
		if ( ! $user ) {
			return '';
		}
		$bio   = (string) get_the_author_meta( 'description', $user );
		$job   = (string) Support::meta( 'user', $user, 'job' );
		$proof = (string) Support::meta( 'user', $user, 'proof' );
		if ( '' === $bio && '' === $job && '' === $proof ) {
			return ''; // Una caja vacía no transmite nada.
		}
		Content::styles();
		$links = '';
		foreach ( Support::split( (string) Support::meta( 'user', $user, 'profiles' ) ) as $url ) {
			$host   = preg_replace( '/^www\./', '', (string) wp_parse_url( $url, PHP_URL_HOST ) );
			$links .= $host ? '<a href="' . esc_url( $url ) . '" rel="me noopener">' . esc_html( $host ) . '</a> ' : '';
		}
		return '<aside class="espx-author">' . get_avatar( $user, 72, '', '' ) . '<div><p class="espx-author-name"><a href="' . esc_url( get_author_posts_url( $user ) ) . '" rel="author">' . esc_html( get_the_author_meta( 'display_name', $user ) ) . '</a>'
			. ( $job ? '<span>' . esc_html( $job ) . '</span>' : '' ) . '</p>'
			. ( $bio ? '<p>' . esc_html( Support::plain( $bio ) ) . '</p>' : '' )
			. ( $proof ? '<p>' . esc_html( Support::plain( $proof ) ) . '</p>' : '' )
			. ( $links ? '<p class="espx-author-links">' . $links . '</p>' : '' ) . '</div></aside>';
	}

	/**
	 * Fecha de publicación o actualización.
	 *
	 * @return string
	 */
	public static function updated(): string {
		$id = get_the_ID();
		if ( ! $id ) {
			return '';
		}
		$changed = get_the_modified_time( 'U', $id ) - get_the_time( 'U', $id ) > DAY_IN_SECONDS;
		$time    = $changed ? get_the_modified_date( 'c', $id ) : get_the_date( 'c', $id );
		$text    = $changed
			/* translators: %s: fecha */
			? sprintf( __( 'Actualizado el %s', 'espx-seo' ), get_the_modified_date( '', $id ) )
			/* translators: %s: fecha */
			: sprintf( __( 'Publicado el %s', 'espx-seo' ), get_the_date( '', $id ) );
		return '<p class="espx-updated"><time datetime="' . esc_attr( $time ) . '">' . esc_html( $text ) . '</time></p>';
	}

	/**
	 * Garantías de la tienda.
	 *
	 * @return string
	 */
	public static function lines(): string {
		$items = '';
		foreach ( array_filter( array_map( 'trim', explode( "\n", Options::t( 'trust_lines' ) ) ) ) as $line ) {
			$items .= '<li>' . wp_kses_post( $line ) . '</li>';
		}
		if ( '' === $items ) {
			return '';
		}
		Content::styles();
		return '<ul class="espx-trust">' . $items . '</ul>';
	}

	/**
	 * Añade la fecha y la caja de autor a las entradas.
	 *
	 * @param string $content Contenido de la entrada.
	 * @return string
	 */
	public static function wrap( string $content ): string {
		if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() || post_password_required() ) {
			return $content;
		}
		$raw = (string) get_post_field( 'post_content', get_the_ID() );
		if ( Options::on( 'show_updated' ) && ! has_shortcode( $raw, 'espx_updated' ) ) {
			$content = self::updated() . $content;
		}
		if ( Options::on( 'author_box' ) && ! has_shortcode( $raw, 'espx_author' ) ) {
			$content .= self::author( (int) get_post_field( 'post_author', get_the_ID() ) );
		}
		return $content;
	}
}
