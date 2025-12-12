<?php
/**
 * Plugin Name: QM Export Plus
 * Description: Extends Query Monitor with export capabilities and additional debugging panels.
 * Version: 1.0.0
 * Author: Automattic
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package QM_Export_Plus
 */

defined( 'ABSPATH' ) || exit;

define( 'QM_EXPORT_PLUS_VERSION', '1.0.0' );
define( 'QM_EXPORT_PLUS_DIR', plugin_dir_path( __FILE__ ) );
define( 'QM_EXPORT_PLUS_URL', plugin_dir_url( __FILE__ ) );

/**
 * Register custom collectors.
 * Only runs when QM fires this filter.
 *
 * @param array        $collectors Existing collectors.
 * @param QueryMonitor $qm         Query Monitor instance.
 * @return array Modified collectors.
 */
function qmx_register_collectors( array $collectors, QueryMonitor $qm ) {
	require_once QM_EXPORT_PLUS_DIR . 'classes/Collector/Object_Cache_Stats.php';
	$collectors['object_cache_stats'] = new QMX_Collector_Object_Cache_Stats();

	require_once QM_EXPORT_PLUS_DIR . 'classes/Collector/Request_Lifecycle.php';
	$collectors['request_lifecycle'] = new QMX_Collector_Request_Lifecycle();

	return $collectors;
}

add_filter( 'qm/collectors', 'qmx_register_collectors', 20, 2 );

/**
 * Register custom output handlers.
 * Only runs when QM fires this filter.
 *
 * @param array         $output     Existing output handlers.
 * @param QM_Collectors $collectors Collectors instance.
 * @return array Modified output handlers.
 */
function qmx_register_output( array $output, QM_Collectors $collectors ) {
	// Cache Backend Stats output - captures raw stats() output from the backend.
	$cache_stats_collector = QM_Collectors::get( 'object_cache_stats' );
	if ( $cache_stats_collector ) {
		require_once QM_EXPORT_PLUS_DIR . 'classes/Output/Html/Object_Cache_Stats.php';
		$output['object_cache_stats'] = new QMX_Output_Html_Object_Cache_Stats( $cache_stats_collector );
	}

	// Request Lifecycle output - shows timing of major WordPress hooks.
	$lifecycle_collector = QM_Collectors::get( 'request_lifecycle' );
	if ( $lifecycle_collector ) {
		require_once QM_EXPORT_PLUS_DIR . 'classes/Output/Html/Request_Lifecycle.php';
		$output['request_lifecycle'] = new QMX_Output_Html_Request_Lifecycle( $lifecycle_collector );
	}

	return $output;
}

add_filter( 'qm/outputter/html', 'qmx_register_output', 120, 2 );

/**
 * Enqueue plugin assets.
 * Only runs when QM fires this action.
 */
function qmx_enqueue_assets() {
	wp_enqueue_style(
		'qm-export-plus',
		QM_EXPORT_PLUS_URL . 'assets/qm-export-plus.css',
		array( 'query-monitor' ),
		QM_EXPORT_PLUS_VERSION
	);

	wp_enqueue_script(
		'qm-export-plus',
		QM_EXPORT_PLUS_URL . 'assets/qm-export-plus.js',
		array( 'query-monitor' ),
		QM_EXPORT_PLUS_VERSION,
		true
	);

	// Get query offset data for JS injection.
	require_once QM_EXPORT_PLUS_DIR . 'classes/Data/Query_Offsets.php';
	$offsets_provider = new QMX_Data_Query_Offsets();

	// Localize script with metadata for exports and query offsets.
	global $wp_version;
	wp_localize_script(
		'qm-export-plus',
		'qmxData',
		array(
			'wpVersion'    => $wp_version,
			'phpVersion'   => PHP_VERSION,
			'pageUrl'      => isset( $_SERVER['REQUEST_URI'] ) ? esc_url( home_url( $_SERVER['REQUEST_URI'] ) ) : '',
			'queryOffsets' => $offsets_provider->get_offsets(),
			'i18n'         => array(
				'exportJson' => __( 'Export JSON', 'qm-export-plus' ),
				'exportHtml' => __( 'Export HTML', 'qm-export-plus' ),
				'offset'     => __( 'Offset', 'qm-export-plus' ),
			),
		)
	);
}

add_action( 'qm/output/enqueued-assets', 'qmx_enqueue_assets' );
