<?php
/**
 * Plugin Name:       Espx SEO
 * Plugin URI:        https://espagnexport.com/
 * Description:       Configuración SEO integral para WordPress y WooCommerce: metadatos, indexación, facetas, datos estructurados, catálogo, contenido citable por IA, auditoría y hoja de ruta de 90 días.
 * Version:           1.2.0
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Author:            EspagnExport
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       espx-seo
 * Domain Path:       /languages
 *
 * @package EspxSeo
 */

defined( 'ABSPATH' ) || exit;

define( 'ESPX_SEO_VERSION', '1.2.0' );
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

add_action( 'plugins_loaded', array( Espx\SEO\Plugin::class, 'boot' ), 5 );
