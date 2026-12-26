<?php
/**
 * Plugin Name:       Espx SEO
 * Plugin URI:        https://espagnexport.com/
 * Description:       Complete SEO setup for WordPress and WooCommerce: metadata, indexing, facets, structured data, catalog, AI-quotable content, audit and a 90-day roadmap.
 * Version:           1.5.0
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Author:            EspagnExport
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       espx-seo
 * Domain Path:       /languages
 * Update URI:        https://github.com/espagnexport/espx-seo
 *
 * @package EspxSeo
 */

defined( 'ABSPATH' ) || exit;

define( 'ESPX_SEO_VERSION', '1.5.0' );
define( 'ESPX_SEO_FILE', __FILE__ );
define( 'ESPX_SEO_DIR', plugin_dir_path( __FILE__ ) );
define( 'ESPX_SEO_URL', plugin_dir_url( __FILE__ ) );

/**
 * Carga las clases del plugin según la convención de WordPress:
 * Espx\SEO\Modules\Facet_Sitemap está en includes/modules/class-facet-sitemap.php.
 */
spl_autoload_register(
	static function ( string $class_name ): void {
		if ( 0 !== strpos( $class_name, 'Espx\\SEO\\' ) ) {
			return;
		}
		$parts = explode( '\\', strtolower( str_replace( '_', '-', substr( $class_name, 9 ) ) ) );
		$name  = array_pop( $parts );
		$file  = ESPX_SEO_DIR . 'includes/' . implode( '/', array_merge( $parts, array( 'class-' . $name . '.php' ) ) );
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

register_activation_hook( __FILE__, array( Espx\SEO\Installer::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( Espx\SEO\Installer::class, 'deactivate' ) );

// Compatibilidad declarada con HPOS (tablas de pedidos personalizadas).
add_action(
	'before_woocommerce_init',
	static function (): void {
		if ( class_exists( Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);

// Antes de este momento WordPress todavía no permite cargar traducciones.
add_action( 'after_setup_theme', array( Espx\SEO\Plugin::class, 'boot' ), 1 );
