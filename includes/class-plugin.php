<?php
/**
 * Arranque: carga cada módulo según su interruptor y el modo de compatibilidad.
 *
 * @package EspxSeo
 */

namespace Espx\SEO;

defined( 'ABSPATH' ) || exit;

/** Arranque: carga cada módulo según su interruptor y el modo de compatibilidad. */
final class Plugin {

	/**
	 * Carga los módulos.
	 */
	public static function boot(): void {
		Languages::register();
		add_action( 'init', array( Installer::class, 'maybe_upgrade' ), 5 );

		$head = ! self::conflict() || Options::on( 'force_head' );

		// Módulos que escriben en <head>, el sitemap o los datos estructurados: solo si no hay otro plugin SEO.
		if ( $head ) {
			Modules\Meta::register();
			Modules\Sitemap::register();
			Modules\Schema::register();
			Modules\Hreflang::register();
		}
		Modules\Facets::register();
		Modules\Robots::register();
		Modules\Breadcrumbs::register();
		Modules\Redirects::register();
		Modules\Images::register();
		Modules\Content::register();
		Modules\Blocks::register();
		Modules\Trust::register();
		Modules\Search::register();
		Modules\Performance::register();
		Modules\Bots::register();
		Modules\Indexnow::register();

		if ( class_exists( 'WooCommerce' ) || in_array( 'woocommerce/woocommerce.php', (array) get_option( 'active_plugins', array() ), true ) ) {
			Modules\Catalog::register();
			Modules\Feed::register();
		}

		Options::register_translations();
		Updater::register();
		Admin\Site_Editor::register();

		if ( is_admin() ) {
			Admin\Menu::register();
			Admin\Metabox::register();
			Admin\Audit::register();
			Admin\Access::register();
			Admin\Reader::register();
			Admin\Assistant::register();
			Admin\Tools::register();
			Admin\Bulk::register();
			Admin\Checklist::register();
		}
	}

	/**
	 * Nombre del plugin SEO que ya gestiona el <head>, o cadena vacía.
	 *
	 * @return string
	 */
	public static function conflict(): string {
		$found = '';
		if ( defined( 'WPSEO_VERSION' ) ) {
			$found = 'Yoast SEO';
		} elseif ( defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath', false ) ) {
			$found = 'Rank Math';
		} elseif ( defined( 'AIOSEO_VERSION' ) || defined( 'AIOSEO_PHP_VERSION_DIR' ) ) {
			$found = 'All in One SEO';
		} elseif ( defined( 'SEOPRESS_VERSION' ) ) {
			$found = 'SEOPress';
		} elseif ( defined( 'THE_SEO_FRAMEWORK_VERSION' ) ) {
			$found = 'The SEO Framework';
		} else {
			// Este plugin arranca pronto: algunos todavía no han definido su constante.
			$map    = array(
				'wordpress-seo/wp-seo.php'                 => 'Yoast SEO',
				'wordpress-seo-premium/wp-seo-premium.php' => 'Yoast SEO',
				'seo-by-rank-math/rank-math.php'           => 'Rank Math',
				'all-in-one-seo-pack/all_in_one_seo_pack.php' => 'All in One SEO',
				'wp-seopress/seopress.php'                 => 'SEOPress',
				'autodescription/autodescription.php'      => 'The SEO Framework',
			);
			$active = (array) get_option( 'active_plugins', array() );
			if ( is_multisite() ) {
				$active = array_merge( $active, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
			}
			foreach ( $map as $file => $name ) {
				if ( in_array( $file, $active, true ) ) {
					$found = $name;
					break;
				}
			}
		}
		return (string) apply_filters( 'espx_seo_conflict', $found );
	}

	/**
	 * Permiso necesario para gestionar el plugin.
	 *
	 * @return string
	 */
	public static function cap(): string {
		return (string) apply_filters( 'espx_seo_capability', 'manage_options' );
	}

	/**
	 * Indica si WooCommerce está disponible.
	 *
	 * @return bool
	 */
	public static function woo(): bool {
		return class_exists( 'WooCommerce' ) && function_exists( 'wc_get_product' );
	}
}
