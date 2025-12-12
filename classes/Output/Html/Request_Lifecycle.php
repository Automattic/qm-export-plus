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
		echo '<th scope="col">' . esc_html__( 'From', 'qm-export-plus' ) . '</th>';
		echo '<th scope="col">' . esc_html__( 'To', 'qm-export-plus' ) . '</th>';
		echo '<th scope="col" class="qm-num">' . esc_html__( 'Gap (ms)', 'qm-export-plus' ) . '</th>';
		echo '<th scope="col" class="qm-num">' . esc_html__( '%', 'qm-export-plus' ) . '</th>';
		echo '</tr>';
		echo '</thead>';

		echo '<tbody>';

		if ( empty( $data['timeline'] ) ) {
			echo '<tr>';
			echo '<td colspan="4">';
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

				// Format "From" column.
				if ( 'request_start' === $entry['previous_hook'] ) {
					$from_html = '<code>[0.00ms] request_start</code>';
				} else {
					$prev_parts      = explode( ':', $entry['previous_hook'] );
					$prev_hook       = $prev_parts[0];
					$prev_type       = $prev_parts[1] ?? 'start';
					$prev_type_class = 'end' === $prev_type ? 'qmx-hook-end' : 'qmx-hook-start';
					$from_html       = '<code>[' . esc_html( number_format( $entry['previous_offset_ms'], 2 ) ) . 'ms] '
						. esc_html( $prev_hook ) . '</code> <span class="' . esc_attr( $prev_type_class ) . '">(' . esc_html( $prev_type ) . ')</span>';
				}

				// Format "To" column.
				$type_label = 'end' === $entry['type'] ? 'end' : 'start';
				$type_class = 'end' === $entry['type'] ? 'qmx-hook-end' : 'qmx-hook-start';
				$to_html    = '<code>[' . esc_html( number_format( $entry['offset_ms'], 2 ) ) . 'ms] '
					. esc_html( $entry['hook'] ) . '</code> <span class="' . esc_attr( $type_class ) . '">(' . esc_html( $type_label ) . ')</span>';

				echo '<tr>';
				echo '<td class="qm-ltr">' . $from_html . '</td>';
				echo '<td class="qm-ltr">' . $to_html . '</td>';
				echo '<td class="qm-num ' . esc_attr( $gap_class ) . '">' . esc_html( number_format( $entry['gap_ms'], 2 ) ) . '</td>';
				echo '<td class="qm-num ' . esc_attr( $gap_class ) . '">' . esc_html( number_format( $gap_percent, 1 ) ) . '%</td>';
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

				$timeline      = $data['timeline'];
				$last_entry    = end( $timeline );
				$after_percent = ( $data['time_after_last_hook_ms'] / $total_time ) * 100;

				// Format last "From" column.
				$last_type_class = 'end' === $last_entry['type'] ? 'qmx-hook-end' : 'qmx-hook-start';
				$last_type_label = 'end' === $last_entry['type'] ? 'end' : 'start';
				$last_from_html  = '<code>[' . esc_html( number_format( $last_entry['offset_ms'], 2 ) ) . 'ms] '
					. esc_html( $last_entry['hook'] ) . '</code> <span class="' . esc_attr( $last_type_class ) . '">(' . esc_html( $last_type_label ) . ')</span>';

				echo '<tr class="qm-info">';
				echo '<td class="qm-ltr">' . $last_from_html . '</td>';
				echo '<td class="qm-ltr"><code>[' . esc_html( number_format( $data['total_time_ms'], 2 ) ) . 'ms]</code> <em>' . esc_html__( '(end of request)', 'qm-export-plus' ) . '</em></td>';
				echo '<td class="qm-num ' . esc_attr( $gap_class ) . '">' . esc_html( number_format( $data['time_after_last_hook_ms'], 2 ) ) . '</td>';
				echo '<td class="qm-num ' . esc_attr( $gap_class ) . '">' . esc_html( number_format( $after_percent, 1 ) ) . '%</td>';
				echo '</tr>';
			}
		}

		echo '</tbody>';

		// Footer with total.
		echo '<tfoot>';
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Total Request Time', 'qm-export-plus' ) . '</th>';
		echo '<td class="qm-num" colspan="3">';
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
