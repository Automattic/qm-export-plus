<?php
/**
 * Object Cache Stats output panel.
 *
 * @package QM_Export_Plus
 */

defined( 'ABSPATH' ) || exit;

/**
 * Output class for object cache stats panel.
 */
class QMX_Output_Html_Object_Cache_Stats extends QM_Output_Html {

	/**
	 * Constructor.
	 *
	 * @param QM_Collector $collector The collector instance.
	 */
	public function __construct( QM_Collector $collector ) {
		parent::__construct( $collector );
		add_filter( 'qm/output/menus', array( $this, 'admin_menu' ), 105 );
	}

	/**
	 * Get the output name.
	 *
	 * @return string
	 */
	public function name() {
		return __( 'Cache Backend Stats', 'qm-export-plus' );
	}

	/**
	 * Output the panel content.
	 *
	 * @return void
	 */
	public function output() {
		$data = $this->collector->get_data();

		$this->before_non_tabular_output();

		echo '<div class="qm-boxed">';

		// Summary stats.
		echo '<section>';
		echo '<h3>' . esc_html__( 'Cache Summary', 'qm-export-plus' ) . '</h3>';

		echo '<table class="qm-data-table">';
		echo '<tbody>';

		// External object cache status.
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'External Object Cache', 'qm-export-plus' ) . '</th>';
		echo '<td>';
		if ( $data['has_object_cache'] ) {
			echo '<span class="qm-true">' . esc_html__( 'Yes', 'qm-export-plus' ) . '</span>';
		} else {
			echo '<span class="qm-false">' . esc_html__( 'No', 'qm-export-plus' ) . '</span>';
		}
		echo '</td>';
		echo '</tr>';

		// Hit/Miss stats.
		$total = $data['cache_hits'] + $data['cache_misses'];
		$hit_rate = $total > 0 ? round( ( $data['cache_hits'] / $total ) * 100, 1 ) : 0;

		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Cache Hits', 'qm-export-plus' ) . '</th>';
		echo '<td>' . esc_html( number_format_i18n( $data['cache_hits'] ) ) . '</td>';
		echo '</tr>';

		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Cache Misses', 'qm-export-plus' ) . '</th>';
		echo '<td>' . esc_html( number_format_i18n( $data['cache_misses'] ) ) . '</td>';
		echo '</tr>';

		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Hit Rate', 'qm-export-plus' ) . '</th>';
		echo '<td>';
		if ( $hit_rate >= 90 ) {
			echo '<span class="qm-true">' . esc_html( $hit_rate . '%' ) . '</span>';
		} elseif ( $hit_rate >= 70 ) {
			echo '<span class="qm-warn">' . esc_html( $hit_rate . '%' ) . '</span>';
		} else {
			echo '<span class="qm-false">' . esc_html( $hit_rate . '%' ) . '</span>';
		}
		echo '</td>';
		echo '</tr>';

		echo '</tbody>';
		echo '</table>';
		echo '</section>';

		// Backend stats output (if available).
		// Call stats() directly like Debug Bar does - the object cache is trusted admin-installed code.
		if ( $data['has_stats_method'] ) {
			global $wp_object_cache;
			echo '<section>';
			echo '<h3>' . esc_html__( 'Backend Statistics', 'qm-export-plus' ) . '</h3>';
			echo '<div class="qm-cache-stats-output">';
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Trusted object cache output.
			$wp_object_cache->stats();
			echo '</div>';
			echo '</section>';
		} else {
			echo '<section>';
			echo '<p class="qm-info">';
			echo esc_html__( 'The current object cache backend does not provide a stats() method. Detailed backend statistics are not available.', 'qm-export-plus' );
			echo '</p>';
			echo '<p class="qm-info">';
			echo esc_html__( 'Cache backends that typically support detailed stats include: Redis Object Cache, Object Cache Pro, and W3 Total Cache.', 'qm-export-plus' );
			echo '</p>';
			echo '</section>';
		}

		echo '</div>';

		$this->after_non_tabular_output();
	}

	/**
	 * Add to admin bar menu.
	 *
	 * @param array $menu Menu items.
	 * @return array Modified menu items.
	 */
	public function admin_menu( array $menu ) {
		$data = $this->collector->get_data();

		// Only show in menu if there's useful data.
		if ( ! $data['has_object_cache'] && ! $data['has_stats_method'] ) {
			return $menu;
		}

		$menu[ $this->collector->id() ] = $this->menu(
			array(
				'title' => esc_html__( 'Cache Backend Stats', 'qm-export-plus' ),
			)
		);

		return $menu;
	}
}