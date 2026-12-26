<?php
/**
 * Redirecciones sin cadenas ni bucles, 301 automático al cambiar slugs y registro de 404.
 *
 * @package EspxSeo
 */

namespace Espx\SEO\Modules;

use Espx\SEO\Languages;
use Espx\SEO\Options;
use Espx\SEO\Support;

defined( 'ABSPATH' ) || exit;

/** Redirecciones sin cadenas ni bucles, 301 automático al cambiar slugs y registro de 404. */
final class Redirects {

	private const CODES = array( 301, 302, 307, 410 );

	/**
	 * URL anteriores al guardado.
	 *
	 * @var array
	 */
	private static array $before = array();

	/**
	 * Conecta el módulo con WordPress.
	 */
	public static function register(): void {
		add_action( 'template_redirect', array( self::class, 'run' ), 1 );
		if ( Options::on( 'log_404' ) ) {
			add_action( 'template_redirect', array( self::class, 'log_404' ), 99 );
		}
		if ( Options::on( 'slug_redirect' ) ) {
			add_action( 'pre_post_update', array( self::class, 'remember_post' ) );
			add_action( 'post_updated', array( self::class, 'compare_post' ), 20 );
			add_action( 'edit_terms', array( self::class, 'remember_term' ), 10, 2 );
			add_action( 'edited_term', array( self::class, 'compare_term' ), 20, 3 );
		}
		if ( Options::on( 'slug_clean' ) ) {
			add_filter( 'wp_insert_post_data', array( self::class, 'clean_slug' ), 20, 2 );
		}
		add_action( 'trashed_post', array( self::class, 'trashed' ) );
		add_action( 'admin_notices', array( self::class, 'trash_notice' ) );
	}

	/**
	 * Códigos de respuesta admitidos.
	 *
	 * @return array
	 */
	public static function codes(): array {
		return self::CODES;
	}

	/**
	 * Busca una regla por su origen exacto.
	 *
	 * @param string $path Ruta normalizada.
	 * @return object|null
	 */
	private static function find( string $path ): ?object {
		global $wpdb;
		$table = Support::table( 'redirects' );
		$row   = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE source = %s', $table, $path ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
		return $row ? $row : null;
	}

	/**
	 * Coincidencia exacta y, si no, reglas con comodín final: /antigua/* → /nueva/*
	 *
	 * @param string $path Ruta normalizada.
	 * @return array|null
	 */
	private static function match( string $path ): ?array {
		$row = self::find( $path );
		if ( $row ) {
			return array( $row, $row->target );
		}
		$prefix = $path;
		while ( '/' !== $prefix && '' !== $prefix ) {
			$prefix = '/' . ltrim( (string) substr( $prefix, 0, (int) strrpos( $prefix, '/' ) ), '/' );
			$row    = self::find( rtrim( $prefix, '/' ) . '/*' );
			if ( $row ) {
				$rest = ltrim( substr( $path, strlen( rtrim( $prefix, '/' ) ) ), '/' );
				$to   = str_replace( '*', $rest, $row->target );
				// Con la barra final que use el sitio, para no encadenar un segundo salto.
				return array( $row, '/' === $to[0] && '*' === substr( $row->target, -1 ) && ! pathinfo( $to, PATHINFO_EXTENSION ) ? user_trailingslashit( $to ) : $to );
			}
			if ( '/' === $prefix ) {
				break;
			}
		}
		return null;
	}

	/**
	 * Aplica la redirección de la petición actual.
	 */
	public static function run(): void {
		if ( is_admin() || is_preview() || is_robots() || is_favicon() ) {
			return;
		}
		$match = self::match( Support::current_path() );
		if ( ! $match ) {
			return;
		}
		global $wpdb;
		list( $row, $target ) = $match;
		$wpdb->query( $wpdb->prepare( 'UPDATE %i SET hits = hits + 1, last_hit = %s WHERE id = %d', Support::table( 'redirects' ), current_time( 'mysql' ), $row->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.

		if ( 410 === (int) $row->code ) {
			self::gone();
			return;
		}
		$url = '/' === $target[0] ? Languages::home( $target ) : $target;
		// Conserva los parámetros de campaña de la petición original.
		$query = (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ), PHP_URL_QUERY );
		if ( '' !== $query && false === strpos( $url, '?' ) ) {
			$url .= '?' . $query;
		}
		wp_redirect( $url, (int) $row->code, 'Espx SEO' ); // phpcs:ignore WordPress.Security.SafeRedirect -- Destino definido por un administrador.
		exit;
	}

	/**
	 * Responde 410 con la plantilla de «no encontrado» del tema.
	 */
	public static function gone(): void {
		global $wp_query;
		$wp_query->set_404();
		status_header( 410 );
		nocache_headers();
		remove_action( 'template_redirect', array( self::class, 'log_404' ), 99 );
		remove_action( 'template_redirect', 'redirect_canonical' );
		remove_action( 'template_redirect', 'wp_old_slug_redirect' );
	}

	/**
	 * Guarda una regla. Aplana cadenas (el destino siempre es el final) y rechaza bucles.
	 *
	 * @param string $source URL de origen.
	 * @param string $target Objeto o destino.
	 * @param int    $code   Código.
	 * @param string $origin Cómo se creó la regla.
	 * @return true|string true o el motivo del rechazo.
	 */
	public static function save( string $source, string $target, int $code = 301, string $origin = 'manual' ): bool|string {
		global $wpdb;
		$table = Support::table( 'redirects' );
		$wild  = '/*' === substr( rtrim( $source ), -2 );
		$path  = Support::path( $wild ? substr( rtrim( $source ), 0, -2 ) . '/' : $source );
		if ( '' === $path || ( '/' === $path ) ) {
			return __( 'The source URL is not valid or is the home page.', 'espx-seo' );
		}
		$path = $wild ? $path . '/*' : $path;
		if ( strlen( $path ) > 191 ) {
			return __( 'The source URL is too long.', 'espx-seo' );
		}
		if ( ! in_array( $code, self::CODES, true ) ) {
			return __( 'Response code not supported.', 'espx-seo' );
		}
		if ( 410 === $code ) {
			$target = '';
		} else {
			$target = trim( $target );
			if ( '' === $target ) {
				return __( 'The destination URL is missing.', 'espx-seo' );
			}
			if ( ! preg_match( '#^(https?://|/)#i', $target ) || 0 === strpos( $target, '//' ) ) {
				return __( 'The destination must start with / or https://', 'espx-seo' );
			}
			$target = '/' === $target[0] ? '/' . ltrim( esc_url_raw( $target ), '/' ) : esc_url_raw( $target );
			// Sigue la cadena existente hasta el destino definitivo.
			$seen = array( $path => true );
			$next = Support::path( $target );
			while ( '' !== $next ) {
				if ( isset( $seen[ $next ] ) ) {
					return __( 'This rule would create a redirect loop.', 'espx-seo' );
				}
				$seen[ $next ] = true;
				$row           = self::find( $next );
				if ( ! $row || 410 === (int) $row->code ) {
					break;
				}
				$target = $row->target;
				$next   = Support::path( $target );
			}
		}
		$wpdb->query( $wpdb->prepare( 'INSERT INTO %i (source, target, code, origin) VALUES (%s, %s, %d, %s) ON DUPLICATE KEY UPDATE target = VALUES(target), code = VALUES(code), origin = VALUES(origin)', $table, $path, $target, $code, $origin ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.

		// Las reglas que terminaban en este origen pasan a apuntar directamente al nuevo destino.
		if ( 410 !== $code && ! $wild ) {
			foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT id, target FROM %i WHERE target LIKE %s', $table, '%' . $wpdb->esc_like( $path ) . '%' ) ) as $row ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
				if ( Support::path( $row->target ) === $path ) {
					$wpdb->update( $table, array( 'target' => $target ), array( 'id' => $row->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
				}
			}
		}
		$wpdb->delete( Support::table( 'notfound' ), array( 'path' => $path ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
		return true;
	}

	/**
	 * Elimina una regla.
	 *
	 * @param int $id Identificador.
	 */
	public static function delete( int $id ): void {
		global $wpdb;
		$wpdb->delete( Support::table( 'redirects' ), array( 'id' => $id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
	}

	/* ---------- Cambios de URL ---------- */

	/**
	 * Recuerda la URL de un contenido antes de guardarlo.
	 *
	 * @param int $id Identificador.
	 */
	public static function remember_post( int $id ): void {
		if ( 'publish' === get_post_status( $id ) && is_post_type_viewable( get_post_type( $id ) ) ) {
			self::$before[ 'p' . $id ] = get_permalink( $id );
		}
	}

	/**
	 * Crea el 301 si la URL del contenido ha cambiado.
	 *
	 * @param int $id Identificador.
	 */
	public static function compare_post( int $id ): void {
		if ( isset( self::$before[ 'p' . $id ] ) && 'publish' === get_post_status( $id ) ) {
			self::moved( self::$before[ 'p' . $id ], (string) get_permalink( $id ) );
		}
	}

	/**
	 * Recuerda la URL de una categoría antes de guardarla.
	 *
	 * @param int    $id       Identificador.
	 * @param string $taxonomy Taxonomía.
	 */
	public static function remember_term( int $id, string $taxonomy ): void {
		if ( is_taxonomy_viewable( $taxonomy ) ) {
			$link = get_term_link( $id, $taxonomy );
			if ( ! is_wp_error( $link ) ) {
				self::$before[ 't' . $id ] = $link;
			}
		}
	}

	/**
	 * Crea el 301 si la URL de la categoría ha cambiado.
	 *
	 * @param int    $id       Identificador.
	 * @param int    $tt_id    Identificador de la relación con la taxonomía.
	 * @param string $taxonomy Taxonomía.
	 */
	public static function compare_term( int $id, int $tt_id, string $taxonomy ): void {
		if ( isset( self::$before[ 't' . $id ] ) ) {
			$link = get_term_link( $id, $taxonomy );
			if ( ! is_wp_error( $link ) ) {
				self::moved( self::$before[ 't' . $id ], $link );
			}
		}
	}

	/**
	 * Redirige una URL antigua a la actual.
	 *
	 * @param string $old     URL anterior.
	 * @param string $current Elemento actual.
	 */
	private static function moved( string $old, string $current ): void {
		global $wpdb;
		$from = Support::path( $old );
		$to   = Support::path( $current );
		if ( '' === $from || '/' === $from || $from === $to ) {
			return;
		}
		// Si la URL nueva era el origen de una regla antigua, vuelve a estar viva.
		$wpdb->delete( Support::table( 'redirects' ), array( 'source' => $to ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
		self::save( $old, (string) wp_make_link_relative( $current ), 301, 'slug' );
	}

	/* ---------- Slugs limpios ---------- */

	/**
	 * Quita las palabras vacías del slug de un contenido nuevo.
	 *
	 * @param array $data    Datos.
	 * @param array $postarr Datos recibidos del contenido.
	 * @return array
	 */
	public static function clean_slug( array $data, array $postarr ): array {
		if ( 'publish' !== $data['post_status'] || ! in_array( $data['post_type'], array( 'post', 'page', 'product' ), true ) ) {
			return $data;
		}
		$id    = (int) ( $postarr['ID'] ?? 0 );
		$saved = $id ? get_post( $id ) : null;
		if ( $saved && in_array( $saved->post_status, array( 'publish', 'private', 'future' ), true ) ) {
			return $data; // La URL ya existe: no se toca.
		}
		// Solo si el slug es el automático; uno escrito a mano se respeta.
		$auto = sanitize_title( $data['post_title'] );
		if ( '' === $auto || ! preg_match( '/^' . preg_quote( $auto, '/' ) . '(-\d+)?$/', $data['post_name'] ) ) {
			return $data;
		}
		$clean = self::strip_stopwords( $auto );
		if ( $clean !== $auto ) {
			$data['post_name'] = wp_unique_post_slug( $clean, $id, 'publish', $data['post_type'], (int) $data['post_parent'] );
		}
		return $data;
	}

	/**
	 * Quita las palabras vacías según el idioma.
	 *
	 * @param string $slug Parte final de la URL.
	 * @return string
	 */
	public static function strip_stopwords( string $slug ): string {
		$stop  = array(
			'es' => 'a al con de del e el en la las lo los o para por que se su sus un una unos unas y',
			'fr' => 'a au aux avec dans de des du en et l la le les ou par pour sur un une d',
			'en' => 'a an and at by for from in of on or the to with',
			'gl' => 'a ao as con da das de do dos e en o os para por un unha',
		);
		$lang  = substr( get_locale(), 0, 2 );
		$words = explode( ' ', $stop[ $lang ] ?? $stop['en'] );
		$kept  = array_values( array_diff( explode( '-', $slug ), (array) apply_filters( 'espx_seo_stopwords', $words, $lang ) ) );
		return count( $kept ) >= 2 ? implode( '-', $kept ) : $slug;
	}

	/* ---------- Contenido eliminado ---------- */

	/**
	 * Recuerda la URL de un contenido retirado para avisar.
	 *
	 * @param int $id Identificador.
	 */
	public static function trashed( int $id ): void {
		if ( 'publish' !== get_post_meta( $id, '_wp_trash_meta_status', true ) || ! is_post_type_viewable( get_post_type( $id ) ) || ! is_admin() ) {
			return;
		}
		$slug              = get_post_meta( $id, '_wp_desired_post_slug', true );
		$post              = clone get_post( $id );
		$post->post_status = 'publish';
		$post->post_name   = $slug ? $slug : $post->post_name;
		$post->filter      = 'sample';
		$path              = Support::path( (string) get_permalink( $post ) );
		if ( '' !== $path && '/' !== $path ) {
			set_transient( 'espx_trash_' . get_current_user_id(), $path, 5 * MINUTE_IN_SECONDS );
		}
	}

	/**
	 * Avisa de que una URL publicada se ha quedado sin destino.
	 */
	public static function trash_notice(): void {
		$key  = 'espx_trash_' . get_current_user_id();
		$path = get_transient( $key );
		if ( $path && current_user_can( \Espx\SEO\Plugin::cap() ) ) {
			delete_transient( $key );
			printf(
				'<div class="notice notice-warning is-dismissible"><p><strong>Espx SEO:</strong> %1$s</p><p><a href="%2$s">%3$s</a></p></div>',
				esc_html( sprintf( /* translators: %s: page path */ __( 'you have removed a published URL (%s). Before leaving it as a 404, check whether it has traffic or links: 301 to the closest match or 410 if there is no replacement.', 'espx-seo' ), $path ) ),
				esc_url( admin_url( 'admin.php?page=espx-seo-redirects&source=' . rawurlencode( $path ) ) ),
				esc_html__( 'Decide its destination', 'espx-seo' )
			);
		}
	}

	/* ---------- 404 ---------- */

	/**
	 * Registra una URL no encontrada.
	 */
	public static function log_404(): void {
		if ( ! is_404() || is_user_logged_in() ) {
			return;
		}
		$path = Support::current_path();
		// Ruido habitual de escáneres y recursos sin interés SEO.
		if ( '' === $path || strlen( $path ) > 191 || preg_match( '#\.(php|env|git|sql|zip|bak|map|ini|asp|aspx|cgi)|/wp-(admin|includes|content/plugins)|/\.#i', $path ) ) {
			return;
		}
		global $wpdb;
		$table    = Support::table( 'notfound' );
		$referrer = wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ?? '' ) ) );
		$referrer = is_array( $referrer ) && isset( $referrer['host'] ) ? substr( $referrer['host'] . ( $referrer['path'] ?? '' ), 0, 191 ) : '';
		$wpdb->query( $wpdb->prepare( "INSERT INTO %i (path, hits, referrer, last_hit) VALUES (%s, 1, %s, %s) ON DUPLICATE KEY UPDATE hits = hits + 1, last_hit = VALUES(last_hit), referrer = IF(VALUES(referrer) = '', referrer, VALUES(referrer))", $table, $path, $referrer, current_time( 'mysql' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
	}
}
