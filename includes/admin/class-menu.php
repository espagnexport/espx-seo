<?php
/**
 * Menú, cabecera común, pantalla de ajustes y panel.
 *
 * @package EspxSeo
 */

namespace Espx\SEO\Admin;

use Espx\SEO\Fields;
use Espx\SEO\Modules\Indexnow;
use Espx\SEO\Options;
use Espx\SEO\Plugin;

defined( 'ABSPATH' ) || exit;

/** Menú, cabecera común, pantalla de ajustes y panel. */
final class Menu {

	/**
	 * Conecta el módulo con WordPress.
	 */
	public static function register(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
		add_action( 'admin_post_espx_settings', array( self::class, 'save' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( ESPX_SEO_FILE ), static fn( $links ) => array_merge( array( '<a href="' . esc_url( admin_url( 'admin.php?page=espx-seo-settings' ) ) . '">' . esc_html__( 'Settings', 'espx-seo' ) . '</a>' ), $links ) );
	}

	/**
	 * Pantallas del plugin.
	 *
	 * @return array
	 */
	public static function pages(): array {
		return array(
			'espx-seo'           => array( __( 'Dashboard', 'espx-seo' ), array( self::class, 'dashboard' ) ),
			'espx-seo-checklist' => array( __( 'Checklist', 'espx-seo' ), array( Checklist::class, 'page' ) ),
			'espx-seo-settings'  => array( __( 'Settings', 'espx-seo' ), array( self::class, 'settings' ) ),
			'espx-seo-audit'     => array( __( 'Audit', 'espx-seo' ), array( Audit::class, 'page' ) ),
			'espx-seo-bulk'      => array( __( 'Bulk editor', 'espx-seo' ), array( Bulk::class, 'page' ) ),
			'espx-seo-redirects' => array( __( 'Redirects', 'espx-seo' ), array( Tools::class, 'redirects' ) ),
			'espx-seo-stats'     => array( __( 'Measurements', 'espx-seo' ), array( Tools::class, 'stats' ) ),
			'espx-seo-tools'     => array( __( 'Tools', 'espx-seo' ), array( Tools::class, 'tools' ) ),
		);
	}

	/**
	 * Crea el menú de administración.
	 */
	public static function menu(): void {
		add_menu_page( 'Espx SEO', 'Espx SEO', Plugin::cap(), 'espx-seo', array( self::class, 'dashboard' ), 'dashicons-chart-area', 58 );
		foreach ( self::pages() as $slug => $page ) {
			add_submenu_page( 'espx-seo', $page[0] . ' · Espx SEO', $page[0], Plugin::cap(), $slug, $page[1] );
		}
	}

	/**
	 * Carga los estilos y scripts del panel.
	 *
	 * @param string $hook Pantalla actual.
	 */
	public static function assets( string $hook ): void {
		$screen = get_current_screen();
		if ( false === strpos( $hook, 'espx-seo' ) && ! in_array( $screen->base ?? '', array( 'post', 'term', 'profile', 'user-edit' ), true ) ) {
			return;
		}
		wp_enqueue_style( 'espx-seo-admin', ESPX_SEO_URL . 'assets/admin.css', array(), ESPX_SEO_VERSION );
		wp_enqueue_script( 'espx-seo-admin', ESPX_SEO_URL . 'assets/admin.js', array(), ESPX_SEO_VERSION, true );
		wp_localize_script(
			'espx-seo-admin',
			'espxSeo',
			array(
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( 'espx_ajax' ),
				'text'  => array(
					'invalid'       => __( 'invalid response', 'espx-seo' ),
					'template'      => __( 'Template', 'espx-seo' ),
					'progress'      => /* translators: {done} and {total} are replaced by numbers; keep them as they are */ __( '{done} of {total}', 'espx-seo' ),
					'preparing'     => __( 'Preparing…', 'espx-seo' ),
					'scanFailed'    => /* translators: keep {error} as it is */ __( 'The analysis has stopped ({error}). Try again.', 'espx-seo' ),
					'downloading'   => __( 'Downloading the page…', 'espx-seo' ),
					'inspectFailed' => /* translators: keep {error} as it is */ __( 'It could not be inspected ({error}).', 'espx-seo' ),
					'saving'        => __( 'Saving…', 'espx-seo' ),
					'saved'         => __( 'Saved', 'espx-seo' ),
					'saveFailed'    => __( 'Not saved. Reload the page and try again.', 'espx-seo' ),
					'page'          => /* translators: {done} and {total} are replaced by numbers; keep them as they are */ __( 'Page {done} of {total}…', 'espx-seo' ),
					'thinking'      => __( 'Asking the AI… it can take up to a minute.', 'espx-seo' ),
					'ready'         => __( 'Proposals ready. Review them before using them.', 'espx-seo' ),
					'use'           => __( 'Use', 'espx-seo' ),
					'discard'       => __( 'Discard', 'espx-seo' ),
					'proposal'      => __( 'Proposal', 'espx-seo' ),
					'checkFailed'   => /* translators: keep {error} as it is */ __( 'The check has stopped ({error}). Try again.', 'espx-seo' ),
				),
			)
		);
	}

	/**
	 * Cabecera y navegación comunes.
	 *
	 * @param string $current Elemento actual.
	 * @param string $title   Título.
	 * @param string $intro   Texto introductorio.
	 */
	public static function open( string $current, string $title, string $intro = '' ): void {
		echo '<div class="wrap espx-wrap"><header class="espx-head"><span class="espx-brand">Espx SEO</span><nav aria-label="' . esc_attr__( 'Espx SEO sections', 'espx-seo' ) . '">';
		foreach ( self::pages() as $slug => $page ) {
			printf( '<a href="%s"%s>%s</a>', esc_url( admin_url( 'admin.php?page=' . $slug ) ), $slug === $current ? ' aria-current="page"' : '', esc_html( $page[0] ) );
		}
		echo '</nav></header><h1>' . esc_html( $title ) . '</h1><hr class="wp-header-end">';
		if ( $intro ) {
			echo '<p class="espx-lead">' . esc_html( $intro ) . '</p>';
		}
		$message = get_transient( 'espx_msg_' . get_current_user_id() );
		if ( $message ) {
			delete_transient( 'espx_msg_' . get_current_user_id() );
			printf( '<div class="notice notice-%s inline"><p>%s</p></div>', esc_attr( $message[0] ), esc_html( $message[1] ) );
		}
	}

	/**
	 * Cierra la pantalla.
	 */
	public static function close(): void {
		echo '</div>';
	}

	/**
	 * Guarda un aviso para la siguiente pantalla.
	 *
	 * @param string $type Tipo de contenido, taxonomía u objeto.
	 * @param string $text Texto.
	 */
	public static function flash( string $type, string $text ): void {
		set_transient( 'espx_msg_' . get_current_user_id(), array( $type, $text ), MINUTE_IN_SECONDS );
	}

	/**
	 * Comprueba los permisos y el nonce de un formulario.
	 *
	 * @param string $action Acción del formulario.
	 */
	public static function guard( string $action ): void {
		if ( ! current_user_can( Plugin::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'espx-seo' ), 403 );
		}
		check_admin_referer( $action );
	}

	/**
	 * Abre un formulario con su acción y su nonce.
	 *
	 * @param string $action Acción del formulario.
	 * @param string $css    Clases CSS.
	 */
	public static function form( string $action, string $css = '' ): void {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="' . esc_attr( $css ) . '"><input type="hidden" name="action" value="' . esc_attr( $action ) . '">';
		wp_nonce_field( $action );
	}

	/* ---------- Ajustes ---------- */

	/**
	 * Grupos de ajustes que se muestran en este sitio.
	 *
	 * @return array
	 */
	private static function visible_tabs(): array {
		return array_filter( Fields::tabs(), static fn( $tab ) => empty( $tab['woo'] ) || Plugin::woo() );
	}

	/**
	 * Pinta la pantalla de ajustes.
	 */
	public static function settings(): void {
		$tabs    = self::visible_tabs();
		$current = sanitize_key( $_GET['tab'] ?? 'metas' ); // phpcs:ignore WordPress.Security.NonceVerification -- Solo lectura o comprobado en guard().
		$current = isset( $tabs[ $current ] ) ? $current : 'metas';
		$tab     = $tabs[ $current ];
		self::open( 'espx-seo-settings', __( 'Settings', 'espx-seo' ) );
		if ( Plugin::conflict() && ! Options::on( 'force_head' ) ) {
			echo '<div class="notice notice-warning inline"><p><strong>' . esc_html( sprintf( /* translators: %s: plugin name */ __( 'Compatibility mode with %s.', 'espx-seo' ), Plugin::conflict() ) ) . '</strong> ' . esc_html__( 'While it is active, Espx SEO does not output titles, canonicals, a sitemap or site markup, to avoid duplicating them. Everything else works.', 'espx-seo' ) . '</p><p><a href="' . esc_url( admin_url( 'admin.php?page=espx-seo-tools' ) ) . '">' . esc_html__( 'Import its data in Tools and then deactivate it', 'espx-seo' ) . '</a></p></div>';
		}
		echo '<div class="espx-settings"><nav class="espx-tabs" aria-label="' . esc_attr__( 'Settings groups', 'espx-seo' ) . '">';
		foreach ( $tabs as $key => $item ) {
			printf( '<a href="%s"%s>%s</a>', esc_url( admin_url( 'admin.php?page=espx-seo-settings&tab=' . $key ) ), $key === $current ? ' aria-current="page"' : '', esc_html( $item['title'] ) );
		}
		echo '</nav><div class="espx-main"><h2>' . esc_html( $tab['title'] ) . '</h2><p class="espx-lead">' . esc_html( $tab['intro'] ) . '</p>';
		self::form( 'espx_settings' );
		echo '<input type="hidden" name="tab" value="' . esc_attr( $current ) . '">';
		foreach ( $tab['fields'] as $key => $field ) {
			Form::row( 'espx', $key, $field, Options::get( $key ) );
		}
		if ( 'crawl' === $current ) {
			echo '<h3 class="espx-subhead">' . esc_html__( 'Current result', 'espx-seo' ) . '</h3><p><a href="' . esc_url( home_url( '/robots.txt' ) ) . '" target="_blank">' . esc_html__( 'View robots.txt', 'espx-seo' ) . '</a> · <a href="' . esc_url( home_url( '/wp-sitemap.xml' ) ) . '" target="_blank">' . esc_html__( 'View sitemap', 'espx-seo' ) . '</a></p>';
			if ( Options::on( 'indexnow_on' ) ) {
				echo '<p>IndexNow: ' . esc_html( Indexnow::status()[1] ) . ' <a href="' . esc_url( Indexnow::key_url() ) . '" target="_blank">' . esc_html__( 'View key file', 'espx-seo' ) . '</a></p>';
			}
		}
		if ( 'ai' === $current ) {
			Assistant::status();
		}
		if ( 'catalog' === $current && Options::on( 'feed_on' ) ) {
			echo '<p>' . esc_html__( 'Feed address:', 'espx-seo' ) . ' <code>' . esc_html( \Espx\SEO\Modules\Feed::url() ) . '</code></p>';
		}
		submit_button( __( 'Save changes', 'espx-seo' ) );
		echo '</form></div></div>';
		self::close();
	}

	/**
	 * Guarda un grupo de ajustes.
	 */
	public static function save(): void {
		self::guard( 'espx_settings' );
		$tab   = sanitize_key( $_POST['tab'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification -- Comprobado en guard().
		$tabs  = Fields::tabs();
		$input = wp_unslash( (array) ( $_POST['espx'] ?? array() ) ); // phpcs:ignore WordPress.Security -- Comprobado en guard(); Fields::sanitize() según el tipo.
		if ( isset( $tabs[ $tab ] ) ) {
			$clean = self::sanitize_all( $tabs[ $tab ]['fields'], $input );
			Options::update( $clean );
			update_option( 'espx_seo_flush', 1 );
			$wrong = array();
			foreach ( $tabs[ $tab ]['fields'] as $key => $field ) {
				if ( 'own_page' === $field[0] && '' !== trim( (string) ( $input[ $key ] ?? '' ) ) && '' === ( $clean[ $key ] ?? '' ) ) {
					$wrong[] = $field[1];
				}
			}
			if ( $wrong ) {
				self::flash( 'warning', sprintf( /* translators: %s: list of field names */ __( 'Changes saved, except %s: the address must be on this website.', 'espx-seo' ), implode( ', ', $wrong ) ) );
			} else {
				self::flash( 'success', __( 'Changes saved. If you use page caching, clear it to see them on the website.', 'espx-seo' ) );
			}
		}
		wp_safe_redirect( admin_url( 'admin.php?page=espx-seo-settings&tab=' . $tab ) );
		exit;
	}

	/**
	 * Sanitiza los valores recibidos según su campo.
	 *
	 * @param array $fields Campos.
	 * @param array $input  Valores recibidos.
	 * @return array
	 */
	public static function sanitize_all( array $fields, array $input ): array {
		$clean = array();
		foreach ( $fields as $key => $field ) {
			if ( 'heading' !== $field[0] && array_key_exists( $key, $input ) ) {
				$clean[ $key ] = Fields::sanitize( $field, $input[ $key ] );
			}
		}
		return $clean;
	}

	/* ---------- Panel ---------- */

	/**
	 * Pinta el panel.
	 */
	public static function dashboard(): void {
		self::open( 'espx-seo', __( 'Dashboard', 'espx-seo' ) );
		$checks = Audit::site_checks();
		$bad    = array_filter( $checks, static fn( $c ) => 'error' === $c['status'] );
		$warn   = array_filter( $checks, static fn( $c ) => 'warn' === $c['status'] );
		$score  = Audit::score( $checks );
		echo '<div class="espx-status"><div class="espx-score" data-level="' . esc_attr( $score >= 85 ? 'good' : ( $score >= 60 ? 'mid' : 'low' ) ) . '"><strong>' . (int) $score . '</strong><span>' . esc_html__( 'out of 100 in site checks', 'espx-seo' ) . '</span></div><div>';
		if ( $bad || $warn ) {
			echo '<h2>' . esc_html__( 'What to fix first', 'espx-seo' ) . '</h2><ul class="espx-todo">';
			foreach ( array_slice( array_merge( $bad, $warn ), 0, 5 ) as $check ) {
				Audit::check_item( $check );
			}
			echo '</ul><p><a href="' . esc_url( admin_url( 'admin.php?page=espx-seo-audit' ) ) . '">' . esc_html__( 'See all checks and analyze the content', 'espx-seo' ) . '</a></p>';
		} else {
			echo '<h2>' . esc_html__( 'The site’s foundations are in order', 'espx-seo' ) . '</h2><p><a href="' . esc_url( admin_url( 'admin.php?page=espx-seo-audit' ) ) . '">' . esc_html__( 'Now analyze the content', 'espx-seo' ) . '</a></p>';
		}
		echo '</div></div>';

		Checklist::summary();
		self::close();
	}
}
