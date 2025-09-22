<?php
/**
 * License Dashboard for WordPress Admin
 *
 * @package DKT\Widerrufsrecht\Admin
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Admin;

class LicenseDashboard {

	public function init(): void {
		add_action( 'admin_menu', array( $this, 'add_menu_page' ) );
	}

	public function add_menu_page(): void {
		add_submenu_page(
			'widerrufsrecht-button',
			__( 'License Dashboard', 'widerrufsrecht-button' ),
			__( 'Dashboard', 'widerrufsrecht-button' ),
			'manage_woocommerce',
			'widerrufsrecht-dashboard',
			array( $this, 'render_dashboard' )
		);
	}

	public function render_dashboard(): void {
		$stats         = $this->get_license_stats();
		$recent_orders = $this->get_recent_license_orders( 10 );

		?>
		<div class="wrap">
			<h1>🔐 <?php esc_html_e( 'License Dashboard', 'widerrufsrecht-button' ); ?></h1>
			
			<div class="license-dashboard">
				<!-- Statistics Cards -->
				<div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px;">
					<div class="stat-card" style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); text-align: center;">
						<div style="font-size: 2.5em; font-weight: bold; color: #2c3e50;"><?php echo number_format( $stats['total_licenses'] ); ?></div>
						<div style="font-size: 0.9em; color: #7f8c8d; text-transform: uppercase;"><?php esc_html_e( 'Total Licenses Sold', 'widerrufsrecht-button' ); ?></div>
					</div>
					
					<div class="stat-card" style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); text-align: center;">
						<div style="font-size: 2.5em; font-weight: bold; color: #27ae60;"><?php echo number_format( $stats['active_licenses'] ); ?></div>
						<div style="font-size: 0.9em; color: #7f8c8d; text-transform: uppercase;"><?php esc_html_e( 'Active Licenses', 'widerrufsrecht-button' ); ?></div>
					</div>
					
					<div class="stat-card" style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); text-align: center;">
						<div style="font-size: 2.5em; font-weight: bold; color: #3498db;">€<?php echo number_format( $stats['total_revenue'], 2 ); ?></div>
						<div style="font-size: 0.9em; color: #7f8c8d; text-transform: uppercase;"><?php esc_html_e( 'Total Revenue', 'widerrufsrecht-button' ); ?></div>
					</div>
					
					<div class="stat-card" style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); text-align: center;">
						<div style="font-size: 2.5em; font-weight: bold; color: #e74c3c;"><?php echo number_format( $stats['revoked_licenses'] ); ?></div>
						<div style="font-size: 0.9em; color: #7f8c8d; text-transform: uppercase;"><?php esc_html_e( 'Revoked Licenses', 'widerrufsrecht-button' ); ?></div>
					</div>
				</div>

				<!-- Plan Distribution -->
				<?php if ( ! empty( $stats['plan_distribution'] ) ) : ?>
				<div class="postbox" style="margin-bottom: 20px;">
					<div class="postbox-header">
						<h2 class="hndle">📊 <?php esc_html_e( 'License Plans Distribution', 'widerrufsrecht-button' ); ?></h2>
					</div>
					<div class="inside">
						<table class="wp-list-table widefat fixed striped">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Plan', 'widerrufsrecht-button' ); ?></th>
									<th><?php esc_html_e( 'Count', 'widerrufsrecht-button' ); ?></th>
									<th><?php esc_html_e( 'Active', 'widerrufsrecht-button' ); ?></th>
									<th><?php esc_html_e( 'Revenue', 'widerrufsrecht-button' ); ?></th>
									<th><?php esc_html_e( 'Percentage', 'widerrufsrecht-button' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $stats['plan_distribution'] as $plan_data ) : ?>
									<tr>
										<td>
											<span class="plan-badge plan-<?php echo esc_attr( strtolower( $plan_data['plan'] ) ); ?>" style="padding: 4px 8px; border-radius: 4px; font-size: 0.8em; font-weight: bold; background: #e8f4f8; color: #2c3e50;">
												<?php echo esc_html( ucfirst( $plan_data['plan'] ) ); ?>
											</span>
										</td>
										<td><?php echo number_format( $plan_data['count'] ); ?></td>
										<td style="color: #27ae60;"><?php echo number_format( $plan_data['active'] ); ?></td>
										<td>€<?php echo number_format( $plan_data['revenue'], 2 ); ?></td>
										<td><?php echo number_format( ( $plan_data['count'] / $stats['total_licenses'] ) * 100, 1 ); ?>%</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				</div>
				<?php endif; ?>

				<!-- Recent License Orders -->
				<?php if ( ! empty( $recent_orders ) ) : ?>
				<div class="postbox">
					<div class="postbox-header">
						<h2 class="hndle">🕒 <?php esc_html_e( 'Recent License Orders', 'widerrufsrecht-button' ); ?></h2>
					</div>
					<div class="inside">
						<table class="wp-list-table widefat fixed striped">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Order', 'widerrufsrecht-button' ); ?></th>
									<th><?php esc_html_e( 'Customer', 'widerrufsrecht-button' ); ?></th>
									<th><?php esc_html_e( 'Product', 'widerrufsrecht-button' ); ?></th>
									<th><?php esc_html_e( 'License Key', 'widerrufsrecht-button' ); ?></th>
									<th><?php esc_html_e( 'Status', 'widerrufsrecht-button' ); ?></th>
									<th><?php esc_html_e( 'Date', 'widerrufsrecht-button' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $recent_orders as $order_data ) : ?>
									<tr>
										<td>
											<a href="<?php echo esc_url( admin_url( 'post.php?post=' . $order_data['order_id'] . '&action=edit' ) ); ?>">
												#<?php echo esc_html( $order_data['order_number'] ); ?>
											</a>
										</td>
										<td><?php echo esc_html( $order_data['customer_name'] ); ?></td>
										<td><?php echo esc_html( $order_data['product_name'] ); ?></td>
										<td>
											<?php if ( $order_data['license_key'] ) : ?>
												<code style="background: #f1f1f1; padding: 2px 4px; border-radius: 3px;">
													<?php echo esc_html( $this->mask_license_key( $order_data['license_key'] ) ); ?>
												</code>
											<?php else : ?>
												<em style="color: #999;"><?php esc_html_e( 'No license', 'widerrufsrecht-button' ); ?></em>
											<?php endif; ?>
										</td>
										<td>
											<?php if ( $order_data['license_status'] === 'active' ) : ?>
												<span style="color: #27ae60; font-weight: bold;">✓ <?php esc_html_e( 'Active', 'widerrufsrecht-button' ); ?></span>
											<?php elseif ( $order_data['license_status'] === 'revoked' ) : ?>
												<span style="color: #e74c3c; font-weight: bold;">✗ <?php esc_html_e( 'Revoked', 'widerrufsrecht-button' ); ?></span>
											<?php else : ?>
												<span style="color: #f39c12;">⏳ <?php esc_html_e( 'Pending', 'widerrufsrecht-button' ); ?></span>
											<?php endif; ?>
										</td>
										<td><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $order_data['date_created'] ) ) ); ?></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				</div>
				<?php endif; ?>
			</div>
		</div>
		
		<style>
		.license-dashboard .stat-card:hover {
			transform: translateY(-2px);
			box-shadow: 0 4px 8px rgba(0,0,0,0.15);
			transition: all 0.2s ease;
		}
		.plan-single { background: #e8f5e8 !important; color: #2d5a2d !important; }
		.plan-five { background: #e8f4ff !important; color: #1e3a5f !important; }
		.plan-unlimited { background: #fff3e0 !important; color: #e65100 !important; }
		.plan-developer { background: #f3e5f5 !important; color: #6a1b6a !important; }
		</style>
		<?php
	}

	private function get_license_stats(): array {
		global $wpdb;

		// Get all license orders
		$license_orders = $wpdb->get_results(
			$wpdb->prepare(
				"
			SELECT 
				p.ID as order_id,
				p.post_date,
				pm_total.meta_value as order_total,
				oim_license_key.meta_value as license_key,
				oim_license_status.meta_value as license_status,
				oim_license_plan.meta_value as license_plan
			FROM {$wpdb->posts} p
			LEFT JOIN {$wpdb->postmeta} pm_total ON p.ID = pm_total.post_id AND pm_total.meta_key = %s
			LEFT JOIN {$wpdb->prefix}woocommerce_order_items oi ON p.ID = oi.order_id
			LEFT JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim_license_key ON oi.order_item_id = oim_license_key.order_item_id AND oim_license_key.meta_key = %s
			LEFT JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim_license_status ON oi.order_item_id = oim_license_status.order_item_id AND oim_license_status.meta_key = %s
			LEFT JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim_license_plan ON oi.order_item_id = oim_license_plan.order_item_id AND oim_license_plan.meta_key = %s
			WHERE p.post_type = %s
			AND oim_license_key.meta_value IS NOT NULL
			AND oim_license_key.meta_value != ''
		",
				'_order_total',
				'_wr_license_key',
				'_wr_license_status',
				'_wr_license_plan',
				'shop_order'
			)
		);

		$stats = array(
			'total_licenses'    => 0,
			'active_licenses'   => 0,
			'revoked_licenses'  => 0,
			'total_revenue'     => 0,
			'plan_distribution' => array(),
		);

		$plan_stats = array();

		foreach ( $license_orders as $order ) {
			++$stats['total_licenses'];
			$stats['total_revenue'] += floatval( $order->order_total );

			if ( $order->license_status === 'active' ) {
				++$stats['active_licenses'];
			} elseif ( $order->license_status === 'revoked' ) {
				++$stats['revoked_licenses'];
			}

			$plan = $order->license_plan ?: 'unknown';
			if ( ! isset( $plan_stats[ $plan ] ) ) {
				$plan_stats[ $plan ] = array(
					'plan'    => $plan,
					'count'   => 0,
					'active'  => 0,
					'revenue' => 0,
				);
			}

			++$plan_stats[ $plan ]['count'];
			$plan_stats[ $plan ]['revenue'] += floatval( $order->order_total );
			if ( $order->license_status === 'active' ) {
				++$plan_stats[ $plan ]['active'];
			}
		}

		$stats['plan_distribution'] = array_values( $plan_stats );

		// Sort by count descending
		usort(
			$stats['plan_distribution'],
			function ( $a, $b ) {
				return $b['count'] - $a['count'];
			}
		);

		return $stats;
	}

	private function get_recent_license_orders( int $limit ): array {
		global $wpdb;

		return $wpdb->get_results(
			$wpdb->prepare(
				"
			SELECT 
				p.ID as order_id,
				p.post_date as date_created,
				CONCAT(pm_first.meta_value, ' ', pm_last.meta_value) as customer_name,
				oi.order_item_name as product_name,
				oim_license_key.meta_value as license_key,
				oim_license_status.meta_value as license_status,
				pm_order_number.meta_value as order_number
			FROM {$wpdb->posts} p
			LEFT JOIN {$wpdb->postmeta} pm_first ON p.ID = pm_first.post_id AND pm_first.meta_key = '_billing_first_name'
			LEFT JOIN {$wpdb->postmeta} pm_last ON p.ID = pm_last.post_id AND pm_last.meta_key = '_billing_last_name'
			LEFT JOIN {$wpdb->postmeta} pm_order_number ON p.ID = pm_order_number.post_id AND pm_order_number.meta_key = '_order_number'
			LEFT JOIN {$wpdb->prefix}woocommerce_order_items oi ON p.ID = oi.order_id
			LEFT JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim_license_key ON oi.order_item_id = oim_license_key.order_item_id AND oim_license_key.meta_key = '_wr_license_key'
			LEFT JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim_license_status ON oi.order_item_id = oim_license_status.order_item_id AND oim_license_status.meta_key = '_wr_license_status'
			WHERE p.post_type = 'shop_order'
			AND oim_license_key.meta_value IS NOT NULL
			AND oim_license_key.meta_value != ''
			ORDER BY p.post_date DESC
			LIMIT %d
		",
				$limit
			),
			ARRAY_A
		);
	}

	private function mask_license_key( string $key ): string {
		if ( strlen( $key ) <= 6 ) {
			return $key;
		}

		return '••••••' . substr( $key, -6 );
	}
}