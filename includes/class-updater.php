<?php
/**
 * Actualizaciones desde GitHub.
 *
 * @package EspxSeo
 */

namespace Espx\SEO;

defined( 'ABSPATH' ) || exit;

/**
 * Actualizaciones desde GitHub.
 *
 * WordPress no busca en WordPress.org los plugins con cabecera «Update URI»: pregunta al filtro update_plugins_{dominio}.
 * Aquí se responde con la última versión publicada en el repositorio y WordPress se encarga de instalarla.
 */
final class Updater {

	public const REPO = 'espagnexport/espx-seo';

	private const CACHE = 'espx_seo_release';

	/**
	 * Conecta el módulo con WordPress.
	 */
	public static function register(): void {
		add_filter( 'update_plugins_github.com', array( self::class, 'check' ), 10, 3 );
		add_filter( 'plugins_api', array( self::class, 'details' ), 20, 3 );
		add_filter( 'upgrader_source_selection', array( self::class, 'folder' ), 10, 4 );
	}

	/**
	 * Archivo principal del plugin, relativo a la carpeta de plugins.
	 *
	 * @return string
	 */
	private static function file(): string {
		return plugin_basename( ESPX_SEO_FILE );
	}

	/**
	 * Última versión publicada en GitHub.
	 *
	 * @param bool $fresh Consulta GitHub aunque haya una respuesta reciente.
	 * @return array Con las claves version, package, url, notes y date, o solo error si no se ha podido obtener.
	 */
	public static function release( bool $fresh = false ): array {
		$release = $fresh ? false : get_site_transient( self::CACHE );
		if ( ! is_array( $release ) ) {
			$release = self::fetch();
			// GitHub admite 60 consultas por hora y dirección IP: también se recuerdan los fallos.
			set_site_transient( self::CACHE, $release, isset( $release['error'] ) ? 15 * MINUTE_IN_SECONDS : HOUR_IN_SECONDS );
		}
		return $release;
	}

	/**
	 * Consulta la API de GitHub. No incluye los borradores ni las versiones preliminares.
	 *
	 * @return array
	 */
	private static function fetch(): array {
		$response = wp_remote_get(
			'https://api.github.com/repos/' . self::REPO . '/releases/latest',
			array(
				'timeout' => 15,
				'headers' => array( 'Accept' => 'application/vnd.github+json' ),
			)
		);
		if ( is_wp_error( $response ) ) {
			return array( 'error' => $response->get_error_message() );
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( 200 !== $code || ! is_array( $data ) ) {
			return array( 'error' => 'HTTP ' . $code );
		}
		$tag     = (string) ( $data['tag_name'] ?? '' );
		$version = ltrim( $tag, 'vV' );
		if ( ! preg_match( '/^\d+(\.\d+){1,3}$/', $version ) ) {
			return array( 'error' => $tag );
		}
		$base    = 'https://github.com/' . self::REPO . '/';
		$package = $base . 'archive/refs/tags/' . rawurlencode( $tag ) . '.zip';
		foreach ( (array) ( $data['assets'] ?? array() ) as $asset ) {
			$url = (string) ( $asset['browser_download_url'] ?? '' );
			if ( 'espx-seo.zip' === ( $asset['name'] ?? '' ) && str_starts_with( $url, $base . 'releases/download/' ) ) {
				$package = $url;
			}
		}
		return array(
			'version' => $version,
			'package' => $package,
			'url'     => $base . 'releases/tag/' . rawurlencode( $tag ),
			'notes'   => (string) ( $data['body'] ?? '' ),
			'date'    => (string) ( $data['published_at'] ?? '' ),
		);
	}

	/**
	 * Datos de la versión publicada en el formato que espera WordPress.
	 *
	 * @param array $release Versión publicada.
	 * @return array
	 */
	private static function offer( array $release ): array {
		return array(
			'id'      => 'https://github.com/' . self::REPO,
			'slug'    => 'espx-seo',
			'plugin'  => self::file(),
			'version' => $release['version'],
			'url'     => $release['url'],
			'package' => $release['package'],
		);
	}

	/**
	 * Responde a la comprobación periódica de actualizaciones de WordPress.
	 *
	 * @param mixed  $update Respuesta de otros plugins alojados en GitHub.
	 * @param array  $data   Cabeceras del plugin que se comprueba.
	 * @param string $file   Archivo principal del plugin que se comprueba.
	 * @return mixed
	 */
	public static function check( mixed $update, array $data, string $file ): mixed {
		if ( self::file() !== $file ) {
			return $update;
		}
		$release = self::release();
		return isset( $release['version'] ) ? self::offer( $release ) : $update;
	}

	/**
	 * Comprueba ahora, sin esperar a la revisión periódica, y deja el resultado donde lo busca WordPress.
	 *
	 * @return array Versión publicada o error.
	 */
	public static function refresh(): array {
		$release = self::release( true );
		if ( ! isset( $release['version'] ) ) {
			return $release;
		}
		$file    = self::file();
		$offer   = self::offer( $release );
		$updates = get_site_transient( 'update_plugins' );
		$updates = is_object( $updates ) ? $updates : new \stdClass();
		$is_new  = version_compare( $release['version'], ESPX_SEO_VERSION, '>' );
		$offer   = (object) ( $offer + array( 'new_version' => $release['version'] ) );

		$updates->response  = (array) ( $updates->response ?? array() );
		$updates->no_update = (array) ( $updates->no_update ?? array() );
		unset( $updates->response[ $file ], $updates->no_update[ $file ] );
		if ( $is_new ) {
			$updates->response[ $file ] = $offer;
		} else {
			$updates->no_update[ $file ] = $offer;
		}
		set_site_transient( 'update_plugins', $updates );
		return $release;
	}

	/**
	 * Versión nueva lista para instalar.
	 *
	 * @return string Cadena vacía si no hay ninguna.
	 */
	public static function available(): string {
		$updates = get_site_transient( 'update_plugins' );
		$version = is_object( $updates ) ? (string) ( $updates->response[ self::file() ]->new_version ?? '' ) : '';
		return version_compare( $version, ESPX_SEO_VERSION, '>' ) ? $version : '';
	}

	/**
	 * Dirección que inicia la actualización con el instalador de WordPress.
	 *
	 * @return string
	 */
	public static function link(): string {
		return wp_nonce_url( self_admin_url( 'update.php?action=upgrade-plugin&plugin=' . rawurlencode( self::file() ) ), 'upgrade-plugin_' . self::file() );
	}

	/**
	 * Contenido de la ventana «Ver detalles» de la lista de plugins.
	 *
	 * @param mixed  $result Respuesta previa.
	 * @param string $action Consulta que hace WordPress.
	 * @param object $args   Argumentos de la consulta.
	 * @return mixed
	 */
	public static function details( mixed $result, string $action, object $args ): mixed {
		if ( 'plugin_information' !== $action || 'espx-seo' !== ( $args->slug ?? '' ) ) {
			return $result;
		}
		$release = self::release();
		if ( ! isset( $release['version'] ) ) {
			return $result;
		}
		return (object) array(
			'name'          => 'Espx SEO',
			'slug'          => 'espx-seo',
			'version'       => $release['version'],
			'author'        => '<a href="https://espagnexport.com/">EspagnExport</a>',
			'homepage'      => 'https://github.com/' . self::REPO,
			'last_updated'  => $release['date'],
			'download_link' => $release['package'],
			'sections'      => array( 'changelog' => self::notes( $release['notes'] ) ),
		);
	}

	/**
	 * Convierte en HTML las notas de la versión: párrafos y listas con asterisco o guion.
	 *
	 * @param string $text Notas.
	 * @return string
	 */
	private static function notes( string $text ): string {
		$html = '';
		foreach ( array_filter( array_map( 'trim', explode( "\n", $text ) ) ) as $line ) {
			$html .= preg_match( '/^[*-]\s+(.+)$/', $line, $item ) ? '<li>' . esc_html( $item[1] ) . '</li>' : '<p>' . esc_html( $line ) . '</p>';
		}
		return (string) preg_replace( '#(<li>.*?</li>)(?!<li>)#s', '$1</ul>', (string) preg_replace( '#(?<!</li>)<li>#', '<ul><li>', $html ) );
	}

	/**
	 * Mantiene el nombre de la carpeta: los archivos que genera GitHub traen la versión en ella.
	 *
	 * @param mixed        $source   Carpeta descomprimida.
	 * @param string       $remote   Carpeta temporal que la contiene.
	 * @param \WP_Upgrader $upgrader Instalador.
	 * @param array        $extra    Datos de la operación.
	 * @return mixed
	 */
	public static function folder( mixed $source, string $remote, \WP_Upgrader $upgrader, array $extra = array() ): mixed {
		global $wp_filesystem;
		$name = dirname( self::file() );
		if ( is_wp_error( $source ) || self::file() !== ( $extra['plugin'] ?? '' ) || '.' === $name || basename( $source ) === $name ) {
			return $source;
		}
		$target = trailingslashit( $remote ) . $name;
		return $wp_filesystem->move( untrailingslashit( $source ), $target, true ) ? trailingslashit( $target ) : new \WP_Error( 'espx_folder', __( 'The update folder could not be prepared.', 'espx-seo' ) );
	}
}
