<?php
/**
 * Al desinstalar solo se borran los datos si se ha pedido expresamente en Herramientas.
 *
 * @package EspxSeo
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$espx_options = (array) get_option( 'espx_seo', array() );
if ( empty( $espx_options['delete_data'] ) ) {
	return;
}

global $wpdb;
foreach ( array( 'redirects', 'notfound', 'searches', 'visits', 'audit' ) as $espx_table ) {
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'espx_' . $espx_table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
}
foreach ( array( $wpdb->postmeta, $wpdb->termmeta, $wpdb->usermeta ) as $espx_table ) {
	$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE meta_key LIKE %s', $espx_table, $wpdb->esc_like( '_espx_' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
}
foreach ( array( 'espx_seo', 'espx_seo_db', 'espx_seo_flush', 'espx_seo_audit', 'espx_seo_roadmap', 'espx_seo_checklist', 'espx_seo_facts', 'espx_seo_vitals', 'espx_seo_access', 'espx_seo_bot_ips', 'espx_seo_indexnow', 'espx_seo_indexnow_queue', 'espx_seo_ai_usage' ) as $espx_option ) {
	delete_option( $espx_option );
}
wp_clear_scheduled_hook( 'espx_seo_indexnow_send' );
delete_site_transient( 'espx_seo_release' );
foreach ( array( '_transient_espx_', '_transient_timeout_espx_' ) as $espx_prefix ) {
	$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE option_name LIKE %s', $wpdb->options, $wpdb->esc_like( $espx_prefix ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No hay función de WordPress para esta consulta.
}
