<?php
/**
 * Request Lifecycle output panel.
 *
 * @package QM_Export_Plus
 */

defined( 'ABSPATH' ) || exit;

/**
 * Output class for request lifecycle timing panel.
 */
class QMX_Output_Html_Request_Lifecycle extends QM_Output_Html {

	/**
	 * Constructor.
	 *
	 * @param QM_Collector $collector The collector instance.
	 */
	public function __construct( QM_Collector $collector ) {
		parent::__construct( $collector );
		add_filter( 'qm/output/menus', array( $this, 'admin_menu' ), 55 );
	}

	/**
	 * Get the output name.
	 *
	 * @return string
	 */
	public function name() {
		return __( 'Request Lifecycle', 'qm-export-plus' );
	}

	/**
	 * Output the panel content.
	 *
	 * @return void
	 */
	public function output() {
		$data = $this->collector->get_data();

		$this->before_tabular_output();

		echo '<thead>';
		echo '<tr>';
		echo '<th scope="col">' . esc_html__( 'Hook', 'qm-export-plus' ) . '</th>';
		echo '<th scope="col" class="qm-num">' . esc_html__( 'Offset (ms)', 'qm-export-plus' ) . '</th>';
		echo '<th scope="col" class="qm-num">' . esc_html__( 'Gap (ms)', 'qm-export-plus' ) . '</th>';
		echo '<th scope="col" class="qm-num">' . esc_html__( '% of Total', 'qm-export-plus' ) . '</th>';
		echo '<th scope="col">' . esc_html__( 'Gap From', 'qm-export-plus' ) . '</th>';
		echo '</tr>';
		echo '</thead>';

		echo '<tbody>';

		if ( empty( $data['timeline'] ) ) {
			echo '<tr>';
			echo '<td colspan="5">';
			echo esc_html__( 'No lifecycle hooks were captured. The collector may have loaded after the tracked hooks fired.', 'qm-export-plus' );
			echo '</td>';
			echo '</tr>';
		} else {
			$total_time = $data['total_time_ms'] > 0 ? $data['total_time_ms'] : 1;

			foreach ( $data['timeline'] as $entry ) {
				$gap_class = '';
				if ( $entry['gap_ms'] > 500 ) {
					$gap_class = 'qm-warn';
				} elseif ( $entry['gap_ms'] > 100 ) {
					$gap_class = 'qm-expensive';
				}

				// Calculate gap as percentage of total request time.
				$gap_percent = ( $entry['gap_ms'] / $total_time ) * 100;

				echo '<tr>';
				echo '<td class="qm-ltr"><code>' . esc_html( $entry['hook'] ) . '</code></td>';
				echo '<td class="qm-num">' . esc_html( number_format( $entry['offset_ms'], 2 ) ) . '</td>';
				echo '<td class="qm-num ' . esc_attr( $gap_class ) . '">' . esc_html( number_format( $entry['gap_ms'], 2 ) ) . '</td>';
				echo '<td class="qm-num ' . esc_attr( $gap_class ) . '">' . esc_html( number_format( $gap_percent, 1 ) ) . '%</td>';
				echo '<td class="qm-ltr"><code>' . esc_html( $entry['previous_hook'] ) . '</code></td>';
				echo '</tr>';
			}

			// Add summary row for time after last hook.
			if ( isset( $data['time_after_last_hook_ms'] ) && $data['time_after_last_hook_ms'] > 0 ) {
				$gap_class = '';
				if ( $data['time_after_last_hook_ms'] > 500 ) {
					$gap_class = 'qm-warn';
				} elseif ( $data['time_after_last_hook_ms'] > 100 ) {
					$gap_class = 'qm-expensive';
				}

				$last_hook       = ! empty( $data['timeline'] ) ? end( $data['timeline'] )['hook'] : 'unknown';
				$after_percent   = ( $data['time_after_last_hook_ms'] / $total_time ) * 100;

				echo '<tr class="qm-info">';
				echo '<td class="qm-ltr"><em>' . esc_html__( '(after last hook)', 'qm-export-plus' ) . '</em></td>';
				echo '<td class="qm-num">' . esc_html( number_format( $data['total_time_ms'], 2 ) ) . '</td>';
				echo '<td class="qm-num ' . esc_attr( $gap_class ) . '">' . esc_html( number_format( $data['time_after_last_hook_ms'], 2 ) ) . '</td>';
				echo '<td class="qm-num ' . esc_attr( $gap_class ) . '">' . esc_html( number_format( $after_percent, 1 ) ) . '%</td>';
				echo '<td class="qm-ltr"><code>' . esc_html( $last_hook ) . '</code></td>';
				echo '</tr>';
			}
		}

		echo '</tbody>';

		// Footer with total.
		echo '<tfoot>';
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Total Request Time', 'qm-export-plus' ) . '</th>';
		echo '<td class="qm-num" colspan="4">';
		if ( isset( $data['total_time_ms'] ) ) {
			echo '<strong>' . esc_html( number_format( $data['total_time_ms'], 2 ) ) . ' ms</strong>';
		}
		echo '</td>';
		echo '</tr>';
		echo '</tfoot>';

		$this->after_tabular_output();
	}

	/**
	 * Add to admin bar menu.
	 *
	 * @param array $menu Menu items.
	 * @return array Modified menu items.
	 */
	public function admin_menu( array $menu ) {
		$data = $this->collector->get_data();

		$label = __( 'Lifecycle', 'qm-export-plus' );
		if ( isset( $data['total_time_ms'] ) ) {
			$label .= sprintf( ' (%s ms)', number_format( $data['total_time_ms'], 0 ) );
		}

		$menu[ $this->collector->id() ] = $this->menu(
			array(
				'title' => $label,
			)
		);

		return $menu;
	}
}
