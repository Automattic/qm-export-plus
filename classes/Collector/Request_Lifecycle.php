<?php
/**
 * Request Lifecycle collector - tracks timing of major WordPress hooks.
 *
 * @package QM_Export_Plus
 */

defined( 'ABSPATH' ) || exit;

/**
 * Collector for request lifecycle timing.
 * Tracks when major WordPress hooks fire relative to request start.
 */
class QMX_Collector_Request_Lifecycle extends QM_Collector {

	/**
	 * Collector ID.
	 *
	 * @var string
	 */
	public $id = 'request_lifecycle';

	/**
	 * Hook timestamps.
	 *
	 * @var array<string, float>
	 */
	private $timestamps = array();

	/**
	 * Request start time.
	 *
	 * @var float
	 */
	private $request_start;

	/**
	 * Major lifecycle hooks to track (in approximate execution order).
	 *
	 * @var array<string>
	 */
	private static $lifecycle_hooks = array(
		// Bootstrap (may be missed if collector loads late).
		'muplugins_loaded',
		'plugins_loaded',
		'setup_theme',
		'after_setup_theme',
		'init',
		'wp_loaded',
		// Request processing.
		'parse_request',
		'send_headers',
		'wp',
		'template_redirect',
		// Rendering.
		'wp_head',
		'wp_footer',
		// Shutdown.
		'shutdown',
		// WooCommerce (if active).
		'woocommerce_init',
		'woocommerce_loaded',
	);

	/**
	 * Constructor - set up hooks.
	 */
	public function __construct() {
		parent::__construct();

		$this->request_start = $_SERVER['REQUEST_TIME_FLOAT'] ?? microtime( true );

		// Hook into each lifecycle hook at the earliest possible priority.
		foreach ( self::$lifecycle_hooks as $hook ) {
			add_action( $hook, array( $this, 'record_hook' ), PHP_INT_MIN );
		}
	}

	/**
	 * Get the collector name.
	 *
	 * @return string
	 */
	public function name() {
		return __( 'Request Lifecycle', 'qm-export-plus' );
	}

	/**
	 * Record when a hook fires.
	 *
	 * @return void
	 */
	public function record_hook() {
		$hook = current_filter();

		// Only record first occurrence.
		if ( ! isset( $this->timestamps[ $hook ] ) ) {
			$this->timestamps[ $hook ] = microtime( true );
		}
	}

	/**
	 * Process and collect the data.
	 *
	 * @return void
	 */
	public function process() {
		$timestamps    = $this->timestamps;
		$request_start = $this->request_start;

		$this->data['request_start'] = $request_start;
		$this->data['timestamps']    = $timestamps;

		if ( empty( $timestamps ) ) {
			$this->data['timeline'] = array();
			return;
		}

		// Sort by timestamp to get actual execution order.
		asort( $timestamps );

		$previous_time = $request_start;
		$previous_hook = 'request_start';
		$timeline      = array();

		foreach ( $timestamps as $hook => $timestamp ) {
			$offset   = $timestamp - $request_start;
			$duration = $timestamp - $previous_time;

			$timeline[] = array(
				'hook'          => $hook,
				'offset'        => $offset,
				'offset_ms'     => round( $offset * 1000, 2 ),
				'gap_from_prev' => $duration,
				'gap_ms'        => round( $duration * 1000, 2 ),
				'previous_hook' => $previous_hook,
			);

			$previous_time = $timestamp;
			$previous_hook = $hook;
		}

		$this->data['timeline'] = $timeline;

		// Add final entry for total request time (estimated at process time).
		$process_time                = microtime( true );
		$this->data['total_time']    = $process_time - $request_start;
		$this->data['total_time_ms'] = round( $this->data['total_time'] * 1000, 2 );

		// Calculate time after last tracked hook.
		$last_timestamp                        = end( $timestamps );
		$this->data['time_after_last_hook']    = $process_time - $last_timestamp;
		$this->data['time_after_last_hook_ms'] = round( $this->data['time_after_last_hook'] * 1000, 2 );
	}
}
