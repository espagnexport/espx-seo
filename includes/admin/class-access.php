<?php
/**
 * Prueba de acceso de los bots que dan visibilidad en buscadores y asistentes.
 *
 * @package EspxSeo
 */

namespace Espx\SEO\Admin;

use Espx\SEO\Languages;
use Espx\SEO\Modules\Bots;
use Espx\SEO\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Prueba de acceso de los bots que dan visibilidad en buscadores y asistentes.
 *
 * Pide las mismas páginas como un navegador y como cada bot y compara las respuestas. Se guardan códigos, no textos.
 */
final class Access {

	public const RESULT = 'espx_seo_access';

	/**
	 * Problemas que impiden el acceso; el resto solo merecen una revisión.
	 */
	private const SERIOUS = array( 'down', 'robots', 'blocked', 'challenge', 'noindex' );

	/**
	 * Conecta el módulo con WordPress.
	 */
	public static function register(): void {
		add_action( 'wp_ajax_espx_access', array( self::class, 'ajax' ) );
	}

	/**
	 * Bots que se prueban. Los de entrenamiento no dan visibilidad y dependen de la decisión del propietario.
	 *
	 * @return array
	 */
	public static function bots(): array {
		return array_keys( array_filter( Bots::catalogue(), static fn( $bot ) => 'training' !== $bot['kind'] ) );
	}

	/**
	 * Páginas de muestra: la portada y un producto o, si no hay tienda, una entrada.
	 *
	 * @return array
	 */
	private static function pages(): array {
		$targets = Checklist_Checks::targets();
		return array_values( array_filter( array( $targets['home'], $targets['product'] ?? ( $targets['post'] ?? '' ) ) ) );
	}

	/**
	 * Atiende un paso de la prueba.
	 */
	public static function ajax(): void {
		check_ajax_referer( 'espx_ajax' );
		if ( ! current_user_can( Plugin::cap() ) ) {
			wp_send_json_error( null, 403 );
		}
		$step = sanitize_text_field( wp_unslash( $_POST['step'] ?? '' ) );
		set_transient( 'espx_access_test', 1, MINUTE_IN_SECONDS );
		if ( 'base' === $step ) {
			self::base();
		} elseif ( in_array( $step, self::bots(), true ) ) {
			self::bot( $step );
		}
		wp_send_json_success();
	}

	/**
	 * Descarga una página de este sitio con una identidad dada.
	 *
	 * @param string $url   Dirección.
	 * @param string $agent Nombre del bot; vacío para un navegador.
	 * @return array
	 */
	private static function get( string $url, string $agent = '' ): array {
		$response = wp_remote_get(
			$url,
			array(
				'timeout'     => 15,
				'redirection' => 3,
				'sslverify'   => 'local' !== wp_get_environment_type(),
				'user-agent'  => '' === $agent
					? 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'
					: 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; ' . $agent . '/1.0)',
			)
		);
		$body     = is_wp_error( $response ) ? '' : (string) wp_remote_retrieve_body( $response );
		$rules    = '';
		if ( preg_match_all( '/<meta\b[^>]*>/i', $body, $tags ) ) {
			foreach ( $tags[0] as $tag ) {
				if ( preg_match( '/\bname=(["\'])(robots|' . preg_quote( strtolower( '' === $agent ? 'robots' : $agent ), '/' ) . ')\1/i', $tag ) && preg_match( '/\bcontent=(["\'])(.*?)\1/i', $tag, $value ) ) {
					$rules .= ' ' . strtolower( $value[2] );
				}
			}
		}
		$header = is_wp_error( $response ) ? '' : wp_remote_retrieve_header( $response, 'x-robots-tag' );
		$text   = preg_replace( array( '#<(script|style|noscript|template)\b.*?</\1>#is', '/<[^>]+>/' ), ' ', $body );
		return array(
			'code'      => is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response ),
			'body'      => $body,
			'rules'     => $rules . ' ' . strtolower( implode( ' ', (array) $header ) ),
			'words'     => str_word_count( remove_accents( (string) $text ) ),
			'challenge' => ( ! is_wp_error( $response ) && '' !== (string) wp_remote_retrieve_header( $response, 'cf-mitigated' ) )
				|| (bool) preg_match( '#<title>(just a moment|attention required|un instant|un momento)|captcha-delivery\.com|awswaf#i', $body ),
		);
	}

	/**
	 * Guarda lo que recibe un navegador, para comparar, y el robots.txt público.
	 */
	private static function base(): void {
		$pages = array();
		foreach ( self::pages() as $url ) {
			$page = self::get( $url );
			unset( $page['body'] );
			$pages[ $url ] = $page;
		}
		$robots = self::get( Languages::home( '/robots.txt' ) );
		update_option(
			self::RESULT,
			array(
				'time'   => time(),
				'pages'  => $pages,
				'robots' => 200 === $robots['code'] ? mb_substr( $robots['body'], 0, 100000 ) : '',
				'bots'   => array(),
			),
			false
		);
		Bots::refresh_lists();
	}

	/**
	 * Prueba un bot y guarda los problemas encontrados.
	 *
	 * @param string $name Nombre del bot.
	 */
	private static function bot( string $name ): void {
		$result = (array) get_option( self::RESULT, array() );
		$issues = array();
		foreach ( (array) ( $result['pages'] ?? array() ) as $url => $base ) {
			$path = (string) wp_parse_url( $url, PHP_URL_PATH );
			if ( ! self::permitted( (string) $result['robots'], $name, '' === $path ? '/' : $path ) ) {
				self::note( $issues, 'robots', array( $path ) );
				continue;
			}
			if ( 200 !== $base['code'] ) {
				self::note( $issues, 'down', array( $path, $base['code'] ) );
				continue;
			}
			$page = self::get( $url, $name );
			if ( $page['challenge'] && ! $base['challenge'] ) {
				self::note( $issues, 'challenge', array( $path ) );
			} elseif ( 200 !== $page['code'] ) {
				self::note( $issues, 'blocked', array( $path, $page['code'] ) );
			} else {
				if ( preg_match( '/\b(noindex|none)\b/', $page['rules'] ) ) {
					self::note( $issues, 'noindex', array( $path ) );
				}
				if ( preg_match( '/\bnosnippet\b|max-snippet:\s*0\b/', $page['rules'] ) ) {
					self::note( $issues, 'nosnippet', array( $path ) );
				}
				if ( $base['words'] > 50 && $page['words'] < $base['words'] / 2 ) {
					self::note( $issues, 'thin', array( $path, $page['words'], $base['words'] ) );
				}
			}
		}
		$result['bots'][ $name ] = $issues;
		update_option( self::RESULT, $result, false );
	}

	/**
	 * Anota un problema. Si se repite en otra página, une las rutas en la misma frase.
	 *
	 * @param array  $issues Problemas encontrados.
	 * @param string $id     Código.
	 * @param array  $args   Ruta y datos que completan la frase.
	 */
	private static function note( array &$issues, string $id, array $args ): void {
		if ( isset( $issues[ $id ] ) ) {
			$args[0] = $issues[ $id ][0] . ', ' . $args[0];
		}
		$issues[ $id ] = $args;
	}

	/**
	 * Aplica un robots.txt: manda el grupo que nombra al bot y, dentro de él, la regla más larga.
	 *
	 * @param string $robots Contenido del archivo.
	 * @param string $agent  Nombre del bot.
	 * @param string $path   Ruta.
	 * @return bool
	 */
	public static function permitted( string $robots, string $agent, string $path ): bool {
		$groups = array();
		$names  = array();
		$open   = false;
		foreach ( (array) preg_split( '/\R/', $robots ) as $line ) {
			$line = trim( (string) preg_replace( '/#.*$/', '', (string) $line ) );
			if ( ! preg_match( '/^(user-agent|allow|disallow)\s*:\s*(.*)$/i', $line, $part ) ) {
				continue;
			}
			$field = strtolower( $part[1] );
			if ( 'user-agent' === $field ) {
				$names   = $open ? $names : array();
				$names[] = strtolower( $part[2] );
				$open    = true;
				continue;
			}
			$open = false;
			foreach ( $names as $name ) {
				$groups[ $name ][] = array( 'allow' === $field, $part[2] );
			}
		}
		// Un grupo propio sin reglas también anula el general.
		$own = preg_match( '/^\s*user-agent\s*:\s*' . preg_quote( $agent, '/' ) . '\s*(#.*)?$/im', $robots ) ? strtolower( $agent ) : '*';

		$best   = -1;
		$answer = true;
		foreach ( $groups[ $own ] ?? array() as list( $allow, $rule ) ) {
			if ( '' === $rule ) {
				continue;
			}
			$pattern = '#^' . str_replace( array( '\*', '\$' ), array( '.*', '$' ), preg_quote( $rule, '#' ) ) . '#';
			$length  = strlen( $rule );
			if ( preg_match( $pattern, $path ) && ( $length > $best || ( $length === $best && $allow ) ) ) {
				$best   = $length;
				$answer = $allow;
			}
		}
		return $answer;
	}

	/**
	 * Redacta un problema en el idioma de quien lo lee.
	 *
	 * @param string $id   Código.
	 * @param array  $args Datos que completan la frase.
	 * @return string
	 */
	private static function problem( string $id, array $args ): string {
		return match ( $id ) {
			'down'      => sprintf( /* translators: 1: page path, 2: HTTP status code */ __( '%1$s does not open for anyone (code %2$d).', 'espx-seo' ), $args[0], $args[1] ),
			'robots'    => sprintf( /* translators: %s: page path */ __( 'robots.txt does not let it open %s.', 'espx-seo' ), $args[0] ),
			'blocked'   => sprintf( /* translators: 1: page path, 2: HTTP status code */ __( '%1$s opens in a browser, but this bot gets code %2$d. Check your firewall, CDN or security plugin.', 'espx-seo' ), $args[0], $args[1] ),
			'challenge' => sprintf( /* translators: %s: page path */ __( 'On %s it gets an anti-bot check that it can’t pass. Allow this bot in your firewall or CDN.', 'espx-seo' ), $args[0] ),
			'noindex'   => sprintf( /* translators: %s: page path */ __( '%s carries noindex.', 'espx-seo' ), $args[0] ),
			'nosnippet' => sprintf( /* translators: %s: page path */ __( '%s forbids showing extracts (nosnippet), so it can hardly be cited.', 'espx-seo' ), $args[0] ),
			'thin'      => sprintf( /* translators: 1: page path, 2: words received by the bot, 3: words received by a browser */ __( 'On %1$s it gets %2$d words and a browser gets %3$d.', 'espx-seo' ), $args[0], $args[1], $args[2] ),
			default     => '',
		};
	}

	/**
	 * Resumen para el checklist.
	 *
	 * @return array Con las claves tested, serious y minor.
	 */
	public static function summary(): array {
		$out = array(
			'tested'  => 0,
			'serious' => array(),
			'minor'   => array(),
		);
		foreach ( (array) ( ( (array) get_option( self::RESULT, array() ) )['bots'] ?? array() ) as $name => $issues ) {
			++$out['tested'];
			if ( array_intersect( array_keys( $issues ), self::SERIOUS ) ) {
				$out['serious'][] = $name;
			} elseif ( $issues ) {
				$out['minor'][] = $name;
			}
		}
		return $out;
	}

	/**
	 * Pinta el apartado en la pantalla de auditoría.
	 */
	public static function card(): void {
		$result = (array) get_option( self::RESULT, array() );
		$visits = array_column( Bots::totals(), null, 'agent' );
		$steps  = array_merge( array( 'base' ), self::bots() );
		echo '<section class="espx-card"><h2>' . esc_html__( 'Access for search engines and assistants', 'espx-seo' ) . '</h2><p class="espx-lead">' . esc_html__( 'Requests the home page and a sample page as a browser and as each bot, and compares the responses.', 'espx-seo' ) . '</p>';
		echo '<p><button type="button" class="button button-primary" id="espx-access" data-steps="' . esc_attr( implode( ',', $steps ) ) . '">' . esc_html__( 'Test access', 'espx-seo' ) . '</button> <span id="espx-access-out" aria-live="polite"></span></p>';
		if ( ! empty( $result['bots'] ) ) {
			echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Bot', 'espx-seo' ) . '</th><th>' . esc_html__( 'Result', 'espx-seo' ) . '</th><th>' . esc_html__( 'Visits, 30 days', 'espx-seo' ) . '</th><th>' . esc_html__( 'Last seen', 'espx-seo' ) . '</th></tr></thead><tbody>';
			foreach ( $result['bots'] as $name => $issues ) {
				$bad  = (bool) array_intersect( array_keys( $issues ), self::SERIOUS );
				$text = array_map( array( self::class, 'problem' ), array_keys( $issues ), $issues );
				$seen = $visits[ $name ] ?? null;
				echo '<tr><td>' . esc_html( $name ) . '</td><td><span class="espx-pill espx-is-' . ( $bad ? 'fail' : ( $issues ? 'review' : 'done' ) ) . '">' . esc_html( $bad ? __( 'No access', 'espx-seo' ) : ( $issues ? __( 'Review', 'espx-seo' ) : __( 'Good', 'espx-seo' ) ) ) . '</span> ' . esc_html( implode( ' ', $text ) ) . '</td><td>' . esc_html( $seen ? Bots::visits_text( $seen ) : '—' ) . '</td><td>' . esc_html( $seen ? mysql2date( 'j M Y', $seen['last'] ) : '—' ) . '</td></tr>';
			}
			echo '</tbody></table><p class="espx-help">' . esc_html( sprintf( /* translators: %s: date and time */ __( 'Last test: %s.', 'espx-seo' ), wp_date( 'j M Y, H:i', (int) $result['time'] ) ) ) . ' ' . esc_html__( 'The test starts from your own server, so a CDN may treat the real bots differently. Recorded visits confirm that they do get in; if there are none, they may simply not have come yet.', 'espx-seo' ) . '</p>';
		}
		echo '</section>';
	}
}
