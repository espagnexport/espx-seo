<?php
/**
 * Checklist de acciones manuales: estado, notas, validación contra la web y descarga.
 *
 * @package EspxSeo
 */

namespace Espx\SEO\Admin;

use Espx\SEO\Plugin;

defined( 'ABSPATH' ) || exit;

/** Checklist de acciones manuales: estado, notas, validación contra la web y descarga. */
final class Checklist {

	private const KEY = 'espx_seo_checklist';

	/**
	 * Conecta el módulo con WordPress.
	 */
	public static function register(): void {
		add_action( 'wp_ajax_espx_check_save', array( self::class, 'ajax_save' ) );
		add_action( 'wp_ajax_espx_check_site', array( self::class, 'ajax_site' ) );
		add_action( 'admin_post_espx_checklist_csv', array( self::class, 'csv' ) );
		add_action( 'admin_init', array( self::class, 'migrate' ) );
	}

	/**
	 * Las tareas marcadas en la hoja de ruta de la 1.0 pasan al checklist: los identificadores coinciden.
	 */
	public static function migrate(): void {
		$old = get_option( 'espx_seo_roadmap' );
		if ( ! is_array( $old ) ) {
			return;
		}
		$saved = self::saved();
		foreach ( $old as $id ) {
			$saved[ sanitize_key( $id ) ] = ( $saved[ $id ] ?? array() ) + array(
				'state' => 'done',
				'date'  => time(),
				'note'  => '',
			);
		}
		update_option( self::KEY, $saved, false );
		delete_option( 'espx_seo_roadmap' );
	}

	/**
	 * Estado guardado de las acciones.
	 *
	 * @return array
	 */
	private static function saved(): array {
		return (array) get_option( self::KEY, array() );
	}

	/**
	 * Nombre visible de cada estado.
	 *
	 * @return array
	 */
	public static function labels(): array {
		return array(
			'fail'    => __( 'Not met', 'espx-seo' ),
			'review'  => __( 'Review', 'espx-seo' ),
			'pending' => __( 'Pending', 'espx-seo' ),
			'ok'      => __( 'Met, awaiting your approval', 'espx-seo' ),
			'done'    => __( 'Done', 'espx-seo' ),
			'na'      => __( 'Not applicable', 'espx-seo' ),
		);
	}

	/**
	 * Estado final de una acción. Lo que la web contradice manda sobre la marca manual: una acción «hecha»
	 * que vuelve a fallar reaparece como «No cumple».
	 *
	 * @param array $item  Acción o producto.
	 * @param array $saved Estado guardado.
	 * @return array
	 */
	public static function evaluate( array $item, array $saved ): array {
		$state  = $saved['state'] ?? '';
		$date   = (int) ( $saved['date'] ?? 0 );
		$check  = 'na' === $state ? null : Checklist_Checks::run( $item['check'] );
		$text   = $check['text'] ?? '';
		$result = $check['status'] ?? '';
		$label  = '';

		if ( 'na' === $state ) {
			$status = 'na';
		} elseif ( 'fail' === $result ) {
			$status = 'fail';
		} elseif ( 'ok' === $result && $item['auto'] ) {
			$status = 'done';
			$label  = __( 'Met', 'espx-seo' );
		} elseif ( 'done' === $state ) {
			$status = 'done';
			if ( $item['every'] && $date && $date < time() - $item['every'] * DAY_IN_SECONDS ) {
				$status = 'review';
				$text   = trim( sprintf( /* translators: %s: date */ __( 'Time to review it: you marked it on %s.', 'espx-seo' ), wp_date( get_option( 'date_format' ), $date ) ) . ' ' . $text );
			}
		} else {
			$status = $result ? $result : 'pending';
		}
		return array(
			'status' => $status,
			'label'  => $label ? $label : self::labels()[ $status ],
			'text'   => $text,
			'state'  => $state,
			'date'   => $date,
			'note'   => (string) ( $saved['note'] ?? '' ),
		);
	}

	/**
	 * Evalúa todas las acciones.
	 *
	 * @return array
	 */
	public static function evaluate_all(): array {
		$saved = self::saved();
		$out   = array();
		foreach ( Checklist_Items::all() as $id => $item ) {
			$out[ $id ] = self::evaluate( $item, (array) ( $saved[ $id ] ?? array() ) );
		}
		return $out;
	}

	/* ---------- Panel ---------- */

	/**
	 * Avance por fases con lo siguiente que toca en cada una.
	 */
	public static function summary(): void {
		$items = Checklist_Items::all();
		$eval  = self::evaluate_all();
		$order = array(
			'fail'    => 0,
			'review'  => 1,
			'ok'      => 2,
			'pending' => 3,
		);
		$url   = admin_url( 'admin.php?page=espx-seo-checklist' );
		echo '<h2>' . esc_html__( '90-day roadmap', 'espx-seo' ) . '</h2><p class="espx-lead">' . esc_html__( 'The checklist actions in the recommended order: each phase supports the next.', 'espx-seo' ) . '</p><p><a href="' . esc_url( $url ) . '">' . esc_html__( 'Open the full checklist', 'espx-seo' ) . '</a></p><div class="espx-phases">';
		foreach ( Checklist_Items::phases() as $n => $title ) {
			$ids  = array_keys( array_filter( $items, static fn( $item ) => $n === $item['phase'] ) );
			$ids  = array_filter( $ids, static fn( $id ) => 'na' !== $eval[ $id ]['status'] );
			$open = array_values( array_filter( $ids, static fn( $id ) => 'done' !== $eval[ $id ]['status'] ) );
			usort( $open, static fn( $a, $b ) => $order[ $eval[ $a ]['status'] ] <=> $order[ $eval[ $b ]['status'] ] );
			$total = count( $ids );
			$done  = $total - count( $open );
			echo '<section><h3>' . esc_html( $title ) . '</h3><p class="espx-progress"><progress max="' . (int) max( 1, $total ) . '" value="' . (int) $done . '"></progress> ' . esc_html( sprintf( /* translators: 1: completed actions, 2: total actions */ __( '%1$d of %2$d', 'espx-seo' ), $done, $total ) ) . '</p><ul class="espx-next">';
			foreach ( array_slice( $open, 0, 5 ) as $id ) {
				echo '<li>' . self::pill( $eval[ $id ] ) . ' <a href="' . esc_url( $url . '#' . $id ) . '">' . esc_html( $items[ $id ]['title'] ) . '</a></li>'; // phpcs:ignore WordPress.Security.EscapeOutput -- pill() escapa.
			}
			echo '</ul>' . ( $open ? ( count( $open ) > 5 ? '<p><a href="' . esc_url( $url . '&phase=' . $n ) . '">' . esc_html( sprintf( /* translators: %d: number of actions */ __( 'See the %d pending ones', 'espx-seo' ), count( $open ) ) ) . '</a></p>' : '' ) : '<p>' . esc_html__( 'Phase completed.', 'espx-seo' ) . '</p>' ) . '</section>';
		}
		echo '</div>';
	}

	/**
	 * Etiqueta de estado.
	 *
	 * @param array $result Resultado de la evaluación.
	 * @return string
	 */
	private static function pill( array $result ): string {
		return '<span class="espx-pill espx-is-' . esc_attr( $result['status'] ) . '">' . esc_html( $result['label'] ) . '</span>';
	}

	/* ---------- Pantalla ---------- */

	/**
	 * Pinta la pantalla del checklist.
	 */
	public static function page(): void {
		$items  = Checklist_Items::all();
		$eval   = self::evaluate_all();
		$phase  = absint( $_GET['phase'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification -- Solo lectura.
		$counts = array_count_values( array_column( $eval, 'status' ) );
		$facts  = (int) ( ( (array) get_option( Checklist_Checks::FACTS, array() ) )['time'] ?? 0 );

		Menu::open( 'espx-seo-checklist', __( 'Checklist', 'espx-seo' ), __( 'What the plugin can’t do for you, explained so you can work without opening the ebooks. When the website allows it to be checked, you will see “Not met” or “Review” with the reason.', 'espx-seo' ) );
		echo '<section class="espx-card espx-verify"><div><strong>' . esc_html__( 'Validation against the website', 'espx-seo' ) . '</strong><p>' . esc_html__( 'Downloads the home page, a category, a product page and a post as a search engine would.', 'espx-seo' ) . '</p><p>' . esc_html( $facts ? sprintf( /* translators: %s: date and time */ __( 'Last check: %s.', 'espx-seo' ), wp_date( 'j M Y, H:i', $facts ) ) : __( 'Not done yet.', 'espx-seo' ) ) . '</p></div><div><button type="button" class="button button-primary" id="espx-verify" data-steps="' . esc_attr( implode( ',', array_keys( Checklist_Checks::targets() ) ) ) . '">' . esc_html__( 'Check the website', 'espx-seo' ) . '</button> <span id="espx-verify-out" aria-live="polite"></span></div></section>';

		echo '<div class="espx-filters" role="group" aria-label="' . esc_attr__( 'Filter by status', 'espx-seo' ) . '"><button type="button" class="button" data-filter="" aria-pressed="true">' . esc_html__( 'All', 'espx-seo' ) . ' <span>' . count( $items ) . '</span></button>';
		foreach ( self::labels() as $status => $label ) {
			printf( '<button type="button" class="button" data-filter="%s" aria-pressed="false">%s <span>%d</span></button>', esc_attr( $status ), esc_html( 'ok' === $status ? __( 'To confirm', 'espx-seo' ) : $label ), (int) ( $counts[ $status ] ?? 0 ) );
		}
		echo '<label for="espx-phase" class="screen-reader-text">' . esc_html__( 'Phase', 'espx-seo' ) . '</label><select id="espx-phase"><option value="">' . esc_html__( 'All phases', 'espx-seo' ) . '</option>';
		foreach ( Checklist_Items::phases() as $n => $title ) {
			printf( '<option value="%d" %s>%s</option>', (int) $n, selected( $n, $phase, false ), esc_html( $title ) );
		}
		echo '</select></div><p id="espx-empty" hidden>' . esc_html__( 'There are no actions with that filter.', 'espx-seo' ) . '</p>';

		foreach ( Checklist_Items::areas() as $area => $title ) {
			$group = array_filter( $items, static fn( $item ) => $area === $item['area'] );
			if ( ! $group ) {
				continue;
			}
			echo '<section class="espx-card espx-area"><h2>' . esc_html( $title ) . '</h2>';
			foreach ( $group as $id => $item ) {
				self::item( $id, $item, $eval[ $id ] );
			}
			echo '</section>';
		}
		Menu::form( 'espx_checklist_csv' );
		echo '<p><button class="button">' . esc_html__( 'Download as CSV', 'espx-seo' ) . '</button></p></form>';
		Menu::close();
	}

	/**
	 * Pinta una acción con sus instrucciones y controles.
	 *
	 * @param string $id     Identificador.
	 * @param array  $item   Acción o producto.
	 * @param array  $result Resultado de la evaluación.
	 */
	private static function item( string $id, array $item, array $result ): void {
		$e = esc_attr( $id );
		echo '<details class="espx-item" id="' . $e . '" data-status="' . esc_attr( $result['status'] ) . '" data-phase="' . (int) $item['phase'] . '"><summary><span class="espx-item-pill">' . self::pill( $result ) . '</span><span class="espx-item-title">' . esc_html( $item['title'] ) . '</span><span class="espx-item-text">' . esc_html( $result['text'] ) . '</span></summary>'; // phpcs:ignore WordPress.Security.EscapeOutput -- Los atributos ya están escapados.
		echo '<div class="espx-item-body"><p>' . esc_html( $item['why'] ) . '</p><ol>';
		foreach ( $item['steps'] as $step ) {
			echo '<li>' . esc_html( $step ) . '</li>';
		}
		echo '</ol><p class="espx-item-meta">' . ( $item['link'] ? '<a href="' . esc_url( admin_url( $item['link'] ) ) . '">' . esc_html__( 'Go and do it', 'espx-seo' ) . '</a>' : '' ) . '<span>' . esc_html( sprintf( /* translators: %d: phase number */ __( 'Phase %d', 'espx-seo' ), $item['phase'] ) ) . '</span>' . ( $item['every'] ? '<span>' . esc_html( sprintf( /* translators: %d: number of days */ __( 'Review every %d days', 'espx-seo' ), $item['every'] ) ) . '</span>' : '' ) . ( $item['check'] ? '' : '<span>' . esc_html__( 'It can’t be checked from the website', 'espx-seo' ) . '</span>' ) . ( $item['ref'] ? '<span class="espx-ref" title="' . esc_attr__( 'Ebook volume and page', 'espx-seo' ) . '">' . esc_html( $item['ref'] ) . '</span>' : '' ) . '</p>';
		echo '<fieldset><legend class="screen-reader-text">' . esc_html( sprintf( /* translators: %s: action title */ __( 'Status of “%s”', 'espx-seo' ), $item['title'] ) ) . '</legend>';
		foreach ( array(
			''     => __( 'Pending', 'espx-seo' ),
			'done' => __( 'Done', 'espx-seo' ),
			'na'   => __( 'Not applicable', 'espx-seo' ),
		) as $value => $label ) {
			printf( '<label><input type="radio" name="state-%s" value="%s" %s> %s</label>', $e, esc_attr( $value ), checked( $value, $result['state'], false ), esc_html( $label ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- Los atributos ya están escapados.
		}
		echo '<span class="espx-item-date">' . esc_html( self::date_text( $result ) ) . '</span></fieldset><label for="note-' . $e . '">' . esc_html__( 'Notes', 'espx-seo' ) . '</label><textarea id="note-' . $e . '" rows="2" class="large-text" maxlength="2000">' . esc_textarea( $result['note'] ) . '</textarea><span class="espx-saved" aria-live="polite"></span></div></details>'; // phpcs:ignore WordPress.Security.EscapeOutput -- Los atributos ya están escapados.
	}

	/**
	 * Fecha en que se marcó la acción.
	 *
	 * @param array $result Resultado de la evaluación.
	 * @return string
	 */
	private static function date_text( array $result ): string {
		return $result['state'] && $result['date'] ? sprintf( /* translators: %s: date */ __( 'Marked on %s', 'espx-seo' ), wp_date( get_option( 'date_format' ), $result['date'] ) ) : '';
	}

	/* ---------- Acciones ---------- */

	/**
	 * Comprueba el nonce y los permisos de una petición AJAX.
	 */
	private static function guard_ajax(): void {
		check_ajax_referer( 'espx_ajax' );
		if ( ! current_user_can( Plugin::cap() ) ) {
			wp_send_json_error( null, 403 );
		}
	}

	/**
	 * Guarda el estado y las notas de una acción.
	 */
	public static function ajax_save(): void {
		self::guard_ajax();
		// phpcs:disable WordPress.Security.NonceVerification -- Comprobado en guard_ajax().
		$id    = sanitize_key( $_POST['id'] ?? '' );
		$state = sanitize_key( $_POST['state'] ?? '' );
		$note  = mb_substr( sanitize_textarea_field( wp_unslash( $_POST['note'] ?? '' ) ), 0, 2000 );
		// phpcs:enable
		$items = Checklist_Items::all();
		if ( ! isset( $items[ $id ] ) || ! in_array( $state, array( '', 'done', 'na' ), true ) ) {
			wp_send_json_error( null, 400 );
		}
		$saved = self::saved();
		$old   = (array) ( $saved[ $id ] ?? array() );
		// La fecha cambia al marcar; escribir una nota no cuenta como repaso. «Hecha» otra vez renueva el plazo.
		$renew        = ! empty( $_POST['mark'] ) || ( $old['state'] ?? '' ) !== $state; // phpcs:ignore WordPress.Security.NonceVerification -- Solo lectura o comprobado en guard().
		$saved[ $id ] = array(
			'state' => $state,
			'date'  => $renew ? time() : (int) ( $old['date'] ?? 0 ),
			'note'  => $note,
		);
		if ( '' === $state && '' === $note ) {
			unset( $saved[ $id ] );
		}
		update_option( self::KEY, $saved, false );
		$result = self::evaluate( $items[ $id ], (array) ( $saved[ $id ] ?? array() ) );
		wp_send_json_success(
			array(
				'status' => $result['status'],
				'label'  => $result['label'],
				'text'   => $result['text'],
				'date'   => self::date_text( $result ),
			)
		);
	}

	/**
	 * Atiende un paso de «Comprobar la web».
	 */
	public static function ajax_site(): void {
		self::guard_ajax();
		Checklist_Checks::collect( sanitize_key( $_POST['step'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification -- Comprobado en guard_ajax().
		wp_send_json_success();
	}

	/**
	 * Descarga el checklist en CSV.
	 */
	public static function csv(): void {
		Menu::guard( 'espx_checklist_csv' );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="espx-seo-checklist.csv"' );
		$out = fopen( 'php://output', 'wb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- Escritura directa de un flujo propio.
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- Escritura directa de un flujo propio.
		// Una celda que empieza por = + - @ se ejecutaría como fórmula en la hoja de cálculo.
		$put  = static fn( array $row ) => fputcsv( $out, array_map( static fn( $v ) => preg_match( '/^[=+\-@\t\r]/', (string) $v ) ? "'" . $v : (string) $v, $row ), ';', '"', '' );
		$eval = self::evaluate_all();
		$area = Checklist_Items::areas();
		$put( array( __( 'Phase', 'espx-seo' ), __( 'Area', 'espx-seo' ), __( 'Action', 'espx-seo' ), __( 'State', 'espx-seo' ), __( 'Check result', 'espx-seo' ), __( 'Steps', 'espx-seo' ), __( 'Notes', 'espx-seo' ), __( 'Date', 'espx-seo' ), __( 'Ebook', 'espx-seo' ) ) );
		foreach ( Checklist_Items::all() as $id => $item ) {
			$r = $eval[ $id ];
			$put( array( $item['phase'], $area[ $item['area'] ], $item['title'], $r['label'], $r['text'], implode( "\n", $item['steps'] ), $r['note'], $r['date'] ? wp_date( 'Y-m-d', $r['date'] ) : '', $item['ref'] ) );
		}
		exit;
	}
}
