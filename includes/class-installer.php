<?php
/**
 * Tablas propias, tareas programadas y actualización de esquema.
 *
 * @package EspxSeo
 */

namespace Espx\SEO;

defined( 'ABSPATH' ) || exit;

/** Tablas propias, tareas programadas y actualización de esquema. */
final class Installer {

	private const DB = '3';

	/**
	 * Crea las tablas y programa las tareas.
	 */
	public static function activate(): void {
		self::tables();
		if ( false === get_option( Options::KEY ) ) {
			add_option( Options::KEY, array(), '', true );
		}
		if ( ! wp_next_scheduled( 'espx_seo_weekly' ) ) {
			wp_schedule_event( time() + DAY_IN_SECONDS, 'weekly', 'espx_seo_weekly' );
		}
		update_option( 'espx_seo_flush', 1 );
	}

	/**
	 * Retira las tareas programadas y las reglas de URL.
	 */
	public static function deactivate(): void {
		wp_clear_scheduled_hook( 'espx_seo_weekly' );
		Modules\Indexnow::stop();
		flush_rewrite_rules( false );
	}

	/**
	 * Actualiza las tablas y las reglas de URL si hace falta.
	 */
	public static function maybe_upgrade(): void {
		if ( self::DB !== get_option( 'espx_seo_db' ) ) {
			self::tables();
			self::release_texts();
		}
		if ( get_option( 'espx_seo_flush' ) ) {
			add_action(
				'wp_loaded',
				static function (): void {
					flush_rewrite_rules( false );
					delete_option( 'espx_seo_flush' );
				}
			);
		}
	}

	/**
	 * Hasta la versión 1.2.0 los textos por defecto se guardaban en español. Si no se han modificado, pasan a seguir el idioma del sitio.
	 */
	private static function release_texts(): void {
		$saved = (array) get_option( Options::KEY, array() );
		$old   = array(
			'desc_product_cat' => 'Compra %term% online.[ Elige entre %count% productos][ de %brands%].[ %benefit%.]',
			'crumbs_home'      => 'Inicio',
		);
		$clean = array_diff_key( $saved, array_intersect_assoc( array_intersect_key( $saved, $old ), $old ) );
		if ( count( $clean ) < count( $saved ) ) {
			update_option( Options::KEY, $clean, true );
			Options::flush();
		}
	}

	/**
	 * Crea o actualiza las tablas propias.
	 */
	public static function tables(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();
		$p = $wpdb->prefix . 'espx_';
		dbDelta(
			"CREATE TABLE {$p}redirects (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  source varchar(191) NOT NULL,
  target text NOT NULL,
  code smallint(5) unsigned NOT NULL DEFAULT 301,
  origin varchar(20) NOT NULL DEFAULT 'manual',
  hits bigint(20) unsigned NOT NULL DEFAULT 0,
  last_hit datetime DEFAULT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY source (source)
) $c;
CREATE TABLE {$p}notfound (
  path varchar(191) NOT NULL,
  hits bigint(20) unsigned NOT NULL DEFAULT 1,
  referrer varchar(191) NOT NULL DEFAULT '',
  last_hit datetime NOT NULL,
  PRIMARY KEY  (path)
) $c;
CREATE TABLE {$p}searches (
  term varchar(100) NOT NULL,
  hits bigint(20) unsigned NOT NULL DEFAULT 1,
  results int(10) unsigned NOT NULL DEFAULT 0,
  last_hit datetime NOT NULL,
  PRIMARY KEY  (term)
) $c;
CREATE TABLE {$p}visits (
  day date NOT NULL,
  agent varchar(40) NOT NULL,
  kind varchar(12) NOT NULL,
  hits bigint(20) unsigned NOT NULL DEFAULT 1,
  verified bigint(20) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (day,agent)
) $c;
CREATE TABLE {$p}audit (
  otype varchar(32) NOT NULL,
  oid bigint(20) unsigned NOT NULL,
  label varchar(191) NOT NULL DEFAULT '',
  lang varchar(20) NOT NULL DEFAULT '',
  url_key char(32) NOT NULL DEFAULT '',
  title_key char(32) NOT NULL DEFAULT '',
  desc_key char(32) NOT NULL DEFAULT '',
  body_key char(32) NOT NULL DEFAULT '',
  kw varchar(100) NOT NULL DEFAULT '',
  issues text NOT NULL,
  links longtext NOT NULL,
  inlinks int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (otype,oid),
  KEY url_key (url_key),
  KEY title_key (title_key)
) $c;"
		);
		update_option( 'espx_seo_db', self::DB, true );
	}
}
