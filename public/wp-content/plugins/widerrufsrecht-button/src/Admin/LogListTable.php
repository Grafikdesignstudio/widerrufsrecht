<?php
/**
 * Log list table class extending WP_List_Table
 *
 * @package DKT\Widerrufsrecht\Admin
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Admin;

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class LogListTable extends \WP_List_Table {

	private const PER_PAGE = 20;

	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'widerruf-log',
				'plural'   => 'widerruf-logs',
				'ajax'     => false,
			)
		);
	}

	public function get_columns(): array {
		return array(
			'id'          => 'ID',
			'ts'          => 'Datum/Zeit',
			'name'        => 'Name',
			'email'       => 'E-Mail',
			'order_id'    => 'Bestell-Nr.',
			'channel'     => 'Kanal',
			'ip'          => 'IP',
			'attachments' => 'Anhänge',
			'sent_ok'     => 'E-Mail gesendet',
		);
	}

	public function get_sortable_columns(): array {
		return array(
			'ts'       => array( 'ts', true ), // Default sort by timestamp descending
			'name'     => array( 'name', false ),
			'email'    => array( 'email', false ),
			'order_id' => array( 'order_id', false ),
			'channel'  => array( 'channel', false ),
		);
	}

	public function column_default( $item, $column_name ) {
		switch ( $column_name ) {
			case 'id':
				return '<code>' . esc_html( substr( $item['id'] ?? '', 0, 8 ) ) . '...</code>';

			case 'ts':
				$date = $item['ts'] ?? '';
				if ( $date ) {
					$dt = \DateTime::createFromFormat( 'Y-m-d H:i:s', $date );
					if ( $dt ) {
						return $dt->format( 'M j, Y g:i A' );
					}
				}
				return esc_html( $date );

			case 'name':
				return esc_html( $item['name'] ?? '' );

			case 'email':
				$email = $item['email'] ?? '';
				return $email ? '<a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a>' : '';

			case 'order_id':
				$order_id = $item['order_id'] ?? '';
				if ( $order_id ) {
					$order_url = admin_url( 'post.php?post=' . $order_id . '&action=edit' );
					return '<a href="' . esc_url( $order_url ) . '" target="_blank">#' . esc_html( $order_id ) . '</a>';
				}
				return '<em>Keine</em>';

			case 'channel':
				return esc_html( ucfirst( str_replace( '_', ' ', $item['channel'] ?? '' ) ) );

			case 'ip':
				return esc_html( $item['ip'] ?? '' );

			case 'attachments':
				$count = 0;
				if ( ! empty( $item['attachment_ids'] ) && is_array( $item['attachment_ids'] ) ) {
					$count = count( $item['attachment_ids'] );
				}
				return $count > 0 ? esc_html( $count ) : '—';

			case 'sent_ok':
				if ( ! empty( $item['sent_ok'] ) ) {
					return '<span style="color: #46b450;">✓ Ja</span>';
				} else {
					return '<span style="color: #dc3232;">✗ Nein</span>';
				}

			default:
				return esc_html( $item[ $column_name ] ?? '' );
		}
	}

	public function column_id( $item ) {
		$view_url = add_query_arg(
			array(
				'page'     => sanitize_text_field( $_GET['page'] ?? '' ),
				'action'   => 'view',
				'id'       => $item['id'],
				'_wpnonce' => wp_create_nonce( 'widerruf_admin_view' ),
			),
			admin_url( 'admin.php' )
		);

		$actions = array(
			'view' => '<a href="' . esc_url( $view_url ) . '">Anzeigen</a>',
		);

		$id_display = '<code>' . esc_html( substr( $item['id'] ?? '', 0, 8 ) ) . '...</code>';

		return $id_display . $this->row_actions( $actions );
	}

	public function prepare_items(): void {
		$columns               = $this->get_columns();
		$hidden                = array();
		$sortable              = $this->get_sortable_columns();
		$this->_column_headers = array( $columns, $hidden, $sortable );

		// Get current page
		$current_page = $this->get_pagenum();

		// Get filters
		$filters = array(
			'date_from'  => sanitize_text_field( $_GET['date_from'] ?? '' ),
			'date_to'    => sanitize_text_field( $_GET['date_to'] ?? '' ),
			'channel'    => sanitize_text_field( $_GET['channel'] ?? '' ),
			'email_sent' => sanitize_text_field( $_GET['email_sent'] ?? '' ),
			's'          => sanitize_text_field( $_GET['s'] ?? '' ),
		);

		// Get log data
		$log          = get_option( 'widerrufsrecht_button_log', array() );
		$filtered_log = $this->filter_log_entries( $log, $filters );

		// Sort data
		$orderby      = sanitize_text_field( $_GET['orderby'] ?? 'ts' );
		$order        = sanitize_text_field( $_GET['order'] ?? 'desc' );
		$filtered_log = $this->sort_log_entries( $filtered_log, $orderby, $order );

		// Pagination
		$total_items = count( $filtered_log );
		$per_page    = self::PER_PAGE;
		$offset      = ( $current_page - 1 ) * $per_page;

		$this->items = array_slice( $filtered_log, $offset, $per_page );

		$this->set_pagination_args(
			array(
				'total_items' => $total_items,
				'per_page'    => $per_page,
				'total_pages' => ceil( $total_items / $per_page ),
			)
		);
	}

	private function filter_log_entries( array $log, array $filters ): array {
		$filtered = array();

		foreach ( $log as $entry ) {
			// Date from filter
			if ( ! empty( $filters['date_from'] ) ) {
				$entry_date = substr( $entry['ts'] ?? '', 0, 10 );
				if ( $entry_date < $filters['date_from'] ) {
					continue;
				}
			}

			// Date to filter
			if ( ! empty( $filters['date_to'] ) ) {
				$entry_date = substr( $entry['ts'] ?? '', 0, 10 );
				if ( $entry_date > $filters['date_to'] ) {
					continue;
				}
			}

			// Channel filter
			if ( ! empty( $filters['channel'] ) ) {
				if ( ( $entry['channel'] ?? '' ) !== $filters['channel'] ) {
					continue;
				}
			}

			// Email sent filter
			if ( ! empty( $filters['email_sent'] ) ) {
				$sent_ok = ! empty( $entry['sent_ok'] );
				if ( ( $filters['email_sent'] === 'yes' && ! $sent_ok ) ||
					( $filters['email_sent'] === 'no' && $sent_ok )
				) {
					continue;
				}
			}

			// Search filter (name, email, order_id)
			if ( ! empty( $filters['s'] ) ) {
				$search_term = strtolower( $filters['s'] );
				$searchable  = strtolower(
					( $entry['name'] ?? '' ) . ' ' .
					( $entry['email'] ?? '' ) . ' ' .
					( $entry['order_id'] ?? '' )
				);

				if ( strpos( $searchable, $search_term ) === false ) {
					continue;
				}
			}

			$filtered[] = $entry;
		}

		return $filtered;
	}

	private function sort_log_entries( array $log, string $orderby, string $order ): array {
		usort(
			$log,
			function ( $a, $b ) use ( $orderby, $order ) {
				$val_a = $a[ $orderby ] ?? '';
				$val_b = $b[ $orderby ] ?? '';

				if ( $orderby === 'ts' ) {
					$val_a = strtotime( $val_a );
					$val_b = strtotime( $val_b );
				}

				$result = 0;
				if ( $val_a < $val_b ) {
					$result = -1;
				} elseif ( $val_a > $val_b ) {
					$result = 1;
				}

				return $order === 'desc' ? -$result : $result;
			}
		);

		return $log;
	}
}
