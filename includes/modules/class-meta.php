<?php
/**
 * Título, descripción, robots, canonical y etiquetas sociales.
 *
 * @package EspxSeo
 */

namespace Espx\SEO\Modules;

use Espx\SEO\Options;
use Espx\SEO\Plugin;
use Espx\SEO\Support;

defined( 'ABSPATH' ) || exit;

/** Título, descripción, robots, canonical y etiquetas sociales. */
final class Meta {

	/**
	 * Título y descripción ya resueltos.
	 *
	 * @var array|null
	 */
	private static ?array $memo = null;

	/**
	 * Conecta el módulo con WordPress.
	 */
	public static function register(): void {
		add_filter( 'pre_get_document_title', array( self::class, 'filter_title' ), 20 );
		add_filter( 'wp_robots', array( self::class, 'robots' ), 99 );
		remove_action( 'wp_head', 'rel_canonical' );
		add_action( 'wp_head', array( self::class, 'head' ), 1 );
		add_action( 'template_redirect', array( self::class, 'attachments' ), 2 );
	}

	/**
	 * Título y descripción de la petición actual, ya resueltos.
	 *
	 * @return array
	 */
	public static function current(): array {
		if ( null !== self::$memo ) {
			return self::$memo;
		}
		$title = '';
		$desc  = '';
		$facet = Facets::matched();
		if ( $facet ) {
			$title = $facet['title'] ? $facet['title'] : trim( $facet['h1'] . ' ' . Options::get( 'sep' ) . ' ' . get_bloginfo( 'name' ) );
			$desc  = $facet['desc'] ? $facet['desc'] : Support::cut( Support::plain( $facet['intro'] ), 155 );
		} elseif ( is_search() ) {
			/* translators: %s: texto buscado */
			$title = sprintf( __( 'Resultados para «%s»', 'espx-seo' ), get_search_query( false ) ) . ' ' . Options::get( 'sep' ) . ' ' . get_bloginfo( 'name' );
		} elseif ( ! is_404() ) {
			list( $title, $desc ) = self::for_object( Support::current(), is_front_page() );
		}

		if ( '' !== $title && ! is_404() && Support::page_number() > 1 ) {
			/* translators: %d: número de página */
			$title .= ' ' . Options::get( 'sep' ) . ' ' . sprintf( __( 'Página %d', 'espx-seo' ), Support::page_number() );
			$desc   = '';
		}
		self::$memo = array(
			'title' => (string) apply_filters( 'espx_seo_title', $title ),
			'desc'  => (string) apply_filters( 'espx_seo_description', $desc ),
		);
		return self::$memo;
	}

	/**
	 * Título y descripción de cualquier objeto. Lo usan también la auditoría y el editor masivo.
	 * Orden: campaña vigente, texto manual, plantilla.
	 *
	 * @param array $target Objeto o destino.
	 * @param bool  $front  Si es la portada.
	 * @return array
	 */
	public static function for_object( array $target, bool $front = false ): array {
		list( $kind, $id ) = $target;
		$title             = '';
		$desc              = '';

		if ( $id && 'user' !== $kind ) {
			$campaign = self::campaign( $kind, $id );
			$title    = $campaign['title'] ?? '';
			$desc     = $campaign['desc'] ?? '';
			$title    = $title ? $title : (string) Support::meta( $kind, $id, 'title' );
			$desc     = $desc ? $desc : (string) Support::meta( $kind, $id, 'desc' );
			$title    = '' !== $title ? Templates::render( $title, $target ) : '';
			$desc     = '' !== $desc ? Templates::render( $desc, $target ) : '';
		}
		if ( '' !== $title && '' !== $desc ) {
			return array( $title, $desc );
		}

		if ( $front ) {
			$tt = Options::t( 'home_title' );
			$td = Options::t( 'home_desc' );
		} else {
			$type = 'post' === $kind ? (string) get_post_type( $id ) : ( 'term' === $kind ? (string) ( get_term( $id )->taxonomy ?? '' ) : '' );
			$slot = 'term' === $kind ? ( 'product_cat' === $type ? 'product_cat' : 'tax' ) : ( in_array( $type, array( 'product', 'page', 'post' ), true ) ? $type : 'post' );
			$tt   = Options::t( 'title_' . $slot );
			$td   = Options::t( 'desc_' . $slot );
		}
		if ( $id || $front ) {
			$title = $title ? $title : Templates::title( $tt, $target );
			$desc  = $desc ? $desc : Support::cut( Templates::render( $td, $target ), 160 );
		}
		if ( $front && '' === $desc && $id ) {
			$desc = Templates::render( '%excerpt%', $target );
		}
		return array( $title, $desc );
	}

	/**
	 * Fila de campaña vigente hoy, si la hay. Admite rangos que cruzan el fin de año.
	 *
	 * @param string $kind Clase de objeto o de visita.
	 * @param int    $id   Identificador.
	 * @return array
	 */
	private static function campaign( string $kind, int $id ): array {
		$today = (int) wp_date( 'nd' );
		foreach ( (array) Support::meta( $kind, $id, 'campaign' ) as $row ) {
			if ( ! is_array( $row ) || ! preg_match( '/^(\d{1,2})[-\/](\d{1,2})$/', $row['from'], $a ) || ! preg_match( '/^(\d{1,2})[-\/](\d{1,2})$/', $row['to'], $b ) ) {
				continue;
			}
			$from = (int) $a[2] * 100 + (int) $a[1];
			$to   = (int) $b[2] * 100 + (int) $b[1];
			if ( $from <= $to ? ( $today >= $from && $today <= $to ) : ( $today >= $from || $today <= $to ) ) {
				return $row;
			}
		}
		return array();
	}

	/**
	 * Sustituye el título del documento.
	 *
	 * @param string $title Título.
	 * @return string
	 */
	public static function filter_title( string $title ): string {
		$own = self::current()['title'];
		return '' !== $own ? esc_html( $own ) : $title;
	}

	/**
	 * Motivo por el que la petición actual no debe indexarse, o cadena vacía.
	 *
	 * @return string
	 */
	public static function noindex_reason(): string {
		list( $kind, $id ) = Support::current();

		if ( Facets::is_filtered() ) {
			return 'noindex' === Options::get( 'facet_policy' ) ? 'facet' : '';
		}
		if ( is_search() || is_404() ) {
			return 'search';
		}
		if ( Options::on( 'noindex_paged' ) && is_paged() ) {
			return 'paged';
		}
		if ( $id && 'user' !== $kind ) {
			$choice = Support::meta( $kind, $id, 'robots' );
			if ( $choice ) {
				return 'noindex' === $choice ? 'manual' : '';
			}
		}
		if ( 'post' === $kind && in_array( $id, array_map( 'intval', (array) Options::get( 'noindex_pages' ) ), true ) ) {
			return 'page';
		}
		if ( 'term' === $kind ) {
			return self::term_noindex( get_queried_object() );
		}
		if ( is_date() && Options::on( 'noindex_date' ) ) {
			return 'date';
		}
		return is_author() && Options::on( 'noindex_author' ) ? 'author' : '';
	}

	/**
	 * Motivo por el que una categoría o etiqueta no se indexa.
	 *
	 * @param mixed $term Categoría o etiqueta.
	 * @return string
	 */
	public static function term_noindex( mixed $term ): string {
		if ( ! $term instanceof \WP_Term ) {
			return '';
		}
		$choice = Support::meta( 'term', $term->term_id, 'robots' );
		if ( $choice ) {
			return 'noindex' === $choice ? 'manual' : '';
		}
		if ( ( 'post_tag' === $term->taxonomy && Options::on( 'noindex_tag' ) ) || ( 'product_tag' === $term->taxonomy && Options::on( 'noindex_product_tag' ) ) ) {
			return 'tag';
		}
		$count = (int) $term->count;
		if ( $count < (int) Options::get( 'min_products' ) && is_taxonomy_hierarchical( $term->taxonomy ) ) {
			// Una categoría madre puede no tener elementos propios y sí en sus hijas.
			foreach ( (array) get_term_children( $term->term_id, $term->taxonomy ) as $child ) {
				$count += (int) ( get_term( $child )->count ?? 0 );
			}
		}
		return $count < (int) Options::get( 'min_products' ) ? 'empty' : '';
	}

	/**
	 * Ajusta la etiqueta robots.
	 *
	 * @param array $robots Directivas de la etiqueta robots.
	 * @return array
	 */
	public static function robots( array $robots ): array {
		$reason = self::noindex_reason();
		if ( '' !== $reason ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
			unset( $robots['index'], $robots['nofollow'], $robots['max-image-preview'] );
			return $robots;
		}
		if ( empty( $robots['noindex'] ) ) {
			$robots['max-image-preview'] = 'large';
			$robots['max-snippet']       = '-1';
			$robots['max-video-preview'] = '-1';
		}
		return $robots;
	}

	/**
	 * Canonical construido desde cero: los parámetros de seguimiento nunca se cuelan.
	 *
	 * @return string
	 */
	public static function canonical(): string {
		if ( is_404() || is_search() ) {
			return '';
		}
		$url               = '';
		$facet             = Facets::matched();
		list( $kind, $id ) = Support::current();

		if ( $facet ) {
			$url = $facet['url'];
		} elseif ( Facets::is_filtered() && 'canonical' !== Options::get( 'facet_policy' ) ) {
			return ''; // Lleva noindex: no se mezclan señales.
		} else {
			$custom = $id && 'user' !== $kind ? (string) Support::meta( $kind, $id, 'canonical' ) : '';
			if ( $custom ) {
				return $custom;
			}
			if ( is_front_page() ) {
				$url = home_url( '/' );
			} elseif ( is_singular() ) {
				$url = (string) wp_get_canonical_url( $id );
				return (string) apply_filters( 'espx_seo_canonical', $url );
			} elseif ( 'post' === $kind && $id ) {
				$url = (string) get_permalink( $id );
			} elseif ( 'term' === $kind ) {
				$link = get_term_link( $id );
				$url  = is_wp_error( $link ) ? '' : $link;
			} elseif ( is_author() ) {
				$url = get_author_posts_url( $id );
			} elseif ( is_post_type_archive() ) {
				$url = (string) get_post_type_archive_link( (string) ( is_array( get_query_var( 'post_type' ) ) ? current( get_query_var( 'post_type' ) ) : get_query_var( 'post_type' ) ) );
			} elseif ( is_day() ) {
				$url = get_day_link( get_query_var( 'year' ), get_query_var( 'monthnum' ), get_query_var( 'day' ) );
			} elseif ( is_month() ) {
				$url = get_month_link( get_query_var( 'year' ), get_query_var( 'monthnum' ) );
			} elseif ( is_year() ) {
				$url = get_year_link( get_query_var( 'year' ) );
			}
		}
		if ( '' !== $url && is_paged() && ! Facets::is_filtered() ) {
			$url = self::paged_url( $url, Support::page_number() );
		}
		return (string) apply_filters( 'espx_seo_canonical', $url );
	}

	/**
	 * Añade el número de página a una URL.
	 *
	 * @param string $url  Dirección de la página.
	 * @param int    $page Página.
	 * @return string
	 */
	private static function paged_url( string $url, int $page ): string {
		global $wp_rewrite;
		if ( $page < 2 ) {
			return $url;
		}
		if ( ! $wp_rewrite->using_permalinks() ) {
			return add_query_arg( 'paged', $page, $url );
		}
		$parts = explode( '?', $url, 2 );
		return user_trailingslashit( trailingslashit( $parts[0] ) . $wp_rewrite->pagination_base . '/' . $page, 'paged' ) . ( isset( $parts[1] ) ? '?' . $parts[1] : '' );
	}

	/**
	 * Emite la descripción, el canonical y las etiquetas sociales.
	 */
	public static function head(): void {
		$meta      = self::current();
		$canonical = self::canonical();
		echo "\n<!-- Espx SEO " . esc_html( ESPX_SEO_VERSION ) . " -->\n";
		if ( '' !== $meta['desc'] ) {
			printf( "<meta name=\"description\" content=\"%s\">\n", esc_attr( $meta['desc'] ) );
		}
		if ( '' !== $canonical ) {
			printf( "<link rel=\"canonical\" href=\"%s\">\n", esc_url( $canonical ) );
		}
		if ( is_front_page() ) {
			foreach ( array(
				'verify_google' => 'google-site-verification',
				'verify_bing'   => 'msvalidate.01',
			) as $key => $name ) {
				if ( Options::get( $key ) ) {
					printf( "<meta name=\"%s\" content=\"%s\">\n", esc_attr( $name ), esc_attr( Options::get( $key ) ) );
				}
			}
		}
		if ( Options::on( 'og' ) && ! is_404() && ! is_search() ) {
			self::social( $meta, $canonical );
		}
	}

	/**
	 * Emite las etiquetas para compartir.
	 *
	 * @param array  $meta      Título y descripción ya resueltos.
	 * @param string $canonical URL canónica.
	 */
	private static function social( array $meta, string $canonical ): void {
		list( $kind, $id ) = Support::current();
		$image             = $id && 'user' !== $kind ? (string) Support::meta( $kind, $id, 'og_image' ) : '';
		$width             = 0;
		$height            = 0;
		if ( ! $image ) {
			$thumb = 'post' === $kind ? (int) get_post_thumbnail_id( $id ) : ( 'term' === $kind ? (int) get_term_meta( $id, 'thumbnail_id', true ) : 0 );
			$src   = $thumb ? wp_get_attachment_image_src( $thumb, 'full' ) : false;
			if ( $src ) {
				list( $image, $width, $height ) = $src;
			}
		}
		$image = $image ? $image : (string) Options::get( 'og_image' );
		$type  = is_singular( 'post' ) ? 'article' : ( is_singular( 'product' ) ? 'product' : 'website' );
		$tags  = array(
			'og:locale'       => get_locale(),
			'og:type'         => $type,
			'og:site_name'    => Support::org_name(),
			'og:title'        => $meta['title'],
			'og:description'  => $meta['desc'],
			'og:url'          => $canonical,
			'og:image'        => $image,
			'og:image:width'  => $width ? $width : '',
			'og:image:height' => $height ? $height : '',
		);
		if ( 'product' === $type && Plugin::woo() ) {
			$product = wc_get_product( $id );
			$price   = $product ? Support::price( $product ) : '';
			if ( '' !== $price ) {
				$tags['product:price:amount']   = $price;
				$tags['product:price:currency'] = get_woocommerce_currency();
			}
		}
		if ( 'article' === $type ) {
			$tags['article:published_time'] = get_the_date( 'c', $id );
			$tags['article:modified_time']  = get_the_modified_date( 'c', $id );
		}
		foreach ( $tags as $property => $content ) {
			if ( '' !== (string) $content ) {
				printf( "<meta property=\"%s\" content=\"%s\">\n", esc_attr( $property ), esc_attr( (string) $content ) );
			}
		}
		printf( "<meta name=\"twitter:card\" content=\"%s\">\n", $image ? 'summary_large_image' : 'summary' );
	}

	/**
	 * Las páginas de adjunto no aportan nada: llevan a su contenido o al propio archivo.
	 */
	public static function attachments(): void {
		if ( ! is_attachment() || ! Options::on( 'attachment_redirect' ) ) {
			return;
		}
		$post   = get_queried_object();
		$target = $post->post_parent && 'publish' === get_post_status( $post->post_parent ) ? get_permalink( $post->post_parent ) : wp_get_attachment_url( $post->ID );
		if ( $target ) {
			wp_redirect( $target, 301, 'Espx SEO' ); // phpcs:ignore WordPress.Security.SafeRedirect -- Destino definido por un administrador.
			exit;
		}
	}
}
