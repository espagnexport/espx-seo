<?php
/**
 * Módulos visibles: FAQ, resumen citable, comparativas, selección, enlazado y mapas. Todos tienen shortcode.
 *
 * @package EspxSeo
 */

namespace Espx\SEO\Modules;

use Espx\SEO\Options;
use Espx\SEO\Plugin;
use Espx\SEO\Support;

defined( 'ABSPATH' ) || exit;

/** Módulos visibles: FAQ, resumen citable, comparativas, selección, enlazado y mapas. Todos tienen shortcode. */
final class Content {

	/**
	 * Preguntas pintadas en la página.
	 *
	 * @var array
	 */
	private static array $faq = array();
	/**
	 * Si ya se ha pintado la introducción.
	 *
	 * @var bool
	 */
	private static bool $intro = false;

	/**
	 * Registra los shortcodes y la inserción automática.
	 */
	public static function register(): void {
		$codes = array(
			'espx_faq'       => 'faq',
			'espx_summary'   => 'summary',
			'espx_compare'   => 'compare',
			'espx_selection' => 'selection',
			'espx_related'   => 'related',
			'espx_links'     => 'links',
			'espx_guide'     => 'guide',
			'espx_products'  => 'products',
			'espx_campaigns' => 'campaigns',
			'espx_sitemap'   => 'sitemap',
		);
		foreach ( $codes as $tag => $method ) {
			add_shortcode( $tag, static fn( $atts = array() ) => self::$method( (array) $atts ) );
		}
		add_action( 'wp_enqueue_scripts', static fn() => wp_register_style( 'espx-seo', ESPX_SEO_URL . 'assets/front.css', array(), ESPX_SEO_VERSION ) );
		add_filter( 'the_content', array( self::class, 'append' ), 30 );

		if ( Options::on( 'auto_modules' ) ) {
			add_action( 'woocommerce_archive_description', array( self::class, 'term_intro' ), 12 );
			add_action( 'woocommerce_before_shop_loop', array( self::class, 'term_intro' ), 5 ); // Temas de bloques: el gancho anterior no se ejecuta.
			add_action( 'woocommerce_after_shop_loop', array( self::class, 'term_modules' ), 20 );
			add_action( 'woocommerce_after_single_product_summary', array( self::class, 'product_modules' ), 12 );
		}
	}

	/**
	 * Carga los estilos cuando algún bloque los necesita.
	 */
	public static function styles(): void {
		wp_enqueue_style( 'espx-seo' );
	}

	/**
	 * Preguntas que se han pintado en la página.
	 *
	 * @return array
	 */
	public static function rendered_faq(): array {
		return array_values( self::$faq );
	}

	/**
	 * Envuelve un bloque con su encabezado.
	 *
	 * @param string $name  Nombre.
	 * @param string $title Título.
	 * @param string $body  Contenido del bloque.
	 * @param int    $level Nivel del encabezado.
	 * @return string
	 */
	private static function section( string $name, string $title, string $body, int $level = 2 ): string {
		if ( '' === $body ) {
			return '';
		}
		self::styles();
		return sprintf( '<section class="espx-block espx-%1$s alignwide"><h%2$d>%3$s</h%2$d>%4$s</section>', esc_attr( $name ), $level, esc_html( $title ), $body );
	}

	/**
	 * Contenido del módulo: el objeto actual o el indicado con id="".
	 *
	 * @param array $atts Atributos del shortcode.
	 * @return array
	 */
	private static function target( array $atts ): array {
		if ( ! empty( $atts['id'] ) ) {
			return array( ! empty( $atts['term'] ) ? 'term' : 'post', absint( $atts['id'] ) );
		}
		if ( in_the_loop() && get_the_ID() && is_singular() ) {
			return array( 'post', get_the_ID() );
		}
		return Support::current();
	}

	/* ---------- Bloques ---------- */

	/**
	 * Preguntas frecuentes.
	 *
	 * @param array $atts Atributos del shortcode.
	 * @return string
	 */
	public static function faq( array $atts = array() ): string {
		list( $kind, $id ) = self::target( $atts );
		if ( ! $id || 'user' === $kind || ( 'post' === $kind && post_password_required( $id ) ) ) {
			return '';
		}
		$html = '';
		foreach ( (array) Support::meta( $kind, $id, 'faq' ) as $row ) {
			if ( ! is_array( $row ) || '' === $row['q'] || '' === $row['a'] ) {
				continue;
			}
			self::$faq[ md5( $row['q'] ) ] = $row;
			$html                         .= '<details><summary><h3>' . esc_html( $row['q'] ) . '</h3></summary><div>' . wp_kses_post( wpautop( $row['a'] ) ) . '</div></details>';
		}
		return self::section( 'faq', $atts['title'] ?? __( 'Preguntas frecuentes', 'espx-seo' ), $html );
	}

	/**
	 * «En resumen»: frases y datos con sentido propio, fáciles de extraer y citar.
	 *
	 * @param array $atts Atributos del shortcode.
	 * @return string
	 */
	public static function summary( array $atts = array() ): string {
		list( $kind, $id ) = self::target( $atts );
		$product           = 'post' === $kind && Plugin::woo() ? wc_get_product( $id ) : null;
		if ( ! $product ) {
			return '';
		}
		$html = '';
		foreach ( array( 'what', 'who' ) as $key ) {
			$text  = (string) Support::meta( 'post', $id, $key );
			$html .= '' !== $text ? wpautop( wp_kses_post( $text ) ) : '';
		}
		$best = (string) Support::meta( 'post', $id, 'bestfor' );
		if ( '' !== $best ) {
			/* translators: 1: producto, 2: uso */
			$html .= '<p>' . esc_html( sprintf( __( '%1$s es una buena opción para %2$s.', 'espx-seo' ), $product->get_name(), rtrim( $best, '.' ) ) ) . '</p>';
		}
		return '' === $html ? '' : self::section( 'summary', $atts['title'] ?? __( 'En resumen', 'espx-seo' ), $html );
	}

	/**
	 * Tabla comparativa con criterios de decisión y los atributos que comparten los productos.
	 *
	 * @param array $atts Atributos del shortcode.
	 * @return string
	 */
	public static function compare( array $atts = array() ): string {
		if ( ! Plugin::woo() ) {
			return '';
		}
		list( $kind, $id ) = self::target( $atts );
		$list              = (string) ( $atts['ids'] ?? Support::meta( $kind ? $kind : 'post', $id, 'compare' ) );
		$ids               = Support::product_ids( $list );
		if ( $ids && 'post' === $kind && 'product' === get_post_type( $id ) && ! in_array( $id, $ids, true ) ) {
			array_unshift( $ids, $id );
		}
		$products = array_slice( array_filter( array_map( 'wc_get_product', $ids ), static fn( $p ) => $p && $p->is_visible() ), 0, 4 );
		if ( count( $products ) < 2 ) {
			return '';
		}
		$labels = array(
			'price'  => __( 'Precio', 'espx-seo' ),
			'best'   => __( 'Mejor para', 'espx-seo' ),
			'stock'  => __( 'Disponibilidad', 'espx-seo' ),
			'rating' => __( 'Valoración', 'espx-seo' ),
		);
		$rows   = array();
		$count  = array();
		$head   = '';
		foreach ( $products as $i => $product ) {
			$head                          .= '<th scope="col"><a href="' . esc_url( $product->get_permalink() ) . '">' . $product->get_image( 'woocommerce_gallery_thumbnail' ) . '<span>' . esc_html( $product->get_name() ) . '</span></a></th>';
			$rows[ $labels['price'] ][ $i ] = $product->get_price_html();
			$rows[ $labels['best'] ][ $i ]  = esc_html( (string) Support::meta( 'post', $product->get_id(), 'bestfor' ) );
			$rows[ $labels['stock'] ][ $i ] = esc_html( self::stock_label( $product ) );
			if ( $product->get_rating_count() ) {
				/* translators: 1: nota media, 2: número de reseñas */
				$rows[ $labels['rating'] ][ $i ] = esc_html( sprintf( __( '%1$s de 5 (%2$d)', 'espx-seo' ), number_format_i18n( (float) $product->get_average_rating(), 1 ), $product->get_review_count() ) );
			}
			foreach ( Schema::attributes( $product ) as $label => $data ) {
				$rows[ $label ][ $i ] = esc_html( implode( ', ', $data[0] ) );
				$count[ $label ]      = ( $count[ $label ] ?? 0 ) + 1;
			}
		}
		$body = '';
		foreach ( $rows as $label => $cells ) {
			$cells = array_filter( $cells, 'strlen' );
			if ( ! $cells || ( isset( $count[ $label ] ) && $count[ $label ] < 2 ) ) {
				continue; // Un atributo que solo tiene un producto no ayuda a comparar.
			}
			$body .= '<tr><th scope="row">' . esc_html( $label ) . '</th>';
			foreach ( array_keys( $products ) as $i ) {
				$body .= '<td>' . ( $cells[ $i ] ?? '—' ) . '</td>';
			}
			$body .= '</tr>';
		}
		$table = '<div class="espx-scroll" tabindex="0"><table><thead><tr><td></td>' . $head . '</tr></thead><tbody>' . $body . '</tbody></table></div>';
		return self::section( 'compare', $atts['title'] ?? __( 'Comparativa rápida', 'espx-seo' ), $table );
	}

	/**
	 * Disponibilidad en palabras.
	 *
	 * @param \WC_Product $product Producto.
	 * @return string
	 */
	private static function stock_label( \WC_Product $product ): string {
		return match ( Support::availability( $product ) ) {
			'InStock'      => __( 'Disponible', 'espx-seo' ),
			'BackOrder'    => __( 'Bajo pedido', 'espx-seo' ),
			'Discontinued' => __( 'Descatalogado', 'espx-seo' ),
			default        => __( 'Agotado', 'espx-seo' ),
		};
	}

	/**
	 * Selección con stock: más vendidos, mejor valorados, novedades u ofertas.
	 *
	 * @param array $atts Atributos del shortcode.
	 * @return string
	 */
	public static function selection( array $atts = array() ): string {
		if ( ! Plugin::woo() ) {
			return '';
		}
		list( $kind, $id ) = self::target( $atts );
		$titles            = array(
			'popularity' => __( 'Los más vendidos', 'espx-seo' ),
			'rating'     => __( 'Los mejor valorados', 'espx-seo' ),
			'date'       => __( 'Novedades', 'espx-seo' ),
			'sale'       => __( 'En oferta', 'espx-seo' ),
		);
		$by                = (string) ( $atts['by'] ?? ( 'term' === $kind ? ( Support::either( Support::meta( 'term', $id, 'selection' ), Options::get( 'selection' ) ) ) : 'popularity' ) );
		if ( ! isset( $titles[ $by ] ) ) {
			return '';
		}
		$ids = self::pick( 'term' === $kind ? $id : 0, $by, max( 1, min( 12, (int) ( $atts['limit'] ?? 4 ) ) ) );
		return self::section( 'selection', $atts['title'] ?? $titles[ $by ], self::cards( $ids ) );
	}

	/**
	 * Productos visibles y con stock de una categoría.
	 *
	 * @param int    $term  Categoría o etiqueta.
	 * @param string $by    Criterio de orden.
	 * @param int    $limit Límite.
	 * @param array  $not   Productos que se excluyen.
	 * @return array
	 */
	public static function pick( int $term, string $by, int $limit, array $not = array() ): array {
		$args = array(
			'status'       => 'publish',
			'stock_status' => 'instock',
			'visibility'   => 'catalog',
			'limit'        => $limit,
			'return'       => 'ids',
			'exclude'      => $not,
		);
		if ( $term ) {
			$slug             = get_term_field( 'slug', $term, 'product_cat' );
			$args['category'] = array( is_wp_error( $slug ) ? '' : $slug );
		}
		if ( 'popularity' === $by || 'rating' === $by ) {
			$args += array(
				'meta_key' => 'popularity' === $by ? 'total_sales' : '_wc_average_rating', // phpcs:ignore WordPress.DB.SlowDBQuery -- Consulta acotada y poco frecuente.
				'orderby'  => array(
					'meta_value_num' => 'DESC',
					'ID'             => 'DESC',
				),
			); // phpcs:ignore WordPress.DB.SlowDBQuery -- Consulta acotada y poco frecuente.
		} elseif ( 'sale' === $by ) {
			$args['include'] = Support::either( wc_get_product_ids_on_sale(), array( 0 ) );
		} else {
			$args += array(
				'orderby' => 'date',
				'order'   => 'DESC',
			);
		}
		$ids = array_filter( wc_get_products( $args ), static fn( $id ) => ! in_array( Support::meta( 'post', (int) $id, 'life' ), array( 'discontinued', 'gone' ), true ) );
		if ( 'rating' === $by ) {
			$ids = array_filter( $ids, static fn( $id ) => (float) get_post_meta( $id, '_wc_average_rating', true ) > 0 );
		}
		return array_values( array_map( 'intval', $ids ) );
	}

	/**
	 * Tarjetas de producto.
	 *
	 * @param array $ids Identificadores de producto.
	 * @return string
	 */
	public static function cards( array $ids ): string {
		$html = '';
		foreach ( $ids as $id ) {
			$product = wc_get_product( $id );
			if ( ! $product || ! $product->is_visible() ) {
				continue;
			}
			$image = $product->get_image( 'woocommerce_thumbnail', array( 'alt' => $product->get_name() ) );
			$html .= '<li><a href="' . esc_url( $product->get_permalink() ) . '">' . $image . '<span class="espx-name">' . esc_html( $product->get_name() ) . '</span></a><span class="espx-price">' . $product->get_price_html() . '</span></li>';
		}
		return '' === $html ? '' : '<ul class="espx-cards">' . $html . '</ul>';
	}

	/**
	 * Categorías relacionadas ordenadas por peso: manuales, subcategorías (0,9) y hermanas (0,5).
	 *
	 * @param array $atts Atributos del shortcode.
	 * @return string
	 */
	public static function related( array $atts = array() ): string {
		list( $kind, $id ) = self::target( $atts );
		$limit             = (int) ( $atts['limit'] ?? Options::get( 'related_cats' ) );
		$term              = 'term' === $kind ? get_term( $id ) : null;
		if ( ! $term instanceof \WP_Term || $limit < 1 ) {
			return '';
		}
		$found = array();
		foreach ( (array) Support::meta( 'term', $id, 'related' ) as $row ) {
			if ( is_array( $row ) && $row['term'] ) {
				$found[ $row['term'] ] = array( (float) $row['weight'] + 0.01, $row['anchor'] ); // La decisión manual gana a igualdad de peso.
			}
		}
		$auto = array( array( $term->term_id, 0.9 ) );
		if ( $term->parent ) {
			$auto[] = array( $term->parent, 0.5 );
		}
		foreach ( $auto as list( $parent, $weight ) ) {
			$terms = get_terms(
				array(
					'taxonomy'   => $term->taxonomy,
					'parent'     => $parent,
					'hide_empty' => true,
					'orderby'    => 'count',
					'order'      => 'DESC',
					'number'     => $limit + 1,
				)
			);
			foreach ( is_array( $terms ) ? $terms : array() as $near ) {
				$found += array( $near->term_id => array( $weight, '' ) );
			}
		}
		unset( $found[ $id ] );
		uasort( $found, static fn( $a, $b ) => $b[0] <=> $a[0] );
		$html = '';
		foreach ( $found as $near_id => $data ) {
			$near = get_term( $near_id, $term->taxonomy );
			if ( ! $near instanceof \WP_Term || ! $near->count || '' !== Meta::term_noindex( $near ) ) {
				continue;
			}
			$html .= '<li><a href="' . esc_url( get_term_link( $near ) ) . '">' . esc_html( $data[1] ? $data[1] : $near->name ) . '</a></li>';
			if ( --$limit < 1 ) {
				break;
			}
		}
		return self::section( 'related', $atts['title'] ?? __( 'Categorías relacionadas', 'espx-seo' ), '' === $html ? '' : '<ul class="espx-chips">' . $html . '</ul>' );
	}

	/**
	 * Búsquedas populares: enlaces manuales más las facetas estratégicas de esta categoría.
	 *
	 * @param array $atts Atributos del shortcode.
	 * @return string
	 */
	public static function links( array $atts = array() ): string {
		list( $kind, $id ) = self::target( $atts );
		if ( 'term' !== $kind ) {
			return '';
		}
		$items = array();
		foreach ( (array) Support::meta( 'term', $id, 'links' ) as $row ) {
			if ( is_array( $row ) && $row['url'] && $row['label'] ) {
				$items[ $row['url'] ] = $row['label'];
			}
		}
		$link = get_term_link( $id );
		foreach ( is_wp_error( $link ) ? array() : Facets::live() as $rule ) {
			if ( Support::path( $link ) === $rule['path'] ) {
				$items += array( $rule['url'] => $rule['h1'] ? $rule['h1'] : $rule['title'] );
			}
		}
		$html = '';
		foreach ( array_filter( $items ) as $url => $label ) {
			$html .= '<li><a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></li>';
		}
		return self::section( 'links', $atts['title'] ?? __( 'Búsquedas populares', 'espx-seo' ), '' === $html ? '' : '<ul class="espx-chips">' . $html . '</ul>' );
	}

	/**
	 * Guía de la categoría.
	 *
	 * @param array $atts Atributos del shortcode.
	 * @return string
	 */
	public static function guide( array $atts = array() ): string {
		list( $kind, $id ) = self::target( $atts );
		$text              = 'term' === $kind ? (string) Support::meta( 'term', $id, 'guide' ) : '';
		if ( '' === $text ) {
			return '';
		}
		self::styles();
		return '<div class="espx-block espx-guide alignwide">' . do_shortcode( wp_kses_post( wpautop( $text ) ) ) . '</div>';
	}

	/**
	 * Productos recomendados.
	 *
	 * @param array $atts Atributos del shortcode.
	 * @return string
	 */
	public static function products( array $atts = array() ): string {
		if ( ! Plugin::woo() ) {
			return '';
		}
		list( , $id ) = self::target( $atts );
		$ids          = Support::product_ids( (string) ( $atts['ids'] ?? Support::meta( 'post', $id, 'products' ) ) );
		return self::section( 'products', $atts['title'] ?? __( 'Productos recomendados', 'espx-seo' ), self::cards( $ids ) );
	}

	/**
	 * Enlaces permanentes a las campañas recurrentes: pensado para el pie, así nunca quedan huérfanas.
	 *
	 * @return string
	 */
	public static function campaigns(): string {
		$html = '';
		foreach ( get_posts(
			array(
				'post_type'      => Support::post_types(),
				'posts_per_page' => 50,
				'meta_key'       => '_espx_is_campaign', // phpcs:ignore WordPress.DB.SlowDBQuery -- Consulta acotada y poco frecuente.
				'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery -- Consulta acotada y poco frecuente.
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		) as $post ) { // phpcs:ignore WordPress.DB.SlowDBQuery -- Consulta acotada y poco frecuente.
			$html .= '<li><a href="' . esc_url( get_permalink( $post ) ) . '">' . esc_html( get_the_title( $post ) ) . '</a></li>';
		}
		$terms = get_terms(
			array(
				'taxonomy'   => Support::taxonomies(),
				'hide_empty' => false,
				'meta_key'   => '_espx_is_campaign', // phpcs:ignore WordPress.DB.SlowDBQuery -- Consulta acotada y poco frecuente.
				'meta_value' => '1', // phpcs:ignore WordPress.DB.SlowDBQuery -- Consulta acotada y poco frecuente.
			)
		); // phpcs:ignore WordPress.DB.SlowDBQuery -- Consulta acotada y poco frecuente.
		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			$html .= '<li><a href="' . esc_url( get_term_link( $term ) ) . '">' . esc_html( $term->name ) . '</a></li>';
		}
		return '' === $html ? '' : '<ul class="espx-campaigns">' . $html . '</ul>';
	}

	/**
	 * Mapa del sitio HTML: categorías, páginas y campañas indexables.
	 *
	 * @return string
	 */
	public static function sitemap(): string {
		$html = '';
		foreach ( array( 'product_cat', 'category' ) as $taxonomy ) {
			$terms = taxonomy_exists( $taxonomy ) ? get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'hide_empty' => true,
				)
			) : array();
			$skip  = array();
			foreach ( is_array( $terms ) ? $terms : array() as $term ) {
				if ( '' !== Meta::term_noindex( $term ) ) {
					$skip[] = $term->term_id;
				}
			}
			$list  = $terms && ! is_wp_error( $terms ) ? wp_list_categories(
				array(
					'taxonomy'         => $taxonomy,
					'title_li'         => '',
					'echo'             => false,
					'hide_empty'       => true,
					'exclude'          => $skip,
					'show_option_none' => '',
				)
			) : '';
			$html .= $list ? '<h2>' . esc_html( get_taxonomy( $taxonomy )->labels->name ) . '</h2><ul>' . $list . '</ul>' : '';
		}
		$skip = array_map( 'intval', (array) Options::get( 'noindex_pages' ) );
		foreach ( Plugin::woo() ? array( 'cart', 'checkout', 'myaccount' ) : array() as $page ) {
			$skip[] = (int) wc_get_page_id( $page );
		}
		$pages = wp_list_pages(
			array(
				'title_li' => '',
				'echo'     => false,
				'exclude'  => implode( ',', array_filter( $skip, static fn( $p ) => $p > 0 ) ),
			)
		);
		$html .= $pages ? '<h2>' . esc_html__( 'Páginas', 'espx-seo' ) . '</h2><ul>' . $pages . '</ul>' : '';
		return '<div class="espx-sitemap">' . $html . '</div>';
	}

	/* ---------- Inserción automática ---------- */

	/**
	 * Pinta la introducción de la categoría.
	 */
	public static function term_intro(): void {
		if ( ! self::$intro && is_tax() && Facets::is_clean() ) {
			self::$intro = true;
			$text        = (string) Support::meta( 'term', get_queried_object_id(), 'intro' );
			if ( '' !== $text ) {
				self::styles();
				echo '<div class="espx-intro alignwide">' . wp_kses_post( wpautop( $text ) ) . '</div>';
			}
		}
	}

	/**
	 * Pinta los módulos bajo el listado.
	 */
	public static function term_modules(): void {
		if ( ! is_tax() || ! Facets::is_clean() ) {
			return;
		}
		echo self::links() . self::selection() . self::compare() . self::guide() . self::faq() . self::related(); // phpcs:ignore WordPress.Security.EscapeOutput -- Cada bloque escapa su salida.
	}

	/**
	 * Pinta los módulos de la ficha.
	 */
	public static function product_modules(): void {
		echo ( Options::on( 'product_summary' ) ? self::summary() : '' ) . self::compare() . self::faq(); // phpcs:ignore WordPress.Security.EscapeOutput -- Cada bloque escapa su salida.
	}

	/**
	 * Entradas y páginas: productos recomendados, FAQ y fuentes al final, salvo que ya se hayan colocado a mano.
	 *
	 * @param string $content Contenido de la entrada.
	 * @return string
	 */
	public static function append( string $content ): string {
		if ( ! is_singular() || is_singular( 'product' ) || ! in_the_loop() || ! is_main_query() || get_the_ID() !== get_queried_object_id() || post_password_required() ) {
			return $content;
		}
		$raw   = (string) get_post_field( 'post_content', get_the_ID() );
		$tail  = has_shortcode( $raw, 'espx_products' ) ? '' : self::products();
		$tail .= has_shortcode( $raw, 'espx_faq' ) || self::$faq ? '' : self::faq();
		$html  = '';
		foreach ( (array) Support::meta( 'post', get_the_ID(), 'sources' ) as $row ) {
			if ( is_array( $row ) && $row['url'] ) {
				$html .= '<li><a href="' . esc_url( $row['url'] ) . '">' . esc_html( $row['label'] ? $row['label'] : $row['url'] ) . '</a></li>';
			}
		}
		return $content . $tail . self::section( 'sources', __( 'Fuentes', 'espx-seo' ), '' === $html ? '' : '<ul>' . $html . '</ul>' );
	}
}
