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
use Espx\SEO\Updater;

defined( 'ABSPATH' ) || exit;

/** Redirecciones, mediciones, importación desde otros plugins, copia de ajustes y limpieza. */
final class Tools {

	/**
	 * Conecta el módulo con WordPress.
	 */
	public static function register(): void {
		foreach ( array( 'redirect_add', 'redirect_delete', 'redirect_import', 'log_clear', 'vitals', 'export', 'import', 'migrate', 'clean', 'update_check' ) as $action ) {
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
		Menu::open( 'espx-seo-redirects', __( 'Redirects', 'espx-seo' ), __( '301 for permanent, 302 for temporary, 410 for content removed with no replacement. Chains are flattened automatically and loops are rejected.', 'espx-seo' ) );
		$source = sanitize_text_field( wp_unslash( $_GET['source'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification -- Solo lectura o comprobado en guard().
		echo '<section class="espx-card"><h2>' . esc_html__( 'New rule', 'espx-seo' ) . '</h2>';
		Menu::form( 'espx_redirect_add', 'espx-inline' );
		echo '<span><label for="r-source">' . esc_html__( 'Old URL', 'espx-seo' ) . '</label><input type="text" id="r-source" name="source" class="regular-text" value="' . esc_attr( $source ) . '" placeholder="' . esc_attr__( '/old/ or /old-blog/*', 'espx-seo' ) . '" required></span><span><label for="r-target">' . esc_html__( 'Destination', 'espx-seo' ) . '</label><input type="text" id="r-target" name="target" class="regular-text" placeholder="/nueva/"></span><span><label for="r-code">' . esc_html__( 'Type', 'espx-seo' ) . '</label><select id="r-code" name="code"><option value="301">' . esc_html__( '301 permanent', 'espx-seo' ) . '</option><option value="302">' . esc_html__( '302 temporary', 'espx-seo' ) . '</option><option value="307">' . esc_html__( '307 temporary', 'espx-seo' ) . '</option><option value="410">' . esc_html__( '410 removed', 'espx-seo' ) . '</option></select></span><button class="button button-primary">' . esc_html__( 'Add', 'espx-seo' ) . '</button></form>';
		echo '<details><summary>' . esc_html__( 'Import several at once', 'espx-seo' ) . '</summary>';
		Menu::form( 'espx_redirect_import' );
		echo '<p><label for="r-csv">' . esc_html__( 'One per line: source;destination;code', 'espx-seo' ) . '</label><textarea id="r-csv" name="csv" rows="5" class="large-text code" placeholder="/antigua/;/nueva/;301"></textarea></p><button class="button">' . esc_html__( 'Import', 'espx-seo' ) . '</button></form></details></section>';

		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY hits DESC, id DESC LIMIT 500', Support::table( 'redirects' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
		echo '<section class="espx-card"><h2>' . esc_html__( 'Active rules', 'espx-seo' ) . '</h2>';
		if ( $rows ) {
			echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Source', 'espx-seo' ) . '</th><th>' . esc_html__( 'Destination', 'espx-seo' ) . '</th><th>' . esc_html__( 'Type', 'espx-seo' ) . '</th><th>' . esc_html__( 'Visits', 'espx-seo' ) . '</th><th>' . esc_html__( 'Last seen', 'espx-seo' ) . '</th><th></th></tr></thead><tbody>';
			foreach ( $rows as $row ) {
				$home = 410 !== (int) $row->code && '/' === Support::path( $row->target );
				echo '<tr><td><code>' . esc_html( $row->source ) . '</code></td><td>' . ( $row->target ? '<code>' . esc_html( $row->target ) . '</code>' : '—' ) . ( $home ? ' <span class="espx-note">' . esc_html__( 'It goes to the home page: the closest match is better.', 'espx-seo' ) . '</span>' : '' ) . '</td><td>' . (int) $row->code . ( 'slug' === $row->origin ? ' (' . esc_html__( 'automatic', 'espx-seo' ) . ')' : '' ) . '</td><td>' . esc_html( number_format_i18n( $row->hits ) ) . '</td><td>' . esc_html( $row->last_hit ? mysql2date( 'j M Y', $row->last_hit ) : '—' ) . '</td><td>';
				Menu::form( 'espx_redirect_delete' );
				echo '<input type="hidden" name="id" value="' . (int) $row->id . '"><button class="button-link espx-danger">' . esc_html__( 'Delete', 'espx-seo' ) . '</button></form></td></tr>';
			}
			echo '</tbody></table>';
		} else {
			echo '<p>' . esc_html__( 'There are none yet. One is created automatically when the URL of published content changes.', 'espx-seo' ) . '</p>';
		}
		echo '</section>';

		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY hits DESC, last_hit DESC LIMIT 200', Support::table( 'notfound' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
		echo '<section class="espx-card"><h2>' . esc_html__( '404 errors', 'espx-seo' ) . '</h2>';
		if ( $rows ) {
			echo '<table class="widefat striped"><thead><tr><th>URL</th><th>' . esc_html__( 'Visits', 'espx-seo' ) . '</th><th>' . esc_html__( 'Linked from', 'espx-seo' ) . '</th><th>' . esc_html__( 'Last seen', 'espx-seo' ) . '</th><th></th></tr></thead><tbody>';
			foreach ( $rows as $row ) {
				printf( '<tr><td><code>%s</code></td><td>%s</td><td>%s</td><td>%s</td><td><a href="%s">' . esc_html__( 'Redirect', 'espx-seo' ) . '</a></td></tr>', esc_html( $row->path ), esc_html( number_format_i18n( $row->hits ) ), esc_html( $row->referrer ? $row->referrer : '—' ), esc_html( mysql2date( 'j M Y', $row->last_hit ) ), esc_url( admin_url( 'admin.php?page=espx-seo-redirects&source=' . rawurlencode( $row->path ) ) ) );
			}
			echo '</tbody></table>';
			Menu::form( 'espx_log_clear' );
			echo '<input type="hidden" name="log" value="notfound"><p><button class="button">' . esc_html__( 'Clear log', 'espx-seo' ) . '</button></p></form>';
		} else {
			echo '<p>' . esc_html__( 'No errors on record.', 'espx-seo' ) . '</p>';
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
		Menu::flash( true === $result ? 'success' : 'error', true === $result ? __( 'Rule saved.', 'espx-seo' ) : $result );
		self::back( 'espx-seo-redirects' );
	}

	/**
	 * Elimina una redirección.
	 */
	public static function redirect_delete(): void {
		Menu::guard( 'espx_redirect_delete' );
		Redirects::delete( absint( $_POST['id'] ?? 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification -- Solo lectura o comprobado en guard().
		Menu::flash( 'success', __( 'Rule deleted.', 'espx-seo' ) );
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
				$fail[] = sprintf( /* translators: 1: line number, 2: error message */ __( 'line %1$d: %2$s', 'espx-seo' ), $n + 1, $result );
			}
		}
		Menu::flash( $fail ? 'warning' : 'success', sprintf( /* translators: %d: number of rules */ _n( '%d rule imported.', '%d rules imported.', $ok, 'espx-seo' ), $ok ) . ( $fail ? ' ' . sprintf( /* translators: %s: list of errors */ __( 'Check: %s', 'espx-seo' ), implode( ' ', array_slice( $fail, 0, 5 ) ) ) : '' ) );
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
		Menu::open( 'espx-seo-stats', __( 'Measurements', 'espx-seo' ), __( 'What can be measured from your own website. Mentions and share of presence in assistants have to be checked by hand or with an external tool.', 'espx-seo' ) );

		echo '<section class="espx-card"><h2>Core Web Vitals</h2><p class="espx-lead">' . esc_html__( 'Targets: LCP up to 2.5 s · INP up to 200 ms · CLS up to 0.1. Data from real Chrome users; if the website has few visits, only lab data will be available.', 'espx-seo' ) . '</p>';
		Menu::form( 'espx_vitals', 'espx-inline' );
		echo '<label class="screen-reader-text" for="v-url">URL</label><input type="text" id="v-url" name="url" class="regular-text" value="' . esc_attr( home_url( '/' ) ) . '"><select name="strategy" aria-label="' . esc_attr__( 'Device', 'espx-seo' ) . '"><option value="mobile">' . esc_html__( 'Mobile', 'espx-seo' ) . '</option><option value="desktop">' . esc_html__( 'Desktop', 'espx-seo' ) . '</option></select><button class="button">' . esc_html__( 'Measure', 'espx-seo' ) . '</button></form>';
		$history = array_reverse( (array) get_option( 'espx_seo_vitals', array() ) );
		if ( $history ) {
			echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Date', 'espx-seo' ) . '</th><th>URL</th><th>' . esc_html__( 'Device', 'espx-seo' ) . '</th><th>' . esc_html__( 'Data', 'espx-seo' ) . '</th><th>LCP</th><th>INP</th><th>CLS</th><th>' . esc_html__( 'Score', 'espx-seo' ) . '</th></tr></thead><tbody>';
			foreach ( $history as $row ) {
				echo '<tr><td>' . esc_html( wp_date( 'j M Y, H:i', $row['time'] ) ) . '</td><td>' . esc_html( $row['url'] ) . '</td><td>' . ( 'mobile' === $row['strategy'] ? esc_html__( 'Mobile', 'espx-seo' ) : esc_html__( 'Desktop', 'espx-seo' ) ) . '</td><td>' . ( $row['field'] ? esc_html__( 'Real users', 'espx-seo' ) : esc_html__( 'Lab', 'espx-seo' ) ) . '</td>';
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
			'classic'  => __( 'Search engine', 'espx-seo' ),
			'search'   => __( 'AI search', 'espx-seo' ),
			'user'     => __( 'At a person’s request', 'espx-seo' ),
			'training' => __( 'Training', 'espx-seo' ),
			'referral' => __( 'Visits from people', 'espx-seo' ),
		);
		$visits = Bots::totals();
		$orders = Bots::orders();
		echo '<section class="espx-card"><h2>' . esc_html__( 'Bots and assistants, last 30 days', 'espx-seo' ) . '</h2>';
		if ( $orders ) {
			echo '<p>' . esc_html__( 'Orders attributed to AI assistants:', 'espx-seo' ) . ' <strong>' . (int) $orders['count'] . '</strong>' . ( $orders['count'] ? ' (' . wp_kses_post( wc_price( $orders['total'] ) ) . ')' : '' ) . '.</p>';
		}
		if ( $visits ) {
			echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Source', 'espx-seo' ) . '</th><th>' . esc_html__( 'Type', 'espx-seo' ) . '</th><th>' . esc_html__( 'Visits', 'espx-seo' ) . '</th><th>' . esc_html__( 'Last seen', 'espx-seo' ) . '</th></tr></thead><tbody>';
			foreach ( $visits as $row ) {
				echo '<tr><td>' . esc_html( $row['agent'] ) . '</td><td>' . esc_html( $kinds[ $row['kind'] ] ?? $row['kind'] ) . '</td><td>' . esc_html( Bots::visits_text( $row ) ) . '</td><td>' . esc_html( mysql2date( 'j M Y', $row['last'] ) ) . '</td></tr>';
			}
			echo '</tbody></table><p class="espx-help">' . esc_html__( '“Verified” means that the visit comes from an address published by the company. If your website is behind a CDN or proxy, the count may be zero even though the visits are real.', 'espx-seo' ) . '</p>';
		} else {
			echo '<p>' . esc_html__( 'No visits recorded yet.', 'espx-seo' ) . '</p>';
		}
		echo '</section><section class="espx-card"><h2>' . esc_html__( 'Site search', 'espx-seo' ) . '</h2><p class="espx-lead">' . esc_html__( 'Searches with no results are ideas for the catalog, content or synonyms.', 'espx-seo' ) . '</p>';
		$table = Support::table( 'searches' );
		$rows  = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY (results = 0) DESC, hits DESC LIMIT 100', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
		if ( $rows ) {
			echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Search term', 'espx-seo' ) . '</th><th>' . esc_html__( 'Times', 'espx-seo' ) . '</th><th>' . esc_html__( 'Results', 'espx-seo' ) . '</th><th>' . esc_html__( 'Last seen', 'espx-seo' ) . '</th></tr></thead><tbody>';
			foreach ( $rows as $row ) {
				echo '<tr><td>' . esc_html( $row->term ) . '</td><td>' . esc_html( number_format_i18n( $row->hits ) ) . '</td><td>' . ( $row->results ? esc_html( number_format_i18n( $row->results ) ) : '<span class="espx-pill espx-bad">' . esc_html__( 'None', 'espx-seo' ) . '</span>' ) . '</td><td>' . esc_html( mysql2date( 'j M Y', $row->last_hit ) ) . '</td></tr>';
			}
			echo '</tbody></table><p><a href="' . esc_url( admin_url( 'admin.php?page=espx-seo-settings&tab=content' ) ) . '">' . esc_html__( 'Add synonyms', 'espx-seo' ) . '</a></p>';
			Menu::form( 'espx_log_clear' );
			echo '<input type="hidden" name="log" value="searches"><p><button class="button">' . esc_html__( 'Clear log', 'espx-seo' ) . '</button></p></form>';
		} else {
			echo '<p>' . esc_html__( 'No searches recorded yet.', 'espx-seo' ) . '</p>';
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
			Menu::flash( 'error', __( 'Only addresses on this site can be measured.', 'espx-seo' ) );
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
		if ( 429 === (int) ( $data['error']['code'] ?? 0 ) ) {
			Menu::flash(
				'error',
				'' === (string) Options::get( 'psi_key' )
					? __( 'The free quota that Google shares among all users without a key has run out for today. Create your own free key in Google Cloud and enter it in Settings → Performance → PageSpeed Insights API key.', 'espx-seo' )
					: __( 'Your Google key has reached its quota. Try again later or check the quota in Google Cloud.', 'espx-seo' )
			);
			self::back( 'espx-seo-stats' );
		}
		if ( ! is_array( $data ) || empty( $data['lighthouseResult'] ) ) {
			Menu::flash( 'error', sprintf( /* translators: %s: error message */ __( 'PageSpeed Insights did not respond: %s', 'espx-seo' ), is_wp_error( $http ) ? $http->get_error_message() : ( $data['error']['message'] ?? __( 'try again in a few minutes', 'espx-seo' ) ) ) );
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
		Menu::open( 'espx-seo-tools', __( 'Tools', 'espx-seo' ) );
		self::version();

		echo '<section class="espx-card"><h2>' . esc_html__( 'Import from another SEO plugin', 'espx-seo' ) . '</h2><p class="espx-lead">' . esc_html__( 'Copies titles, descriptions, keywords, canonicals and noindex from Yoast SEO or Rank Math. It doesn’t overwrite what you already have here or delete anything from the other plugin.', 'espx-seo' ) . '</p>';
		Menu::form( 'espx_migrate', 'espx-inline' );
		echo '<select name="from" aria-label="' . esc_attr__( 'Source plugin', 'espx-seo' ) . '"><option value="yoast">Yoast SEO</option><option value="rankmath">Rank Math</option></select><button class="button">' . esc_html__( 'Import', 'espx-seo' ) . '</button></form></section>';

		$pending = Performance::pending();
		echo '<section class="espx-card"><h2>' . esc_html__( 'Clean the database', 'espx-seo' ) . '</h2><p>' . esc_html( sprintf( /* translators: 1: transients, 2: revisions, 3: comments, 4: drafts */ __( 'Expired transients: %1$d. Surplus revisions: %2$d. Comments in spam or trash: %3$d. Auto-drafts: %4$d. Up to 500 of each type are deleted per run.', 'espx-seo' ), $pending['transients'], $pending['revision'], $pending['spam'], $pending['drafts'] ) ) . '</p>';
		Menu::form( 'espx_clean' );
		echo '<p><label><input type="checkbox" name="backup" value="1" required> ' . esc_html__( 'I have a recent backup', 'espx-seo' ) . '</label></p><button class="button">' . esc_html__( 'Clean now', 'espx-seo' ) . '</button></form></section>';

		echo '<section class="espx-card"><h2>' . esc_html__( 'Copy the settings to another website', 'espx-seo' ) . '</h2>';
		Menu::form( 'espx_export' );
		echo '<button class="button">' . esc_html__( 'Download settings', 'espx-seo' ) . '</button></form>';
		echo '<form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="espx_import">';
		wp_nonce_field( 'espx_import' );
		echo '<p><label for="t-file">' . esc_html__( 'Settings file (.json)', 'espx-seo' ) . '</label><br><input type="file" id="t-file" name="file" accept=".json,application/json" required></p><button class="button">' . esc_html__( 'Load and replace', 'espx-seo' ) . '</button></form></section>';

		$codes = array(
			'[espx_breadcrumbs]'                         => __( 'Breadcrumbs', 'espx-seo' ),
			'[espx_faq]'                                 => __( 'FAQs of the current content or category', 'espx-seo' ),
			'[espx_summary]'                             => __( '“In short” block of the product', 'espx-seo' ),
			'[espx_compare ids="12,15,SKU-3"]'           => __( 'Comparison table of 2 to 4 products', 'espx-seo' ),
			'[espx_selection by="popularity" limit="4"]' => __( 'Selection: popularity, rating, date or sale', 'espx-seo' ),
			'[espx_products ids="12,15"]'                => __( 'Product cards inside an article', 'espx-seo' ),
			'[espx_related]'                             => __( 'Related categories', 'espx-seo' ),
			'[espx_links]'                               => __( 'Popular searches of the category', 'espx-seo' ),
			'[espx_guide]'                               => __( 'Category guide', 'espx-seo' ),
			'[espx_alternatives]'                        => __( 'Alternatives to an out-of-stock product', 'espx-seo' ),
			'[espx_trust]'                               => __( 'Store guarantees', 'espx-seo' ),
			'[espx_author]'                              => __( 'Author box', 'espx-seo' ),
			'[espx_updated]'                             => __( 'Update date', 'espx-seo' ),
			'[espx_nap]'                                 => __( 'Company name, address and phone', 'espx-seo' ),
			'[espx_campaigns]'                           => __( 'Links to recurring campaigns, for the footer', 'espx-seo' ),
			'[espx_sitemap]'                             => __( 'HTML sitemap', 'espx-seo' ),
		);
		echo '<section class="espx-card"><h2>Shortcodes</h2><p class="espx-lead">' . esc_html__( 'For Elementor, block themes or anywhere in the content.', 'espx-seo' ) . '</p><table class="widefat striped"><tbody>';
		foreach ( $codes as $code => $text ) {
			echo '<tr><td><code>' . esc_html( $code ) . '</code></td><td>' . esc_html( $text ) . '</td></tr>';
		}
		echo '</tbody></table></section>';
		Menu::close();
	}

	/**
	 * Versión instalada y botones para comprobar y actualizar.
	 */
	private static function version(): void {
		$new = Updater::available();
		echo '<section class="espx-card"><h2>' . esc_html__( 'Plugin version', 'espx-seo' ) . '</h2><p>' . esc_html( sprintf( /* translators: %s: version number */ __( 'Installed version: %s.', 'espx-seo' ), ESPX_SEO_VERSION ) );
		if ( '' !== $new ) {
			echo ' <strong>' . esc_html( sprintf( /* translators: %s: version number */ __( 'Version %s is available.', 'espx-seo' ), $new ) ) . '</strong> <a href="' . esc_url( 'https://github.com/' . Updater::REPO . '/releases' ) . '" target="_blank">' . esc_html__( 'See what’s new', 'espx-seo' ) . '</a>';
		}
		echo '</p>';
		if ( ! current_user_can( 'update_plugins' ) ) {
			echo '<p>' . esc_html__( 'Your user can’t update plugins on this website.', 'espx-seo' ) . '</p></section>';
			return;
		}
		Menu::form( 'espx_update_check' );
		if ( '' !== $new ) {
			echo '<a class="button button-primary" href="' . esc_url( Updater::link() ) . '">' . esc_html__( 'Update now', 'espx-seo' ) . '</a> ';
		}
		echo '<button class="button">' . esc_html__( 'Check for updates', 'espx-seo' ) . '</button></form></section>';
	}

	/**
	 * Busca una versión nueva en GitHub.
	 */
	public static function update_check(): void {
		Menu::guard( 'espx_update_check' );
		if ( ! current_user_can( 'update_plugins' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'espx-seo' ), 403 );
		}
		$release = Updater::refresh();
		if ( isset( $release['error'] ) ) {
			$text = 'HTTP 404' === $release['error']
				? __( 'There are no versions published on GitHub yet.', 'espx-seo' )
				: sprintf( /* translators: %s: error message */ __( 'The version on GitHub could not be checked: %s', 'espx-seo' ), $release['error'] );
			Menu::flash( 'error', $text );
		} elseif ( '' !== Updater::available() ) {
			Menu::flash( 'info', sprintf( /* translators: %s: version number */ __( 'Version %s is available.', 'espx-seo' ), $release['version'] ) );
		} else {
			Menu::flash( 'success', __( 'You have the latest version.', 'espx-seo' ) );
		}
		self::back( 'espx-seo-tools' );
	}

	/**
	 * Limpia la base de datos.
	 */
	public static function clean(): void {
		Menu::guard( 'espx_clean' );
		if ( empty( $_POST['backup'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- Solo lectura o comprobado en guard().
			Menu::flash( 'error', __( 'Make a backup first.', 'espx-seo' ) );
		} else {
			Menu::flash( 'success', sprintf( /* translators: %d: number of items */ __( 'Items deleted: %d.', 'espx-seo' ), array_sum( Performance::clean() ) ) );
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
		header( 'Content-Disposition: attachment; filename="espx-seo-settings.json"' );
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
			Menu::flash( 'error', __( 'The file is not an Espx SEO settings copy.', 'espx-seo' ) );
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
		Menu::flash( 'success', __( 'Settings loaded. Check the company details and choose the legal pages and key pages again.', 'espx-seo' ) );
		self::back( 'espx-seo-tools' );
	}

	/**
	 * Atiende la importación desde otro plugin SEO.
	 */
	public static function migrate(): void {
		Menu::guard( 'espx_migrate' );
		$from  = 'rankmath' === sanitize_key( $_POST['from'] ?? '' ) ? 'rankmath' : 'yoast'; // phpcs:ignore WordPress.Security -- Nonce comprobado en guard().
		$count = self::run_migration( $from );
		Menu::flash( $count ? 'success' : 'warning', $count ? sprintf( /* translators: %d: number of fields */ _n( '%d field imported.', '%d fields imported.', $count, 'espx-seo' ), $count ) : __( 'No new data to import was found.', 'espx-seo' ) );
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
