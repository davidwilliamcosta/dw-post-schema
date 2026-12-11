<?php
/**
 * Plugin Name:       DW Post Schema
 * Plugin URI:        https://github.com/davidwilliamcosta/dw-post-schema
 * Description:       Dados estruturados (BlogPosting e FAQPage) nos posts. Integra ao grafo do Rank Math e funciona sozinho quando ele não está ativo.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            David William da Costa
 * Author URI:        https://github.com/davidwilliamcosta/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       dw-post-schema
 */

defined( 'ABSPATH' ) || exit;

define( 'DWPS_VERSION', '1.0.0' );
define( 'DWPS_FILE', __FILE__ );
define( 'DWPS_DIR', plugin_dir_path( __FILE__ ) );
define( 'DWPS_URL', plugin_dir_url( __FILE__ ) );

require_once DWPS_DIR . 'includes/class-dwps-data.php';
require_once DWPS_DIR . 'includes/class-dwps-builder.php';
require_once DWPS_DIR . 'includes/class-dwps-output.php';
require_once DWPS_DIR . 'includes/class-dwps-metabox.php';
require_once DWPS_DIR . 'includes/class-dwps-settings.php';

add_action(
	'plugins_loaded',
	static function () {
		new DWPS_Output();

		if ( is_admin() ) {
			new DWPS_Metabox();
			new DWPS_Settings();
		}
	}
);
