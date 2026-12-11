<?php
/**
 * Remove as configurações ao excluir o plugin.
 * As perguntas e schemas dos posts (meta _dwps_schema) são mantidos de propósito,
 * para não se perderem numa reinstalação.
 *
 * @package DW_Post_Schema
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'dwps_settings' );
