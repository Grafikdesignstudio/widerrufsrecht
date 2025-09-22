<?php
/**
 * Admin log list page
 *
 * @package DKT\Widerrufsrecht\Admin
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Admin;

class LogListPage {

	private const MENU_SLUG    = 'widerruf-logs';
	private const NONCE_ACTION = 'widerruf_admin';
	private const PER_PAGE     = 20;

	public function init(): void {
		add_action( 'admin_menu', array( $this, 'add_menu_page' ) );
		add_action( 'admin_init', array( $this, 'handle_actions' ) );
		add_action( 'admin_post_widerruf_export_csv', array( $this, 'export_csv' ) );
	}

	public function add_menu_page(): void {
		if ( ! class_exists( 'WooCommerce' ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		add_submenu_page(
			'woocommerce',
			'Widerrufs-Protokoll',
			'Widerrufs-Protokoll',
			'manage_woocommerce',
			self::MENU_SLUG,
			array( $this, 'render_page' )
		);
	}

	public function handle_actions(): void {
		if ( ! isset( $_GET['page'] ) || $_GET['page'] !== self::MENU_SLUG ) {
			return;
		}

		$action = sanitize_text_field( $_GET['action'] ?? '' );

		if ( $action === 'view' && isset( $_GET['id'] ) ) {
			$this->handle_view_action();
		}
	}

	private function handle_view_action(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( __( 'You do not have sufficient permissions to access this page.', 'widerrufsrecht-button' ) );
		}

		if ( ! wp_verify_nonce( $_GET['_wpnonce'] ?? '', self::NONCE_ACTION . '_view' ) ) {
			wp_die( __( 'Security check failed.', 'widerrufsrecht-button' ) );
		}

		$id = sanitize_text_field( $_GET['id'] );
		$this->render_detail_view( $id );
		exit;
	}

	public function render_page(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( __( 'You do not have sufficient permissions to access this page.', 'widerrufsrecht-button' ) );
		}

		// Load WP_List_Table class if not already loaded
		if ( ! class_exists( 'WP_List_Table' ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
		}

		// Load our custom list table class
		require_once __DIR__ . '/LogListTable.php';

		$list_table = new LogListTable();
		$list_table->prepare_items();

		?>
		<div class="wrap">
			<h1 class="wp-heading-inline">Widerrufs-Protokoll</h1>
			
			<?php $this->render_export_button(); ?>
			
			<form method="get" id="widerruf-logs-filter">
				<input type="hidden" name="page" value="<?php echo esc_attr( self::MENU_SLUG ); ?>" />
				<?php
				$list_table->search_box( 'Protokoll durchsuchen', 'widerruf-logs' );
				$list_table->views();
				$this->render_filters();
				$list_table->display();
				?>
			</form>
		</div>
		<?php
	}

	private function render_export_button(): void {
		$export_url = add_query_arg(
			array_merge(
				array( 'action' => 'widerruf_export_csv' ),
				$this->get_current_filters(),
				array( '_wpnonce' => wp_create_nonce( self::NONCE_ACTION . '_export' ) )
			),
			admin_url( 'admin-post.php' )
		);

		?>
		<a href="<?php echo esc_url( $export_url ); ?>" class="page-title-action" style="margin-left: 10px;">
			<span class="dashicons dashicons-download" style="vertical-align: text-bottom;"></span>
			CSV exportieren
		</a>
		<hr class="wp-header-end">
		<?php
	}

	private function render_filters(): void {
		$filters = $this->get_current_filters();

		?>
		<div class="tablenav top">
			<div class="alignleft actions">
				<label class="screen-reader-text" for="filter-date-from">Von Datum filtern</label>
				<input type="date" id="filter-date-from" name="date_from" value="<?php echo esc_attr( $filters['date_from'] ?? '' ); ?>" placeholder="Von" />
				
				<label class="screen-reader-text" for="filter-date-to">Bis Datum filtern</label>
				<input type="date" id="filter-date-to" name="date_to" value="<?php echo esc_attr( $filters['date_to'] ?? '' ); ?>" placeholder="Bis" />

				<label class="screen-reader-text" for="filter-channel">Nach Kanal filtern</label>
				<select name="channel" id="filter-channel">
					<option value="">Alle Kanäle</option>
					<?php
					$channels = $this->get_available_channels();
					foreach ( $channels as $channel ) :
						?>
						<option value="<?php echo esc_attr( $channel ); ?>" <?php selected( $filters['channel'] ?? '', $channel ); ?>>
							<?php echo esc_html( ucfirst( str_replace( '_', ' ', $channel ) ) ); ?>
						</option>
						<?php
					endforeach;
					?>
				</select>

				<label class="screen-reader-text" for="filter-email-sent">Nach E-Mail-Status filtern</label>
				<select name="email_sent" id="filter-email-sent">
					<option value="">Alle Status</option>
					<option value="yes" <?php selected( $filters['email_sent'] ?? '', 'yes' ); ?>>E-Mail gesendet</option>
					<option value="no" <?php selected( $filters['email_sent'] ?? '', 'no' ); ?>>E-Mail nicht gesendet</option>
				</select>

				<input type="submit" class="button" value="Filtern" />
				
				<?php if ( ! empty( array_filter( $filters ) ) ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG ) ); ?>" class="button">
						Filter zurücksetzen
					</a>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	private function get_current_filters(): array {
		return array(
			'date_from'  => sanitize_text_field( $_GET['date_from'] ?? '' ),
			'date_to'    => sanitize_text_field( $_GET['date_to'] ?? '' ),
			'channel'    => sanitize_text_field( $_GET['channel'] ?? '' ),
			'email_sent' => sanitize_text_field( $_GET['email_sent'] ?? '' ),
			's'          => sanitize_text_field( $_GET['s'] ?? '' ),
		);
	}

	private function get_available_channels(): array {
		$log      = get_option( 'widerrufsrecht_button_log', array() );
		$channels = array();

		foreach ( $log as $entry ) {
			if ( ! empty( $entry['channel'] ) && ! in_array( $entry['channel'], $channels, true ) ) {
				$channels[] = $entry['channel'];
			}
		}

		sort( $channels );
		return $channels;
	}

	private function render_detail_view( string $id ): void {
		$log   = get_option( 'widerrufsrecht_button_log', array() );
		$entry = null;

		foreach ( $log as $log_entry ) {
			if ( isset( $log_entry['id'] ) && $log_entry['id'] === $id ) {
				$entry = $log_entry;
				break;
			}
		}

		if ( ! $entry ) {
			wp_die( __( 'Log entry not found.', 'widerrufsrecht-button' ) );
		}

		// Build back URL with current filters
		$back_params         = $this->get_current_filters();
		$back_params['page'] = self::MENU_SLUG;
		$back_url            = add_query_arg( array_filter( $back_params ), admin_url( 'admin.php' ) );

		?>
		<!DOCTYPE html>
		<html <?php language_attributes(); ?>>
		<head>
			<meta charset="<?php bloginfo( 'charset' ); ?>">
			<meta name="viewport" content="width=device-width, initial-scale=1">
			<title><?php echo esc_html( sprintf( __( 'Withdrawal Log Details - %s', 'widerrufsrecht-button' ), get_bloginfo( 'name' ) ) ); ?></title>
			<?php
			wp_enqueue_style( 'wp-admin' );
			wp_enqueue_style( 'common' );
			do_action( 'admin_print_styles' );
			?>
		</head>
		<body class="wp-admin wp-core-ui">
			<div class="wrap">
				<h1><?php esc_html_e( 'Withdrawal Log Details', 'widerrufsrecht-button' ); ?></h1>
				
				<div class="notice notice-info">
					<p>
						<a href="<?php echo esc_url( $back_url ); ?>" class="button button-secondary">
							<?php esc_html_e( '← Back to Logs', 'widerrufsrecht-button' ); ?>
						</a>
					</p>
				</div>

				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row"><?php esc_html_e( 'Request ID', 'widerrufsrecht-button' ); ?></th>
							<td><code><?php echo esc_html( $entry['id'] ?? '' ); ?></code></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Date & Time', 'widerrufsrecht-button' ); ?></th>
							<td><?php echo esc_html( $entry['ts'] ?? '' ); ?></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Name', 'widerrufsrecht-button' ); ?></th>
							<td><?php echo esc_html( $entry['name'] ?? '' ); ?></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Email', 'widerrufsrecht-button' ); ?></th>
							<td>
								<a href="mailto:<?php echo esc_attr( $entry['email'] ?? '' ); ?>">
									<?php echo esc_html( $entry['email'] ?? '' ); ?>
								</a>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Order ID', 'widerrufsrecht-button' ); ?></th>
							<td>
								<?php if ( ! empty( $entry['order_id'] ) ) : ?>
									<?php $order_url = admin_url( 'post.php?post=' . $entry['order_id'] . '&action=edit' ); ?>
									<a href="<?php echo esc_url( $order_url ); ?>" target="_blank">
										#<?php echo esc_html( $entry['order_id'] ); ?>
									</a>
								<?php else : ?>
									<?php esc_html_e( 'N/A', 'widerrufsrecht-button' ); ?>
								<?php endif; ?>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Channel', 'widerrufsrecht-button' ); ?></th>
							<td><?php echo esc_html( ucfirst( str_replace( '_', ' ', $entry['channel'] ?? '' ) ) ); ?></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'IP Address', 'widerrufsrecht-button' ); ?></th>
							<td><?php echo esc_html( $entry['ip'] ?? '' ); ?></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Email Sent', 'widerrufsrecht-button' ); ?></th>
							<td>
								<?php if ( ! empty( $entry['sent_ok'] ) ) : ?>
									<span style="color: #46b450;">✓ <?php esc_html_e( 'Yes', 'widerrufsrecht-button' ); ?></span>
								<?php else : ?>
									<span style="color: #dc3232;">✗ <?php esc_html_e( 'No', 'widerrufsrecht-button' ); ?></span>
								<?php endif; ?>
							</td>
						</tr>
						<?php if ( ! empty( $entry['reason'] ) ) : ?>
						<tr>
							<th scope="row"><?php esc_html_e( 'Reason', 'widerrufsrecht-button' ); ?></th>
							<td>
								<div style="max-width: 600px; white-space: pre-wrap; word-wrap: break-word;">
									<?php echo esc_html( $entry['reason'] ); ?>
								</div>
							</td>
						</tr>
						<?php endif; ?>
						<?php if ( ! empty( $entry['attachment_ids'] ) && is_array( $entry['attachment_ids'] ) ) : ?>
						<tr>
							<th scope="row"><?php esc_html_e( 'Attachments', 'widerrufsrecht-button' ); ?></th>
							<td>
								<ul>
									<?php foreach ( $entry['attachment_ids'] as $attachment_id ) : ?>
										<?php
										$file_url  = wp_get_attachment_url( $attachment_id );
										$file_name = basename( get_attached_file( $attachment_id ) );
										?>
										<li>
											<?php if ( $file_url ) : ?>
												<a href="<?php echo esc_url( $file_url ); ?>" target="_blank">
													<?php echo esc_html( $file_name ); ?>
												</a>
											<?php else : ?>
												<?php echo esc_html( $file_name ); ?>
												<em><?php esc_html_e( '(file not found)', 'widerrufsrecht-button' ); ?></em>
											<?php endif; ?>
										</li>
									<?php endforeach; ?>
								</ul>
							</td>
						</tr>
						<?php endif; ?>
					</tbody>
				</table>
				
				<p>
					<a href="<?php echo esc_url( $back_url ); ?>" class="button button-primary">
						<?php esc_html_e( '← Back to Logs', 'widerrufsrecht-button' ); ?>
					</a>
				</p>
			</div>
		</body>
		</html>
		<?php
	}

	public function export_csv(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( __( 'You do not have sufficient permissions to access this page.', 'widerrufsrecht-button' ) );
		}

		if ( ! wp_verify_nonce( $_GET['_wpnonce'] ?? '', self::NONCE_ACTION . '_export' ) ) {
			wp_die( __( 'Security check failed.', 'widerrufsrecht-button' ) );
		}

		$filters      = $this->get_current_filters();
		$log          = get_option( 'widerrufsrecht_button_log', array() );
		$filtered_log = $this->filter_log_entries( $log, $filters );

		// Set headers for CSV download
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=withdrawal-logs-' . date( 'Y-m-d-H-i-s' ) . '.csv' );
		header( 'Cache-Control: no-cache, must-revalidate' );
		header( 'Expires: 0' );

		// Create file handle
		$output = fopen( 'php://output', 'w' );

		// Add BOM for UTF-8
		fwrite( $output, "\xEF\xBB\xBF" );

		// CSV headers
		fputcsv(
			$output,
			array(
				__( 'ID', 'widerrufsrecht-button' ),
				__( 'Timestamp', 'widerrufsrecht-button' ),
				__( 'Name', 'widerrufsrecht-button' ),
				__( 'Email', 'widerrufsrecht-button' ),
				__( 'Order ID', 'widerrufsrecht-button' ),
				__( 'Reason', 'widerrufsrecht-button' ),
				__( 'Channel', 'widerrufsrecht-button' ),
				__( 'IP Address', 'widerrufsrecht-button' ),
				__( 'Attachment IDs', 'widerrufsrecht-button' ),
				__( 'Email Sent', 'widerrufsrecht-button' ),
			)
		);

		// CSV data
		foreach ( $filtered_log as $entry ) {
			$timestamp_iso = '';
			if ( ! empty( $entry['ts'] ) ) {
				$dt = \DateTime::createFromFormat( 'Y-m-d H:i:s', $entry['ts'] );
				if ( $dt ) {
					$timestamp_iso = $dt->format( 'c' ); // ISO 8601 format
				} else {
					$timestamp_iso = $entry['ts'];
				}
			}

			$attachment_ids = '';
			if ( ! empty( $entry['attachment_ids'] ) && is_array( $entry['attachment_ids'] ) ) {
				$attachment_ids = implode( ',', $entry['attachment_ids'] );
			}

			$reason = '';
			if ( ! empty( $entry['reason'] ) ) {
				$reason = wp_strip_all_tags( $entry['reason'] );
			}

			fputcsv(
				$output,
				array(
					$entry['id'] ?? '',
					$timestamp_iso,
					$entry['name'] ?? '',
					$entry['email'] ?? '',
					$entry['order_id'] ?? '',
					$reason,
					$entry['channel'] ?? '',
					$entry['ip'] ?? '',
					$attachment_ids,
					! empty( $entry['sent_ok'] ) ? 'yes' : 'no',
				)
			);
		}

		fclose( $output );
		exit;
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
}