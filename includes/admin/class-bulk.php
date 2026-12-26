<?php
/**
 * Editor masivo: título, descripción, palabra clave, intención y fase de todo el sitio en una tabla.
 *
 * @package EspxSeo
 */

namespace Espx\SEO\Admin;

use Espx\SEO\Fields;
use Espx\SEO\Modules\Meta;
use Espx\SEO\Support;

defined( 'ABSPATH' ) || exit;

/** Editor masivo: título, descripción, palabra clave, intención y fase de todo el sitio en una tabla. */
final class Bulk {

	private const KEYS = array( 'title', 'desc', 'kw', 'intent', 'phase' );

	/**
	 * Conecta el módulo con WordPress.
	 */
	public static function register(): void {
		add_action( 'admin_post_espx_bulk', array( self::class, 'save' ) );
	}

	/**
	 * Pinta la tabla de edición.
	 */
	public static function page(): void {
		// phpcs:disable WordPress.Security.NonceVerification -- Solo lectura.
		$types = array();
		foreach ( Support::post_types() as $type ) {
			$types[ $type ] = get_post_type_object( $type )->labels->name;
		}
		foreach ( Support::taxonomies() as $taxonomy ) {
			$types[ $taxonomy ] = get_taxonomy( $taxonomy )->labels->name;
		}
		$type = sanitize_key( $_GET['type'] ?? ( isset( $types['product_cat'] ) ? 'product_cat' : 'page' ) );
		$type = isset( $types[ $type ] ) ? $type : 'page';
		$page = max( 1, absint( $_GET['paged'] ?? 1 ) );
		$find = sanitize_text_field( wp_unslash( $_GET['find'] ?? '' ) );
		// phpcs:enable
		$per   = 25;
		$term  = taxonomy_exists( $type );
		$items = array();
		if ( $term ) {
			$args  = array(
				'taxonomy'   => $type,
				'hide_empty' => false,
				'search'     => $find,
			);
			$total = (int) wp_count_terms( $args );
			foreach ( (array) get_terms(
				$args + array(
					'number'  => $per,
					'offset'  => ( $page - 1 ) * $per,
					'orderby' => 'count',
					'order'   => 'DESC',
				)
			) as $object ) {
				$items[] = array( $object->term_id, $object->name, (string) get_term_link( $object ) );
			}
		} else {
			$query = new \WP_Query(
				array(
					'post_type'      => $type,
					'post_status'    => 'publish',
					'posts_per_page' => $per,
					'paged'          => $page,
					's'              => $find,
					'orderby'        => 'title',
					'order'          => 'ASC',
				)
			);
			$total = (int) $query->found_posts;
			foreach ( $query->posts as $object ) {
				$items[] = array( $object->ID, $object->post_title, (string) get_permalink( $object ) );
			}
		}
		$base = add_query_arg(
			array(
				'page' => 'espx-seo-bulk',
				'type' => $type,
				'find' => $find,
			),
			admin_url( 'admin.php' )
		);

		Menu::open( 'espx-seo-bulk', 'Editor masivo', 'Lo que dejes vacío usa la plantilla, que ves en gris. Una palabra clave por URL: si se repite, compiten entre sí.' );
		echo '<form method="get" class="espx-inline"><input type="hidden" name="page" value="espx-seo-bulk"><label for="espx-type">Contenido</label> <select name="type" id="espx-type">';
		foreach ( $types as $key => $label ) {
			printf( '<option value="%s" %s>%s</option>', esc_attr( $key ), selected( $key, $type, false ), esc_html( $label ) );
		}
		echo '</select> <label class="screen-reader-text" for="espx-find">Buscar</label><input type="search" name="find" id="espx-find" value="' . esc_attr( $find ) . '" placeholder="Buscar por nombre"> <button class="button">Mostrar</button></form>';
		Menu::form( 'espx_bulk' );
		echo '<input type="hidden" name="kind" value="' . ( $term ? 'term' : 'post' ) . '"><input type="hidden" name="back" value="' . esc_attr( $base . '&paged=' . $page ) . '">';
		echo '<table class="widefat espx-bulk"><thead><tr><th>Contenido</th><th>Título y descripción</th><th>Palabra clave</th></tr></thead><tbody>';
		$kind = $term ? 'term' : 'post';
		foreach ( $items as list( $id, $name, $url ) ) {
			list( $auto_title, $auto_desc ) = Meta::for_object( array( $kind, $id ) );
			$f                              = 'item[' . (int) $id . ']';
			echo '<tr><td><strong>' . esc_html( $name ? $name : '(sin título)' ) . '</strong><br><a href="' . esc_url( $url ) . '" target="_blank">' . esc_html( rawurldecode( Support::path( $url ) ) ) . '</a></td><td>';
			printf( '<input type="text" class="large-text" name="%s[title]" value="%s" placeholder="%s" data-max="60" aria-label="Título"><span class="espx-count"></span>', esc_attr( $f ), esc_attr( (string) Support::meta( $kind, $id, 'title' ) ), esc_attr( $auto_title ) );
			printf( '<textarea class="large-text" rows="2" name="%s[desc]" placeholder="%s" data-max="160" aria-label="Descripción">%s</textarea><span class="espx-count"></span></td><td>', esc_attr( $f ), esc_attr( $auto_desc ), esc_textarea( (string) Support::meta( $kind, $id, 'desc' ) ) );
			printf( '<input type="text" name="%s[kw]" value="%s" aria-label="Palabra clave">', esc_attr( $f ), esc_attr( (string) Support::meta( $kind, $id, 'kw' ) ) );
			foreach ( array(
				'intent' => array( 'Intención', Fields::intents() ),
				'phase'  => array( 'Fase', Fields::phases() ),
			) as $key => $data ) {
				echo '<select name="' . esc_attr( $f . '[' . $key . ']' ) . '" aria-label="' . esc_attr( $data[0] ) . '">';
				foreach ( $data[1] as $value => $label ) {
					printf( '<option value="%s" %s>%s</option>', esc_attr( $value ), selected( $value, Support::meta( $kind, $id, $key ), false ), esc_html( '' === $value ? $data[0] : $label ) );
				}
				echo '</select>';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';
		if ( ! $items ) {
			echo '<p>No hay contenidos que mostrar.</p>';
		}
		$links = paginate_links(
			array(
				'base'    => $base . '&paged=%#%',
				'format'  => '',
				'current' => $page,
				'total'   => max( 1, (int) ceil( $total / $per ) ),
			)
		);
		echo $links ? '<p class="espx-pages">' . wp_kses_post( $links ) . '</p>' : '';
		submit_button( 'Guardar esta página' );
		echo '</form>';
		Menu::close();
	}

	/**
	 * Guarda los campos modificados de la página actual.
	 */
	public static function save(): void {
		Menu::guard( 'espx_bulk' );
		// phpcs:disable WordPress.Security -- Nonce comprobado en guard(); valores sanitizados según su tipo.
		$kind  = 'term' === sanitize_key( $_POST['kind'] ?? '' ) ? 'term' : 'post';
		$count = 0;
		foreach ( (array) wp_unslash( $_POST['item'] ?? array() ) as $id => $row ) {
			$id     = absint( $id );
			$object = $id ? ( 'term' === $kind ? get_term( $id ) : get_post( $id ) ) : null;
			if ( ! $object || is_wp_error( $object ) || ! current_user_can( 'term' === $kind ? 'edit_term' : 'edit_post', $id ) ) {
				continue;
			}
			$fields = Fields::meta( $kind, 'term' === $kind ? $object->taxonomy : $object->post_type )['Buscadores'];
			foreach ( self::KEYS as $key ) {
				$value = Fields::sanitize( $fields[ $key ], $row[ $key ] ?? '' );
				if ( Support::meta( $kind, $id, $key ) !== $value ) {
					Metabox::store( $kind, $id, $key, $value );
					++$count;
				}
			}
		}
		$back = wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['back'] ?? '' ) ), admin_url( 'admin.php?page=espx-seo-bulk' ) );
		// phpcs:enable
		Menu::flash( 'success', 1 === $count ? '1 campo actualizado.' : $count . ' campos actualizados.' );
		wp_safe_redirect( $back );
		exit;
	}
}
