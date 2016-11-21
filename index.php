<?php
/******************************************************************************************
 *
 * Plugin Name: WP Ultimate Exporter
 * Description: Backup tool to export all your WordPress data as CSV file. eCommerce data of WooCommerce, MarketPress, eCommerce, eShop, Custom Post and Custom field informations along with default WordPress modules. 
 * Version: 1.2
 * Author: smackcoders.com
 * Plugin URI: http://www.smackcoders.com
 * Author URI: http://www.smackcoders.com
 * 
 * WUE_LICENSE is a Tool for exporting CSV from the Wordpress
 * plugin developed by Smackcoders. Copyright (C) 2014 Smackcoders.
 *
 * WUE_LICENSE is free software; you can redistribute it and/or
 * modify it under the terms of the GNU Affero General Public License version 3
 * as published by the Free Software Foundation with the addition of the
 * following permission added to Section 15 as permitted in Section 7(a): FOR
 * ANY PART OF THE COVERED WORK IN WHICH THE COPYRIGHT IS OWNED BY
 * WUE_LICENSE, WUE_LICENSE DISCLAIMS THE WARRANTY OF NON
 * INFRINGEMENT OF THIRD PARTY RIGHTS.
 *
 * WUE_LICENSE is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY
 * or FITNESS FOR A PARTICULAR PURPOSE.  See the GNU Affero General Public
 * License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program; if not, see http://www.gnu.org/licenses or write
 * to the Free Software Foundation, Inc., 51 Franklin Street, Fifth Floor,
 * Boston, MA 02110-1301 USA.
 *
 * You can contact Smackcoders at email address info@smackcoders.com.
 *
 * The interactive user interfaces in original and modified versions
 * of this program must display Appropriate Legal Notices, as required under
 * Section 5 of the GNU Affero General Public License version 3.
 *
 * In accordance with Section 7(b) of the GNU Affero General Public License
 * version 3, these Appropriate Legal Notices must retain the display of the
 * WUE_LICENSE copyright notice. If the display of the logo is
 * not reasonably feasible for technical reasons, the Appropriate Legal
 * Notices must display the words
 * "Copyright Smackcoders. 2015. All rights reserved".
 *******************************************************************************************/
if ( ! defined( 'ABSPATH' ) ) {
        exit; // Exit if accessed directly
}

class SM_WP_Ultimate_Exporter{

	// @var plugin version

	public $version = '1.2';

	/**
	 * The single instance of the class.
	 *
	 * @var $_instance
	 * @since 1.2
	 */
	protected static $_instance = null;

	/**
	 * Main SM_WP_Ultimate_Exporter Instance.
	 *
	 * Ensures only one instance of SM_WP_Ultimate_Exporter is loaded or can be loaded.
	 *
	 * @since 1.2
	 * @static
	 * @see SmackUExporter()
	 * @return SM_WP_Ultimate_Exporter - Main instance.
	 */
	public static function instance() {
		if ( is_null( self::$_instance ) ) {
			self::$_instance = new self();
		}
		return self::$_instance;
	}

	private static function wue_define_constants() {
		define('WUE_SLUG', 'wp-ultimate-exporter');
	}

	public static function wue_plugin_actions() {
		if(is_user_logged_in() && is_admin()) {
			self::wue_define_constants();
			self::wue_includes();
			add_action( 'admin_menu' , array( __CLASS__, 'wue_admin_menu' ) ) ;
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'wue_admin_styles' ) );
		}
	}

	public static function wue_admin_menu(){
		$helperObj = new SmackWUExporterUI();
		add_menu_page( WUE_SLUG, 'WP Ultimate Exporter', 'manage_options', 'wp_ultimate_exporter' ,array( $helperObj, 'export_template' ), plugins_url(WUE_SLUG.'/images/wp_ultimate_exporter_icon.png') );
	}

	public static function wue_admin_styles() {
		wp_register_style('wue-style-css',plugins_url('css/style.css', __FILE__));
		wp_enqueue_style('wue-style-css');
		wp_register_style('wue-jquery-ui-css',plugins_url('css/jquery-ui.css', __FILE__));
		wp_enqueue_style('wue-jquery-ui-css');
		wp_register_script('wue-export-js',plugins_url('js/export.js', __FILE__));
		wp_enqueue_script('wue-export-js');
		wp_enqueue_script('jquery-ui-datepicker');
	}

	public static function wue_includes(){
		if ( is_admin() ) {
			include_once( 'includes/UltimateExportHelper.php' );
			include_once( 'includes/ExportLib.php' );
			include_once( 'includes/WUExporterUI.php' );
		}
	}

	public static function smue_export_submit(){
		if( current_user_can( 'administrator' ) && !wp_verify_nonce(sanitize_key($_POST['wp_ultimate_exporter']), 'wp_ultimate_exporter')) {
			$expObj      = new SmackUltimateExportHelper();
			$export_file = isset( $_POST['post_withdelimiter'] ) ? sanitize_text_field( $_POST['post_withdelimiter'] ) : '';
			if ( $export_file ) {
				$expObj->WPExpData( $_POST );
			}
		} else {
			die('Security Check: You does not have the sufficient permission! Please contact your admin.');
		}
		die;
	}
}

//new SM_WP_Ultimate_Exporter();
/**
 * Main instance of SM_WP_Ultimate_Exporter.
 *
 * Returns the main instance of SmackUExporter to prevent the need to use globals.
 *
 * @since  1.2
 * @return SM_WP_Ultimate_Exporter
 */
function SmackUExporter() {
	return SM_WP_Ultimate_Exporter::instance();
}
// Global for backwards compatibility.
$GLOBALS['wp_ultimate_exporter'] = SmackUExporter();

add_action('plugins_loaded', array('SM_WP_Ultimate_Exporter', 'wue_plugin_actions'));
add_action('wp_ajax_smue_export_file', array('SM_WP_Ultimate_Exporter', 'smue_export_submit'));
