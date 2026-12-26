<?php
/**
 * Proveedor de sitemap con las facetas estratégicas: /wp-sitemap-facetas-1.xml.
 *
 * @package EspxSeo
 */

namespace Espx\SEO\Modules;

defined( 'ABSPATH' ) || exit;

/** Proveedor de sitemap con las facetas estratégicas: /wp-sitemap-facetas-1.xml */
final class Facet_Sitemap extends \WP_Sitemaps_Provider {

	/**
	 * Define el nombre del proveedor.
	 */
	public function __construct() {
		$this->name        = 'facetas';
		$this->object_type = 'facetas';
	}

	/**
	 * URL de las facetas que entran en el sitemap.
	 *
	 * @param int    $page_num       Número de página del sitemap.
	 * @param string $object_subtype Subtipo, sin uso en este proveedor.
	 * @return array
	 */
	public function get_url_list( $page_num, $object_subtype = '' ) {
		return 1 === (int) $page_num ? array_map( static fn( $rule ) => array( 'loc' => $rule['url'] ), Facets::live() ) : array();
	}

	/**
	 * Número de páginas del sitemap de facetas.
	 *
	 * @param string $object_subtype Subtipo, sin uso en este proveedor.
	 * @return int
	 */
	public function get_max_num_pages( $object_subtype = '' ) {
		return Facets::live() ? 1 : 0;
	}
}
