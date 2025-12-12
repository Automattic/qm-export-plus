<?php
/**
 * Query offset data provider.
 *
 * @package QM_Export_Plus
 */

defined( 'ABSPATH' ) || exit;

/**
 * Provides query offset timing data without replacing QM's output.
 */
class QMX_Data_Query_Offsets {

	/**
	 * Request start time.
	 *
	 * @var float
	 */
	protected $request_start;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->request_start = $_SERVER['REQUEST_TIME_FLOAT'] ?? microtime( true );
	}

	/**
	 * Get all query offsets indexed by sequence number.
	 *
	 * @return array<int, float> Offsets in seconds keyed by 1-based index.
	 */
	public function get_offsets() {
		global $wpdb;

		$offsets = array();

		if ( empty( $wpdb->queries ) ) {
			return $offsets;
		}

		$index = 1;
		foreach ( $wpdb->queries as $query ) {
			// Standard WP format: [0] = sql, [1] = elapsed, [2] = stack, [3] = time_start.
			if ( isset( $query[3] ) ) {
				$time_start        = (float) $query[3];
				$offsets[ $index ] = $time_start - $this->request_start;
			} else {
				$offsets[ $index ] = 0.0;
			}
			$index++;
		}

		return $offsets;
	}
}
