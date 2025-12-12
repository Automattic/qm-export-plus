<?php
/**
 * Object Cache Stats collector - captures backend stats() output.
 *
 * @package QM_Export_Plus
 */

defined( 'ABSPATH' ) || exit;

/**
 * Collector for object cache stats, delegating to the cache backend's stats() method.
 * This captures the raw output from the backend for display.
 */
class QMX_Collector_Object_Cache_Stats extends QM_Collector {

	/**
	 * Collector ID.
	 *
	 * @var string
	 */
	public $id = 'object_cache_stats';

	/**
	 * Get the collector name.
	 *
	 * @return string
	 */
	public function name() {
		return __( 'Cache Backend Stats', 'qm-export-plus' );
	}

	/**
	 * Process and collect the data.
	 *
	 * @return void
	 */
	public function process() {
		global $wp_object_cache;

		$this->data['has_object_cache'] = wp_using_ext_object_cache();
		$this->data['has_stats_method'] = false;
		$this->data['cache_hits']       = 0;
		$this->data['cache_misses']     = 0;

		if ( ! is_object( $wp_object_cache ) ) {
			return;
		}

		// Get basic hit/miss stats from object cache properties.
		if ( isset( $wp_object_cache->cache_hits ) ) {
			$this->data['cache_hits'] = (int) $wp_object_cache->cache_hits;
		}
		if ( isset( $wp_object_cache->cache_misses ) ) {
			$this->data['cache_misses'] = (int) $wp_object_cache->cache_misses;
		}

		// Check if stats() method exists.
		if ( method_exists( $wp_object_cache, 'stats' ) ) {
			$this->data['has_stats_method'] = true;
			// Note: stats() is called directly in the output class, not captured here.
			// This allows the backend's JavaScript (e.g., toggle functions) to work.
		}
	}
}