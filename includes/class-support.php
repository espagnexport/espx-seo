<?php
/**
 * Utilidades compartidas, sin estado.
 *
 * @package EspxSeo
 */

namespace Espx\SEO;

defined( 'ABSPATH' ) || exit;

/** Utilidades compartidas, sin estado. */
final class Support {

	/**
	 * Devuelve el primer valor si no está vacío y, si lo está, el alternativo.
	 *
	 * @param mixed $value    Valor preferido.
	 * @param mixed $fallback Valor de reserva.
	 * @return mixed
	 */
	public static function either( mixed $value, mixed $fallback ): mixed {
		return $value ? $value : $fallback;
	}

	/**
	 * Divide un texto en líneas o por comas, sin repetidos.
	 *
	 * @param string $text Texto.
	 * @return array
	 */
	public static function split( string $text ): array {
		return array_values( array_unique( array_filter( array_map( 'trim', self::either( preg_split( '/[\r\n,]+/', $text ), array() ) ), 'strlen' ) ) );
	}

	/**
	 * Contenido con sus bloques desplegados: incluye los patrones y deja fuera los bloques ocultos.
	 * No ejecuta los bloques dinámicos.
	 *
	 * @param string $html  Contenido guardado.
	 * @param array  $skip  Bloques que se descartan. «nosnippet» descarta los grupos marcados para no salir en extractos.
	 * @param array  $over  Textos propios de una copia del patrón, por nombre de bloque.
	 * @param int    $depth Nivel de patrones anidados.
	 * @return string
	 */
	public static function expand( string $html, array $skip = array(), array $over = array(), int $depth = 0 ): string {
		return has_blocks( $html ) && $depth < 6 ? self::walk( parse_blocks( $html ), $skip, $over, $depth ) : $html;
	}

	/**
	 * Recorre los bloques y une su HTML.
	 *
	 * @param array $blocks Bloques.
	 * @param array $skip   Bloques que se descartan.
	 * @param array $over   Textos propios de una copia del patrón.
	 * @param int   $depth  Nivel de patrones anidados.
	 * @return string
	 */
	private static function walk( array $blocks, array $skip, array $over, int $depth ): string {
		$out = '';
		foreach ( $blocks as $block ) {
			$name   = (string) $block['blockName'];
			$attr   = (array) $block['attrs'];
			$hidden = 'core/group' === $name && ! empty( $attr['espxNoSnippet'] ) && in_array( 'nosnippet', $skip, true );
			if ( $hidden || in_array( $name, $skip, true ) || false === ( $attr['metadata']['blockVisibility'] ?? null ) ) {
				continue;
			}
			if ( 'core/block' === $name ) {
				$post = get_post( (int) ( $attr['ref'] ?? 0 ) );
				if ( $post && 'wp_block' === $post->post_type && 'publish' === $post->post_status ) {
					$out .= self::expand( $post->post_content, $skip, (array) ( $attr['content'] ?? array() ), $depth + 1 );
				}
				continue;
			}
			if ( 'core/pattern' === $name ) {
				$out .= self::expand( self::pattern( (string) ( $attr['slug'] ?? '' ) ), $skip, array(), $depth + 1 );
				continue;
			}
			$inner = 0;
			$html  = '';
			foreach ( $block['innerContent'] as $piece ) {
				$html .= null === $piece ? self::walk( array( $block['innerBlocks'][ $inner++ ] ), $skip, $over, $depth ) : $piece;
			}
			$own = $over[ $attr['metadata']['name'] ?? '' ]['content'] ?? null;
			if ( is_string( $own ) ) {
				$html = (string) preg_replace_callback( '/^(\s*<[^>]+>).*(<\/[^>]+>\s*)$/s', static fn( $m ) => $m[1] . $own . $m[2], $html );
			}
			$out .= $html;
		}
		return $out;
	}

	/**
	 * Contenido de un patrón registrado por el tema o por un plugin.
	 *
	 * @param string $slug Nombre del patrón.
	 * @return string
	 */
	public static function pattern( string $slug ): string {
		return (string) ( \WP_Block_Patterns_Registry::get_instance()->get_registered( $slug )['content'] ?? '' );
	}

	/**
	 * Indica si se está pintando el contenido principal de la página: ni el extracto ni las entradas de un bucle de consulta.
	 *
	 * @return bool
	 */
	public static function in_main(): bool {
		return is_singular() && in_the_loop() && is_main_query() && get_the_ID() === get_queried_object_id() && ! doing_filter( 'get_the_excerpt' ) && ! post_password_required();
	}

	/**
	 * Módulos ya pintados en esta página, por el nombre de su shortcode.
	 *
	 * @var array
	 */
	private static array $placed = array();

	/**
	 * Anota los módulos que alguien ha colocado a mano, también en plantillas y partes de plantilla.
	 */
	public static function watch(): void {
		add_filter(
			'do_shortcode_tag',
			static function ( $html, $tag ) {
				if ( '' !== $html && str_starts_with( (string) $tag, 'espx_' ) ) {
					self::$placed[ $tag ] = true;
				}
				return $html;
			},
			10,
			2
		);
		foreach ( array( 'core/breadcrumbs', 'woocommerce/breadcrumbs' ) as $block ) {
			add_filter(
				'render_block_' . $block,
				static function ( $html ) {
					self::$placed['espx_breadcrumbs'] = isset( self::$placed['espx_breadcrumbs'] ) || '' !== trim( (string) $html );
					return $html;
				}
			);
		}
	}

	/**
	 * Indica si un módulo ya está colocado a mano en el contenido o en la plantilla: no se repite.
	 *
	 * @param string $tag Nombre del shortcode.
	 * @return bool
	 */
	public static function placed( string $tag ): bool {
		return self::in_layout( $tag ) || has_shortcode( self::expand( (string) get_post_field( 'post_content', get_the_ID() ) ), $tag );
	}

	/**
	 * Indica si un módulo ya se ha pintado o está colocado a mano en la plantilla.
	 *
	 * @param string $tag Nombre del shortcode.
	 * @return bool
	 */
	public static function in_layout( string $tag ): bool {
		$template = (string) ( $GLOBALS['_wp_current_template_content'] ?? '' );
		return ! empty( self::$placed[ $tag ] )
			|| has_shortcode( $template, $tag )
			|| ( 'espx_breadcrumbs' === $tag && ( has_block( 'core/breadcrumbs', $template ) || has_block( 'woocommerce/breadcrumbs', $template ) ) );
	}

	/**
	 * Bloques sin texto que leer: código, botones y archivos multimedia.
	 */
	public const SILENT = array( 'core/code', 'core/math', 'core/buttons', 'core/button', 'core/image', 'core/gallery', 'core/embed', 'core/file', 'core/audio', 'core/video', 'core/footnotes' );

	/**
	 * Texto plano, sin shortcodes ni bloques, en una línea.
	 *
	 * @param string $html Código HTML.
	 * @return string
	 */
	public static function plain( string $html ): string {
		$html = strip_shortcodes( self::expand( $html, self::SILENT ) );
		$html = preg_replace( '/<\/(p|div|h[1-6]|li|td|th|tr|summary|figcaption|button)>|<br\s*\/?>/i', '$0 ', $html );
		return trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
	}

	/**
	 * Recorta por palabra completa.
	 *
	 * @param string $text Texto.
	 * @param int    $max  Longitud máxima.
	 * @return string
	 */
	public static function cut( string $text, int $max ): string {
		if ( mb_strlen( $text ) <= $max ) {
			return $text;
		}
		$text  = mb_substr( $text, 0, $max - 1 );
		$space = mb_strrpos( $text, ' ' );
		return rtrim( $space ? mb_substr( $text, 0, $space ) : $text, ' ,.;:-–|' ) . '…';
	}

	/**
	 * Campo del plugin guardado en un contenido, categoría o usuario.
	 *
	 * @param string $type Tipo de contenido, taxonomía u objeto.
	 * @param int    $id   Identificador.
	 * @param string $key  Clave.
	 * @return mixed
	 */
	public static function meta( string $type, int $id, string $key ): mixed {
		$value = get_metadata( 'term' === $type ? 'term' : ( 'user' === $type ? 'user' : 'post' ), $id, '_espx_' . $key, true );
		$value = false === $value || null === $value ? '' : $value;
		return 'term' === $type ? Languages::term_meta( $id, $key, $value ) : $value;
	}

	/**
	 * Objeto principal de la petición: array( 'post'|'term'|'user'|'', id ).
	 *
	 * @return array
	 */
	public static function current(): array {
		if ( is_singular() ) {
			return array( 'post', get_queried_object_id() );
		}
		if ( is_home() && ! is_front_page() ) {
			return array( 'post', Languages::post_in( (int) get_option( 'page_for_posts' ) ) );
		}
		if ( function_exists( 'is_shop' ) && is_shop() ) {
			return array( 'post', max( 0, (int) wc_get_page_id( 'shop' ) ) );
		}
		if ( is_category() || is_tag() || is_tax() ) {
			return array( 'term', get_queried_object_id() );
		}
		if ( is_author() ) {
			return array( 'user', get_queried_object_id() );
		}
		return array( '', 0 );
	}

	/**
	 * Número de página de la petición actual.
	 *
	 * @return int
	 */
	public static function page_number(): int {
		return max( 1, (int) get_query_var( 'paged' ), is_singular() ? (int) get_query_var( 'page' ) : 1 );
	}

	/**
	 * Ruta normalizada de una URL propia (sin dominio, sin barra final, en minúsculas). Vacía si es externa.
	 *
	 * @param string $url Dirección de la página.
	 * @return string
	 */
	public static function path( string $url ): string {
		$parts = wp_parse_url( trim( $url ) );
		if ( ! is_array( $parts ) ) {
			return '';
		}
		$home = wp_parse_url( Languages::home() );
		$bare = static fn( mixed $host ): string => strtolower( (string) preg_replace( '/^www\./i', '', (string) $host ) );
		if ( isset( $parts['host'] ) && ! in_array( $bare( $parts['host'] ), array( $bare( $home['host'] ?? '' ), $bare( wp_parse_url( home_url(), PHP_URL_HOST ) ) ), true ) ) {
			return '';
		}
		$path = '/' . ltrim( rawurldecode( $parts['path'] ?? '/' ), '/' );
		$base = rtrim( $home['path'] ?? '', '/' );
		if ( '' !== $base && 0 === strpos( $path . '/', $base . '/' ) ) {
			$path = '/' . ltrim( substr( $path, strlen( $base ) ), '/' );
		}
		$path = mb_strtolower( untrailingslashit( $path ) );
		return '' === $path ? '/' : $path;
	}

	/**
	 * Ruta normalizada de la petición actual.
	 *
	 * @return string
	 */
	public static function current_path(): string {
		return self::path( (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' ) ), PHP_URL_PATH ) );
	}

	/**
	 * IDs de producto a partir de IDs o SKU separados por comas.
	 *
	 * @param string $references IDs o SKU separados por comas.
	 * @return array
	 */
	public static function product_ids( string $references ): array {
		$ids = array();
		if ( ! Plugin::woo() ) {
			return $ids;
		}
		foreach ( self::split( $references ) as $item ) {
			$id = ctype_digit( $item ) && 'product' === get_post_type( (int) $item ) ? (int) $item : (int) wc_get_product_id_by_sku( $item );
			if ( $id && 'publish' === get_post_status( $id ) ) {
				$ids[] = $id;
			}
		}
		return array_values( array_unique( $ids ) );
	}

	/**
	 * Marca del producto: taxonomía nativa y, si no hay, el atributo configurado.
	 *
	 * @param \WC_Product $product Producto.
	 * @return string
	 */
	public static function brand( \WC_Product $product ): string {
		$id = self::either( $product->get_parent_id(), $product->get_id() );
		foreach ( array_filter( array_merge( array( 'product_brand' ), array_map( 'wc_attribute_taxonomy_name', Options::lines( 'brand_attributes' ) ) ) ) as $tax ) {
			if ( taxonomy_exists( $tax ) ) {
				$terms = get_the_terms( $id, $tax );
				if ( $terms && ! is_wp_error( $terms ) ) {
					return html_entity_decode( $terms[0]->name, ENT_QUOTES, 'UTF-8' );
				}
			}
		}
		return Options::on( 'brand_own' ) ? self::org_name() : '';
	}

	/**
	 * Nombre de la empresa.
	 *
	 * @return string
	 */
	public static function org_name(): string {
		return self::either( Options::t( 'org_name' ), html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ) );
	}

	/**
	 * Precio visible: el mismo criterio de impuestos que ve el cliente en la tienda.
	 *
	 * @param \WC_Product $product Producto.
	 * @return string
	 */
	public static function price( \WC_Product $product ): string {
		return '' === $product->get_price() ? '' : wc_format_decimal( wc_get_price_to_display( $product ), wc_get_price_decimals() );
	}

	/**
	 * Disponibilidad según schema.org.
	 *
	 * @param \WC_Product $product Producto.
	 * @return string
	 */
	public static function availability( \WC_Product $product ): string {
		$id = self::either( $product->get_parent_id(), $product->get_id() );
		if ( in_array( self::meta( 'post', $id, 'life' ), array( 'discontinued', 'gone' ), true ) ) {
			return 'Discontinued';
		}
		return match ( $product->get_stock_status() ) {
			'instock'     => 'InStock',
			'onbackorder' => 'BackOrder',
			default       => 'OutOfStock',
		};
	}

	/**
	 * Nombre completo de una tabla propia.
	 *
	 * @param string $name Nombre.
	 * @return string
	 */
	public static function table( string $name ): string {
		global $wpdb;
		return $wpdb->prefix . 'espx_' . $name;
	}

	/**
	 * Tipos de contenido y taxonomías que gestiona el plugin.
	 *
	 * @return array
	 */
	public static function post_types(): array {
		$types = array_diff( get_post_types( array( 'public' => true ) ), array( 'attachment', 'elementor_library', 'e-landing-page', 'e-floating-buttons' ) );
		return (array) apply_filters( 'espx_seo_post_types', array_values( $types ) );
	}

	/**
	 * Taxonomías que gestiona el plugin.
	 *
	 * @return array
	 */
	public static function taxonomies(): array {
		$taxes = array_diff( get_taxonomies( array( 'public' => true ) ), array( 'post_format', 'product_shipping_class', 'language', 'post_translations' ) );
		return (array) apply_filters( 'espx_seo_taxonomies', array_values( $taxes ) );
	}

	/**
	 * Imprime JSON-LD de forma segura dentro de <script>.
	 *
	 * @param array $data Datos.
	 */
	public static function jsonld( array $data ): void {
		echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP ) . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- Los atributos ya están escapados.
	}

	/**
	 * Quita claves vacías de forma recursiva (conserva 0 y false).
	 *
	 * @param array $data Datos.
	 * @return array
	 */
	public static function clean( array $data ): array {
		foreach ( $data as $key => $value ) {
			if ( is_array( $value ) ) {
				$value        = self::clean( $value );
				$data[ $key ] = $value;
			}
			if ( '' === $value || null === $value || array() === $value ) {
				unset( $data[ $key ] );
			}
		}
		return $data;
	}
}
