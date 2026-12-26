<?php
/**
 * Redirecciones, mediciones, importación desde otros plugins, copia de ajustes y limpieza.
 *
 * @package EspxSeo
 */

namespace Espx\SEO\Admin;

use Espx\SEO\Fields;
use Espx\SEO\Key_Pages;
use Espx\SEO\Modules\Bots;
use Espx\SEO\Modules\Performance;
use Espx\SEO\Modules\Redirects;
use Espx\SEO\Options;
use Espx\SEO\Support;

defined( 'ABSPATH' ) || exit;

/** Redirecciones, mediciones, importación desde otros plugins, copia de ajustes y limpieza. */
final class Tools {

	/**
	 * Conecta el módulo con WordPress.
	 */
	public static function register(): void {
		foreach ( array( 'redirect_add', 'redirect_delete', 'redirect_import', 'log_clear', 'vitals', 'export', 'import', 'migrate', 'clean' ) as $action ) {
			add_action( 'admin_post_espx_' . $action, array( self::class, $action ) );
		}
	}

	/**
	 * Vuelve a una pantalla del plugin.
	 *
	 * @param string $page Página.
	 */
	private static function back( string $page ): void {
		wp_safe_redirect( admin_url( 'admin.php?page=' . $page ) );
		exit;
	}

	/* ---------- Redirecciones ---------- */

	/**
	 * Pinta la pantalla de redirecciones.
	 */
	public static function redirects(): void {
		global $wpdb;
		Menu::open( 'espx-seo-redirects', 'Redirecciones', '301 para lo permanente, 302 para lo temporal, 410 para lo que se retira sin sustituto. Las cadenas se aplanan solas y los bucles se rechazan.' );
		$source = sanitize_text_field( wp_unslash( $_GET['source'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification -- Solo lectura o comprobado en guard().
		echo '<section class="espx-card"><h2>Nueva regla</h2>';
		Menu::form( 'espx_redirect_add', 'espx-inline' );
		echo '<span><label for="r-source">URL antigua</label><input type="text" id="r-source" name="source" class="regular-text" value="' . esc_attr( $source ) . '" placeholder="/antigua/ o /blog-viejo/*" required></span><span><label for="r-target">Destino</label><input type="text" id="r-target" name="target" class="regular-text" placeholder="/nueva/"></span><span><label for="r-code">Tipo</label><select id="r-code" name="code"><option value="301">301 permanente</option><option value="302">302 temporal</option><option value="307">307 temporal</option><option value="410">410 retirada</option></select></span><button class="button button-primary">Añadir</button></form>';
		echo '<details><summary>Importar varias a la vez</summary>';
		Menu::form( 'espx_redirect_import' );
		echo '<p><label for="r-csv">Una por línea: origen;destino;código</label><textarea id="r-csv" name="csv" rows="5" class="large-text code" placeholder="/antigua/;/nueva/;301"></textarea></p><button class="button">Importar</button></form></details></section>';

		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY hits DESC, id DESC LIMIT 500', Support::table( 'redirects' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
		echo '<section class="espx-card"><h2>Reglas activas</h2>';
		if ( $rows ) {
			echo '<table class="widefat striped"><thead><tr><th>Origen</th><th>Destino</th><th>Tipo</th><th>Visitas</th><th>Última</th><th></th></tr></thead><tbody>';
			foreach ( $rows as $row ) {
				$home = 410 !== (int) $row->code && '/' === Support::path( $row->target );
				echo '<tr><td><code>' . esc_html( $row->source ) . '</code></td><td>' . ( $row->target ? '<code>' . esc_html( $row->target ) . '</code>' : '—' ) . ( $home ? ' <span class="espx-note">Va a la portada: mejor lo más parecido.</span>' : '' ) . '</td><td>' . (int) $row->code . ( 'slug' === $row->origin ? ' (automática)' : '' ) . '</td><td>' . esc_html( number_format_i18n( $row->hits ) ) . '</td><td>' . esc_html( $row->last_hit ? mysql2date( 'j M Y', $row->last_hit ) : '—' ) . '</td><td>';
				Menu::form( 'espx_redirect_delete' );
				echo '<input type="hidden" name="id" value="' . (int) $row->id . '"><button class="button-link espx-danger">Eliminar</button></form></td></tr>';
			}
			echo '</tbody></table>';
		} else {
			echo '<p>Todavía no hay ninguna. Al cambiar la URL de un contenido publicado se creará sola.</p>';
		}
		echo '</section>';

		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY hits DESC, last_hit DESC LIMIT 200', Support::table( 'notfound' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
		echo '<section class="espx-card"><h2>Errores 404</h2>';
		if ( $rows ) {
			echo '<table class="widefat striped"><thead><tr><th>URL</th><th>Visitas</th><th>Enlazada desde</th><th>Última</th><th></th></tr></thead><tbody>';
			foreach ( $rows as $row ) {
				printf( '<tr><td><code>%s</code></td><td>%s</td><td>%s</td><td>%s</td><td><a href="%s">Redirigir</a></td></tr>', esc_html( $row->path ), esc_html( number_format_i18n( $row->hits ) ), esc_html( $row->referrer ? $row->referrer : '—' ), esc_html( mysql2date( 'j M Y', $row->last_hit ) ), esc_url( admin_url( 'admin.php?page=espx-seo-redirects&source=' . rawurlencode( $row->path ) ) ) );
			}
			echo '</tbody></table>';
			Menu::form( 'espx_log_clear' );
			echo '<input type="hidden" name="log" value="notfound"><p><button class="button">Vaciar registro</button></p></form>';
		} else {
			echo '<p>Sin errores registrados.</p>';
		}
		echo '</section>';
		Menu::close();
	}

	/**
	 * Guarda una redirección.
	 */
	public static function redirect_add(): void {
		Menu::guard( 'espx_redirect_add' );
		// phpcs:ignore WordPress.Security -- Nonce comprobado en guard(). Se decodifica antes de sanitizar para no perder los acentos.
		$result = Redirects::save( sanitize_text_field( rawurldecode( wp_unslash( $_POST['source'] ?? '' ) ) ), sanitize_url( wp_unslash( $_POST['target'] ?? '' ) ), absint( $_POST['code'] ?? 301 ) );
		Menu::flash( true === $result ? 'success' : 'error', true === $result ? 'Regla guardada.' : $result );
		self::back( 'espx-seo-redirects' );
	}

	/**
	 * Elimina una redirección.
	 */
	public static function redirect_delete(): void {
		Menu::guard( 'espx_redirect_delete' );
		Redirects::delete( absint( $_POST['id'] ?? 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification -- Solo lectura o comprobado en guard().
		Menu::flash( 'success', 'Regla eliminada.' );
		self::back( 'espx-seo-redirects' );
	}

	/**
	 * Importa varias redirecciones.
	 */
	public static function redirect_import(): void {
		Menu::guard( 'espx_redirect_import' );
		$ok   = 0;
		$fail = array();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) wp_unslash( $_POST['csv'] ?? '' ) ) as $n => $line ) { // phpcs:ignore WordPress.Security -- Nonce comprobado en guard(); cada celda se valida en Redirects::save().
			if ( '' === trim( $line ) ) {
				continue;
			}
			$mark   = false === strpos( $line, ';' ) ? ',' : ';';
			$cell   = array_map( 'trim', str_getcsv( $line, $mark, '"', '' ) );
			$result = Redirects::save( sanitize_text_field( rawurldecode( (string) $cell[0] ) ), (string) ( $cell[1] ?? '' ), Support::either( absint( $cell[2] ?? 301 ), 301 ), 'import' );
			if ( true === $result ) {
				++$ok;
			} else {
				$fail[] = 'línea ' . ( $n + 1 ) . ' (' . $result . ')';
			}
		}
		Menu::flash( $fail ? 'warning' : 'success', $ok . ' reglas importadas.' . ( $fail ? ' Revisa: ' . implode( ' ', array_slice( $fail, 0, 5 ) ) : '' ) );
		self::back( 'espx-seo-redirects' );
	}

	/**
	 * Vacía el registro de 404 o de búsquedas.
	 */
	public static function log_clear(): void {
		Menu::guard( 'espx_log_clear' );
		global $wpdb;
		$log = 'searches' === sanitize_key( $_POST['log'] ?? '' ) ? 'searches' : 'notfound'; // phpcs:ignore WordPress.Security -- Nonce comprobado en guard().
		$wpdb->query( $wpdb->prepare( 'TRUNCATE TABLE %i', Support::table( $log ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
		self::back( 'searches' === $log ? 'espx-seo-stats' : 'espx-seo-redirects' );
	}

	/* ---------- Mediciones ---------- */

	/**
	 * Pinta la pantalla de mediciones.
	 */
	public static function stats(): void {
		global $wpdb;
		Menu::open( 'espx-seo-stats', 'Mediciones', 'Lo que se puede medir desde tu propia web. Las menciones y la cuota de presencia en asistentes hay que revisarlas a mano o con una herramienta externa.' );

		echo '<section class="espx-card"><h2>Core Web Vitals</h2><p class="espx-lead">Objetivos: LCP hasta 2,5 s · INP hasta 200 ms · CLS hasta 0,1. Datos de usuarios reales de Chrome; si la web tiene pocas visitas, solo habrá datos de laboratorio.</p>';
		Menu::form( 'espx_vitals', 'espx-inline' );
		echo '<label class="screen-reader-text" for="v-url">URL</label><input type="text" id="v-url" name="url" class="regular-text" value="' . esc_attr( home_url( '/' ) ) . '"><select name="strategy" aria-label="Dispositivo"><option value="mobile">Móvil</option><option value="desktop">Ordenador</option></select><button class="button">Medir</button></form>';
		$history = array_reverse( (array) get_option( 'espx_seo_vitals', array() ) );
		if ( $history ) {
			echo '<table class="widefat striped"><thead><tr><th>Fecha</th><th>URL</th><th>Dispositivo</th><th>Datos</th><th>LCP</th><th>INP</th><th>CLS</th><th>Puntuación</th></tr></thead><tbody>';
			foreach ( $history as $row ) {
				echo '<tr><td>' . esc_html( wp_date( 'j M Y, H:i', $row['time'] ) ) . '</td><td>' . esc_html( $row['url'] ) . '</td><td>' . ( 'mobile' === $row['strategy'] ? 'Móvil' : 'Ordenador' ) . '</td><td>' . ( $row['field'] ? 'Usuarios reales' : 'Laboratorio' ) . '</td>';
				foreach ( array(
					'lcp' => array( 2.5, ' s', 2 ),
					'inp' => array( 200, ' ms', 0 ),
					'cls' => array( 0.1, '', 2 ),
				) as $key => $limit ) {
					echo '<td>' . ( null === $row[ $key ] ? '—' : '<span class="espx-pill espx-' . ( $row[ $key ] <= $limit[0] ? 'good' : 'bad' ) . '">' . esc_html( number_format_i18n( $row[ $key ], $limit[2] ) . $limit[1] ) . '</span>' ) . '</td>';
				}
				echo '<td>' . (int) $row['score'] . '</td></tr>';
			}
			echo '</tbody></table>';
		}
		echo '</section>';

		$kinds  = array(
			'classic'  => 'Buscador',
			'search'   => 'Búsqueda con IA',
			'user'     => 'A petición de una persona',
			'training' => 'Entrenamiento',
			'referral' => 'Visitas de personas',
		);
		$visits = Bots::totals();
		$orders = Bots::orders();
		echo '<section class="espx-card"><h2>Bots y asistentes, últimos 30 días</h2>';
		if ( $orders ) {
			echo '<p>Pedidos atribuidos a asistentes de IA: <strong>' . (int) $orders['count'] . '</strong>' . ( $orders['count'] ? ' (' . wp_kses_post( wc_price( $orders['total'] ) ) . ')' : '' ) . '.</p>';
		}
		if ( $visits ) {
			echo '<table class="widefat striped"><thead><tr><th>Origen</th><th>Tipo</th><th>Visitas</th><th>Última</th></tr></thead><tbody>';
			foreach ( $visits as $row ) {
				echo '<tr><td>' . esc_html( $row['agent'] ) . '</td><td>' . esc_html( $kinds[ $row['kind'] ] ?? $row['kind'] ) . '</td><td>' . esc_html( number_format_i18n( $row['hits'] ) ) . '</td><td>' . esc_html( mysql2date( 'j M Y', $row['last'] ) ) . '</td></tr>';
			}
			echo '</tbody></table>';
		} else {
			echo '<p>Aún no hay visitas registradas.</p>';
		}
		echo '</section><section class="espx-card"><h2>Buscador interno</h2><p class="espx-lead">Las búsquedas sin resultados son ideas de catálogo, de contenido o de sinónimos.</p>';
		$table = Support::table( 'searches' );
		$rows  = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY (results = 0) DESC, hits DESC LIMIT 100', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
		if ( $rows ) {
			echo '<table class="widefat striped"><thead><tr><th>Búsqueda</th><th>Veces</th><th>Resultados</th><th>Última</th></tr></thead><tbody>';
			foreach ( $rows as $row ) {
				echo '<tr><td>' . esc_html( $row->term ) . '</td><td>' . esc_html( number_format_i18n( $row->hits ) ) . '</td><td>' . ( $row->results ? esc_html( number_format_i18n( $row->results ) ) : '<span class="espx-pill espx-bad">Ninguno</span>' ) . '</td><td>' . esc_html( mysql2date( 'j M Y', $row->last_hit ) ) . '</td></tr>';
			}
			echo '</tbody></table><p><a href="' . esc_url( admin_url( 'admin.php?page=espx-seo-settings&tab=content' ) ) . '">Añadir sinónimos</a></p>';
			Menu::form( 'espx_log_clear' );
			echo '<input type="hidden" name="log" value="searches"><p><button class="button">Vaciar registro</button></p></form>';
		} else {
			echo '<p>Aún no hay búsquedas registradas.</p>';
		}
		echo '</section>';
		Menu::close();
	}

	/**
	 * Mide una URL con PageSpeed Insights.
	 */
	public static function vitals(): void {
		Menu::guard( 'espx_vitals' );
		// phpcs:disable WordPress.Security -- Nonce comprobado en guard().
		$url      = esc_url_raw( wp_unslash( $_POST['url'] ?? '' ) );
		$strategy = 'desktop' === sanitize_key( $_POST['strategy'] ?? '' ) ? 'desktop' : 'mobile';
		// phpcs:enable
		if ( '' === Support::path( $url ) ) {
			Menu::flash( 'error', 'Solo se pueden medir direcciones de este sitio.' );
			self::back( 'espx-seo-stats' );
		}
		$api  = add_query_arg(
			array_filter(
				array(
					'url'      => rawurlencode( $url ),
					'strategy' => $strategy,
					'category' => 'performance',
					'key'      => rawurlencode( (string) Options::get( 'psi_key' ) ),
				)
			),
			'https://www.googleapis.com/pagespeedonline/v5/runPagespeed'
		);
		$http = wp_remote_get( $api, array( 'timeout' => 90 ) );
		$data = is_wp_error( $http ) ? null : json_decode( wp_remote_retrieve_body( $http ), true );
		if ( ! is_array( $data ) || empty( $data['lighthouseResult'] ) ) {
			Menu::flash( 'error', 'PageSpeed Insights no ha respondido: ' . ( is_wp_error( $http ) ? $http->get_error_message() : ( $data['error']['message'] ?? 'inténtalo de nuevo en unos minutos' ) ) );
			self::back( 'espx-seo-stats' );
		}
		$history   = (array) get_option( 'espx_seo_vitals', array() );
		$history[] = self::parse_vitals( $data, $url, $strategy );
		update_option( 'espx_seo_vitals', array_slice( $history, -50 ), false );
		self::back( 'espx-seo-stats' );
	}

	/**
	 * Extrae las métricas de la respuesta de PageSpeed Insights.
	 *
	 * @param array  $data     Datos.
	 * @param string $url      Dirección de la página.
	 * @param string $strategy Dispositivo: mobile o desktop.
	 * @return array
	 */
	public static function parse_vitals( array $data, string $url, string $strategy ): array {
		$field = $data['loadingExperience']['metrics'] ?? array();
		$lab   = $data['lighthouseResult']['audits'] ?? array();
		$real  = ! empty( $field ) && empty( $data['loadingExperience']['origin_fallback'] );
		$p     = static fn( string $key ) => isset( $field[ $key ]['percentile'] ) ? (float) $field[ $key ]['percentile'] : null;
		$l     = static fn( string $key ) => isset( $lab[ $key ]['numericValue'] ) ? (float) $lab[ $key ]['numericValue'] : null;
		$lcp   = $real ? $p( 'LARGEST_CONTENTFUL_PAINT_MS' ) : $l( 'largest-contentful-paint' );
		$cls   = $real ? $p( 'CUMULATIVE_LAYOUT_SHIFT_SCORE' ) : $l( 'cumulative-layout-shift' );
		return array(
			'time'     => time(),
			'url'      => $url,
			'strategy' => $strategy,
			'field'    => $real,
			'lcp'      => null === $lcp ? null : $lcp / 1000,
			'inp'      => $real ? $p( 'INTERACTION_TO_NEXT_PAINT' ) : null, // No existe en laboratorio.
			'cls'      => null === $cls ? null : ( $real ? $cls / 100 : $cls ),
			'score'    => (int) round( 100 * (float) ( $data['lighthouseResult']['categories']['performance']['score'] ?? 0 ) ),
		);
	}

	/* ---------- Herramientas ---------- */

	/**
	 * Pinta la pantalla de herramientas.
	 */
	public static function tools(): void {
		Menu::open( 'espx-seo-tools', 'Herramientas' );
		echo '<section class="espx-card"><h2>Importar desde otro plugin SEO</h2><p class="espx-lead">Copia títulos, descripciones, palabras clave, canonical y noindex de Yoast SEO o Rank Math. No pisa lo que ya tengas aquí ni borra nada del otro plugin.</p>';
		Menu::form( 'espx_migrate', 'espx-inline' );
		echo '<select name="from" aria-label="Plugin de origen"><option value="yoast">Yoast SEO</option><option value="rankmath">Rank Math</option></select><button class="button">Importar</button></form></section>';

		$pending = Performance::pending();
		echo '<section class="espx-card"><h2>Limpiar la base de datos</h2><p>Hay ' . (int) $pending['transients'] . ' transitorios caducados, ' . (int) $pending['revision'] . ' revisiones sobrantes, ' . (int) $pending['spam'] . ' comentarios en spam o papelera y ' . (int) $pending['drafts'] . ' borradores automáticos (hasta 500 por tipo en cada pasada).</p>';
		Menu::form( 'espx_clean' );
		echo '<p><label><input type="checkbox" name="backup" value="1" required> Tengo una copia de seguridad reciente</label></p><button class="button">Limpiar ahora</button></form></section>';

		echo '<section class="espx-card"><h2>Copiar los ajustes a otra web</h2>';
		Menu::form( 'espx_export' );
		echo '<button class="button">Descargar ajustes</button></form>';
		echo '<form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="espx_import">';
		wp_nonce_field( 'espx_import' );
		echo '<p><label for="t-file">Archivo de ajustes (.json)</label><br><input type="file" id="t-file" name="file" accept=".json,application/json" required></p><button class="button">Cargar y sustituir</button></form></section>';

		$codes = array(
			'[espx_breadcrumbs]'                         => 'Migas de pan',
			'[espx_faq]'                                 => 'Preguntas frecuentes del contenido o la categoría actual',
			'[espx_summary]'                             => 'Bloque «En resumen» del producto',
			'[espx_compare ids="12,15,SKU-3"]'           => 'Tabla comparativa de 2 a 4 productos',
			'[espx_selection by="popularity" limit="4"]' => 'Selección: popularity, rating, date o sale',
			'[espx_products ids="12,15"]'                => 'Tarjetas de producto dentro de un artículo',
			'[espx_related]'                             => 'Categorías relacionadas',
			'[espx_links]'                               => 'Búsquedas populares de la categoría',
			'[espx_guide]'                               => 'Guía de la categoría',
			'[espx_alternatives]'                        => 'Alternativas a un producto agotado',
			'[espx_trust]'                               => 'Garantías de la tienda',
			'[espx_author]'                              => 'Caja de autor',
			'[espx_updated]'                             => 'Fecha de actualización',
			'[espx_nap]'                                 => 'Nombre, dirección y teléfono de la empresa',
			'[espx_campaigns]'                           => 'Enlaces a las campañas recurrentes, para el pie',
			'[espx_sitemap]'                             => 'Mapa del sitio en HTML',
		);
		echo '<section class="espx-card"><h2>Shortcodes</h2><p class="espx-lead">Para Elementor, temas de bloques o cualquier punto del contenido.</p><table class="widefat striped"><tbody>';
		foreach ( $codes as $code => $text ) {
			echo '<tr><td><code>' . esc_html( $code ) . '</code></td><td>' . esc_html( $text ) . '</td></tr>';
		}
		echo '</tbody></table></section>';
		Menu::close();
	}

	/**
	 * Limpia la base de datos.
	 */
	public static function clean(): void {
		Menu::guard( 'espx_clean' );
		if ( empty( $_POST['backup'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- Solo lectura o comprobado en guard().
			Menu::flash( 'error', 'Haz primero una copia de seguridad.' );
		} else {
			Menu::flash( 'success', array_sum( Performance::clean() ) . ' elementos eliminados.' );
		}
		self::back( 'espx-seo-tools' );
	}

	/**
	 * Descarga los ajustes.
	 */
	public static function export(): void {
		Menu::guard( 'espx_export' );
		$data = Options::all();
		unset( $data['psi_key'] ); // Las claves no viajan en el archivo.
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="espx-seo-ajustes.json"' );
		echo wp_json_encode(
			array(
				'plugin'  => 'espx-seo',
				'version' => ESPX_SEO_VERSION,
				'options' => $data,
			),
			JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
		); // phpcs:ignore WordPress.Security.EscapeOutput -- Los atributos ya están escapados.
		exit;
	}

	/**
	 * Carga los ajustes desde un archivo.
	 */
	public static function import(): void {
		Menu::guard( 'espx_import' );
		$file = $_FILES['file']['tmp_name'] ?? ''; // phpcs:ignore WordPress.Security -- Nonce comprobado en guard().
		$data = is_uploaded_file( $file ) && filesize( $file ) < MB_IN_BYTES ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions -- Escritura directa de un flujo propio.
		if ( ! is_array( $data ) || 'espx-seo' !== ( $data['plugin'] ?? '' ) || ! is_array( $data['options'] ?? null ) ) {
			Menu::flash( 'error', 'El archivo no es una copia de ajustes de Espx SEO.' );
			self::back( 'espx-seo-tools' );
		}
		$clean = array();
		foreach ( Fields::tabs() as $tab ) {
			$clean += Menu::sanitize_all( $tab['fields'], $data['options'] );
		}
		// Las páginas no coinciden entre webs.
		unset( $clean['noindex_pages'] );
		foreach ( array_keys( Key_Pages::all() ) as $key ) {
			unset( $clean[ 'page_' . $key ] );
		}
		Options::update( $clean );
		update_option( 'espx_seo_flush', 1 );
		Menu::flash( 'success', 'Ajustes cargados. Revisa los datos de empresa y vuelve a elegir las páginas legales y las páginas clave.' );
		self::back( 'espx-seo-tools' );
	}

	/**
	 * Atiende la importación desde otro plugin SEO.
	 */
	public static function migrate(): void {
		Menu::guard( 'espx_migrate' );
		$from  = 'rankmath' === sanitize_key( $_POST['from'] ?? '' ) ? 'rankmath' : 'yoast'; // phpcs:ignore WordPress.Security -- Nonce comprobado en guard().
		$count = self::run_migration( $from );
		Menu::flash( $count ? 'success' : 'warning', $count ? $count . ' campos importados.' : 'No se han encontrado datos nuevos que importar.' );
		self::back( 'espx-seo-tools' );
	}

	/**
	 * Convierte las variables del otro plugin a las nuestras y descarta las que no existen aquí.
	 *
	 * @param string $text Texto.
	 * @return string
	 */
	public static function convert( string $text ): string {
		$text = str_replace( '%%', '%', $text );
		$text = str_replace(
			array( '%term_title%', '%category_title%', '%primary_category%', '%currentyear%', '%currentmonth%', '%sitetitle%', '%wc_price%', '%wc_brand%', '%term_description%', '%excerpt_only%', '%seo_title%' ),
			array( '%term%', '%term%', '%category%', '%year%', '%month%', '%sitename%', '%price%', '%brand%', '%excerpt%', '%excerpt%', '%title%' ),
			$text
		);
		$text = preg_replace_callback( '/%([a-z_]+)(\([^)]*\))?%/', static fn( $m ) => in_array( $m[1], array( 'title', 'term', 'sitename', 'sep', 'category', 'brand', 'price', 'count', 'brands', 'benefit', 'excerpt', 'year', 'month' ), true ) ? '%' . $m[1] . '%' : '', $text );
		return trim( preg_replace( '/\s+/', ' ', $text ) );
	}

	/**
	 * Copia los datos de otro plugin SEO.
	 *
	 * @param string $from Plugin de origen.
	 * @return int
	 */
	public static function run_migration( string $from ): int {
		global $wpdb;
		$count  = 0;
		$put    = static function ( string $kind, int $id, string $key, mixed $value ) use ( &$count ): void {
			$value = match ( $key ) {
				'title', 'desc' => self::convert( (string) $value ),
				'kw'            => trim( explode( ',', (string) $value )[0] ),
				'canonical'     => esc_url_raw( (string) $value ),
				default         => $value,
			};
			if ( '' !== $value && '' === Support::meta( $kind, $id, $key ) ) {
				Metabox::store( $kind, $id, $key, $value );
				++$count;
			}
		};
		$maps   = array(
			'yoast'    => array(
				'_yoast_wpseo_title'               => 'title',
				'_yoast_wpseo_metadesc'            => 'desc',
				'_yoast_wpseo_focuskw'             => 'kw',
				'_yoast_wpseo_canonical'           => 'canonical',
				'_yoast_wpseo_meta-robots-noindex' => 'robots',
			),
			'rankmath' => array(
				'rank_math_title'         => 'title',
				'rank_math_description'   => 'desc',
				'rank_math_focus_keyword' => 'kw',
				'rank_math_canonical_url' => 'canonical',
				'rank_math_robots'        => 'robots',
			),
		);
		$robots = static function ( mixed $value ): string {
			$value = maybe_unserialize( $value );
			if ( is_array( $value ) ) {
				return in_array( 'noindex', $value, true ) ? 'noindex' : '';
			}
			return in_array( (string) $value, array( '1', 'noindex' ), true ) ? 'noindex' : ( in_array( (string) $value, array( '2', 'index' ), true ) ? 'index' : '' );
		};
		$tables = array( array( 'post', $wpdb->postmeta, 'post_id' ) );
		if ( 'rankmath' === $from ) {
			$tables[] = array( 'term', $wpdb->termmeta, 'term_id' );
		}
		foreach ( $tables as list( $kind, $table, $column ) ) {
			foreach ( $maps[ $from ] as $old => $new ) {
				$last = 0;
				do {
					$rows = $wpdb->get_results( $wpdb->prepare( "SELECT meta_id, %i id, meta_value FROM %i WHERE meta_key = %s AND meta_value <> '' AND meta_id > %d ORDER BY meta_id LIMIT 500", $column, $table, $old, $last ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
					foreach ( $rows as $row ) {
						$last = (int) $row->meta_id;
						$put( $kind, (int) $row->id, $new, 'robots' === $new ? $robots( $row->meta_value ) : $row->meta_value );
					}
					$more = 500 === count( $rows );
				} while ( $more );
			}
		}
		if ( 'yoast' === $from ) {
			foreach ( (array) get_option( 'wpseo_taxonomy_meta', array() ) as $terms ) {
				foreach ( (array) $terms as $id => $data ) {
					foreach ( array(
						'wpseo_title'     => 'title',
						'wpseo_desc'      => 'desc',
						'wpseo_focuskw'   => 'kw',
						'wpseo_canonical' => 'canonical',
						'wpseo_noindex'   => 'robots',
					) as $old => $new ) {
						if ( ! empty( $data[ $old ] ) ) {
							$put( 'term', (int) $id, $new, 'robots' === $new ? $robots( $data[ $old ] ) : $data[ $old ] );
						}
					}
				}
			}
		}
		return $count;
	}
}
