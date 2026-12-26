<?php
/**
 * Pinta los campos definidos en Fields.
 *
 * @package EspxSeo
 */

namespace Espx\SEO\Admin;

use Espx\SEO\Fields;
use Espx\SEO\Key_Pages;
use Espx\SEO\Support;

defined( 'ABSPATH' ) || exit;

/** Pinta los campos definidos en Fields. */
final class Form {

	/**
	 * Campo completo con etiqueta, ayuda y referencia al ebook.
	 *
	 * @param string $name  Nombre.
	 * @param string $key   Clave.
	 * @param array  $short Definición abreviada del campo.
	 * @param mixed  $value Valor.
	 */
	public static function row( string $name, string $key, array $short, mixed $value ): void {
		$f = Fields::field( $short );
		if ( 'heading' === $f['type'] ) {
			echo '<h3 class="espx-subhead">' . esc_html( $f['label'] ) . '</h3>';
			return;
		}
		$id    = 'espx-' . sanitize_html_class( $key );
		$check = 'check' === $f['type'];
		echo '<div class="espx-field espx-field-' . esc_attr( $f['type'] ) . '"><div class="espx-label">';
		if ( ! $check ) {
			echo '<label for="' . esc_attr( $id ) . '">' . esc_html( $f['label'] ) . '</label>';
		}
		echo '</div><div class="espx-control">';
		self::control( $name . '[' . $key . ']', $id, $f, $value );
		if ( $f['help'] || $f['ref'] ) {
			echo '<p class="espx-help" id="' . esc_attr( $id ) . '-help">' . esc_html( $f['help'] );
			if ( $f['ref'] ) {
				echo ' <span class="espx-ref" title="' . esc_attr__( 'Ebook volume and page', 'espx-seo' ) . '">' . esc_html( $f['ref'] ) . '</span>';
			}
			echo '</p>';
		}
		echo '</div></div>';
	}

	/**
	 * Pinta el control de un campo según su tipo.
	 *
	 * @param string $name  Nombre.
	 * @param string $id    Identificador.
	 * @param array  $f     Definición del campo.
	 * @param mixed  $value Valor.
	 */
	public static function control( string $name, string $id, array $f, mixed $value ): void {
		$n    = esc_attr( $name );
		$i    = esc_attr( $id );
		$help = ! empty( $f['help'] ) ? ' aria-describedby="' . $i . '-help"' : '';
		switch ( $f['type'] ) {
			case 'check':
				printf( '<input type="hidden" name="%1$s" value="0"><label class="espx-check"><input type="checkbox" id="%2$s" name="%1$s" value="1" %3$s%5$s> <span>%4$s</span></label>', $n, $i, checked( ! empty( $value ), true, false ), esc_html( $f['label'] ?? '' ), $help ); // phpcs:ignore WordPress.Security.EscapeOutput -- Los atributos ya están escapados.
				break;
			case 'own_page':
				printf( '<input type="text" inputmode="url" class="regular-text" id="%2$s" name="%1$s" value="%3$s" list="espx-pages" placeholder="%5$s"%4$s>', $n, $i, esc_attr( (string) $value ), $help, esc_attr( home_url( '/' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- Los atributos ya están escapados.
				self::page_list();
				echo '<p class="espx-page-status">' . esc_html( Key_Pages::status( substr( $id, strlen( 'espx-page_' ) ) ) ) . '</p>';
				break;
			case 'number':
				printf( '<input type="number" class="small-text" id="%2$s" name="%1$s" value="%3$s"%4$s>', $n, $i, esc_attr( (string) $value ), $help ); // phpcs:ignore WordPress.Security.EscapeOutput -- Los atributos ya están escapados.
				break;
			case 'date':
				printf( '<input type="date" id="%2$s" name="%1$s" value="%3$s"%4$s>', $n, $i, esc_attr( (string) $value ), $help ); // phpcs:ignore WordPress.Security.EscapeOutput -- Los atributos ya están escapados.
				break;
			case 'counted':
			case 'countedarea':
				$max  = (int) ( $f['options']['max'] ?? 60 );
				$attr = $n;
				if ( 'counted' === $f['type'] ) {
					printf( '<input type="text" class="large-text" id="%2$s" name="%1$s" value="%3$s" data-max="%4$d"%5$s>', $attr, $i, esc_attr( (string) $value ), $max, $help ); // phpcs:ignore WordPress.Security.EscapeOutput -- Los atributos ya están escapados.
				} else {
					printf( '<textarea class="large-text" rows="3" id="%2$s" name="%1$s" data-max="%4$d"%5$s>%3$s</textarea>', $attr, $i, esc_textarea( (string) $value ), $max, $help ); // phpcs:ignore WordPress.Security.EscapeOutput -- Los atributos ya están escapados.
				}
				echo '<span class="espx-count" aria-live="polite"></span>';
				break;
			case 'area':
			case 'html':
				printf( '<textarea class="large-text" rows="%4$d" id="%2$s" name="%1$s"%5$s>%3$s</textarea>', $n, $i, esc_textarea( (string) $value ), 'html' === $f['type'] ? 10 : 3, $help ); // phpcs:ignore WordPress.Security.EscapeOutput -- Los atributos ya están escapados.
				break;
			case 'select':
				echo '<select id="' . $i . '" name="' . $n . '"' . $help . '>'; // phpcs:ignore WordPress.Security.EscapeOutput -- Los atributos ya están escapados.
				foreach ( $f['options'] as $key => $label ) {
					printf( '<option value="%s" %s>%s</option>', esc_attr( (string) $key ), selected( (string) $key, (string) $value, false ), esc_html( $label ) );
				}
				echo '</select>';
				break;
			case 'term':
				echo '<select id="' . $i . '" name="' . $n . '"><option value="0">—</option>'; // phpcs:ignore WordPress.Security.EscapeOutput -- Los atributos ya están escapados.
				foreach ( self::categories( $f['options']['taxonomy'] ?? 'product_cat' ) as $term_id => $label ) {
					printf( '<option value="%d" %s>%s</option>', (int) $term_id, selected( (int) $term_id, (int) $value, false ), esc_html( $label ) );
				}
				echo '</select>';
				break;
			case 'pages':
				echo '<div class="espx-list" id="' . $i . '"><input type="hidden" name="' . $n . '[]" value="0">'; // phpcs:ignore WordPress.Security.EscapeOutput -- Los atributos ya están escapados.
				foreach ( Support::either( get_pages( array( 'number' => 300 ) ), array() ) as $page ) {
					printf( '<label><input type="checkbox" name="%s[]" value="%d" %s> %s</label>', $n, (int) $page->ID, checked( in_array( $page->ID, array_map( 'intval', (array) $value ), true ), true, false ), esc_html( $page->post_title ? $page->post_title : '#' . $page->ID ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- Los atributos ya están escapados.
				}
				echo '</div>';
				break;
			case 'types':
				echo '<div class="espx-list" id="' . $i . '"><input type="hidden" name="' . $n . '[]" value="">'; // phpcs:ignore WordPress.Security.EscapeOutput -- Los atributos ya están escapados.
				foreach ( array_merge( get_post_types( array( 'public' => true ), 'objects' ), get_taxonomies( array( 'public' => true ), 'objects' ) ) as $object ) {
					if ( in_array( $object->name, array( 'attachment', 'post_format' ), true ) ) {
						continue;
					}
					printf( '<label><input type="checkbox" name="%s[]" value="%s" %s> %s <code>%s</code></label>', $n, esc_attr( $object->name ), checked( in_array( $object->name, (array) $value, true ), true, false ), esc_html( $object->labels->name ), esc_html( $object->name ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- Los atributos ya están escapados.
				}
				echo '</div>';
				break;
			case 'rows':
				self::rows( $name, $id, $f, (array) $value );
				break;
			default:
				printf( '<input type="%4$s" class="regular-text" id="%2$s" name="%1$s" value="%3$s"%5$s>', $n, $i, esc_attr( (string) $value ), 'text', $help ); // phpcs:ignore WordPress.Security.EscapeOutput -- Los atributos ya están escapados.
		}
	}

	/**
	 * Páginas publicadas que se sugieren al escribir. Se imprime una sola vez.
	 */
	private static function page_list(): void {
		static $done = false;
		if ( $done ) {
			return;
		}
		$done  = true;
		$pages = get_pages( array( 'number' => 500 ) );
		echo '<datalist id="espx-pages">';
		foreach ( is_array( $pages ) ? $pages : array() as $page ) {
			printf( '<option value="%s">%s</option>', esc_url( (string) get_permalink( $page ) ), esc_html( $page->post_title ) );
		}
		echo '</datalist>';
	}

	/**
	 * Pinta un campo con filas repetibles.
	 *
	 * @param string $name Nombre.
	 * @param string $id   Identificador.
	 * @param array  $f    Definición del campo.
	 * @param array  $rows Filas guardadas.
	 */
	private static function rows( string $name, string $id, array $f, array $rows ): void {
		echo '<div class="espx-rows" id="' . esc_attr( $id ) . '" data-next="' . count( $rows ) . '"><input type="hidden" name="' . esc_attr( $name ) . '" value=""><div class="espx-rows-body">';
		foreach ( array_values( $rows ) as $i => $row ) {
			self::one_row( $name, $id, $f, (string) $i, (array) $row );
		}
		echo '</div><template>';
		self::one_row( $name, $id, $f, '__i__', array() );
		echo '</template><button type="button" class="button espx-add">' . esc_html__( 'Add', 'espx-seo' ) . '</button></div>';
	}

	/**
	 * Pinta una fila de un campo repetible.
	 *
	 * @param string $name Nombre.
	 * @param string $id   Identificador.
	 * @param array  $f    Definición del campo.
	 * @param string $i    Índice de la fila.
	 * @param array  $row  Fila del análisis.
	 */
	private static function one_row( string $name, string $id, array $f, string $i, array $row ): void {
		echo '<div class="espx-row"><div class="espx-cols">';
		foreach ( $f['cols'] as $key => $col ) {
			$def = array(
				'type'    => $col[0],
				'options' => 'select' === $col[0] ? $col[2] : array(),
				'default' => '',
				'label'   => $col[1],
			);
			$cid = $id . '-' . $i . '-' . $key;
			echo '<div class="espx-col espx-col-' . esc_attr( $col[0] ) . '"><label for="' . esc_attr( $cid ) . '">' . esc_html( $col[1] ) . '</label>';
			self::control( $name . '[' . $i . '][' . $key . ']', $cid, $def, $row[ $key ] ?? '' );
			echo '</div>';
		}
		echo '</div><button type="button" class="button-link espx-remove">' . esc_html__( 'Remove', 'espx-seo' ) . '</button></div>';
	}

	/**
	 * Categorías con su ruta completa.
	 *
	 * @param string $taxonomy Taxonomía.
	 * @return array
	 */
	private static function categories( string $taxonomy ): array {
		static $lists = array();
		if ( ! isset( $lists[ $taxonomy ] ) ) {
			$list  = array();
			$terms = get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'hide_empty' => false,
					'number'     => 1000,
				)
			);
			foreach ( is_array( $terms ) ? $terms : array() as $term ) {
				$path = array( $term->name );
				foreach ( get_ancestors( $term->term_id, $taxonomy, 'taxonomy' ) as $parent ) {
					array_unshift( $path, (string) get_term_field( 'name', $parent, $taxonomy ) );
				}
				$list[ $term->term_id ] = implode( ' › ', $path );
			}
			asort( $list, SORT_NATURAL | SORT_FLAG_CASE );
			$lists[ $taxonomy ] = $list;
		}
		return $lists[ $taxonomy ];
	}
}
