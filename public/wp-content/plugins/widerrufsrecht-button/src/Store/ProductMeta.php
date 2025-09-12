<?php
/**
 * Product meta fields for license configuration
 *
 * @package DKT\Widerrufsrecht\Store
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Store;

class ProductMeta {

	public function init(): void {
		add_filter( 'woocommerce_product_data_tabs', array( $this, 'add_license_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( $this, 'render_license_panel' ) );
		add_action( 'woocommerce_process_product_meta', array( $this, 'save_license_meta' ) );
	}

	public function add_license_tab( array $tabs ): array {
		$tabs['license'] = array(
			'label'    => __( 'License', 'widerrufsrecht-button' ),
			'target'   => 'license_product_data',
			'class'    => array( 'show_if_simple' ),
			'priority' => 75,
		);

		return $tabs;
	}

	public function render_license_panel(): void {
		global $post;
		
		if ( ! $post ) {
			return;
		}

		$is_license_product = get_post_meta( $post->ID, '_wr_is_license_product', true );
		$license_plan = get_post_meta( $post->ID, '_wr_license_plan', true );
		$duration_months = get_post_meta( $post->ID, '_wr_license_duration_months', true );
		$auto_renew = get_post_meta( $post->ID, '_wr_auto_renew', true );

		// Set defaults
		if ( empty( $duration_months ) ) {
			$duration_months = 12;
		}
		if ( empty( $auto_renew ) ) {
			$auto_renew = 'yes';
		}
		?>
		<div id="license_product_data" class="panel woocommerce_options_panel">
			<div class="options_group">
				<?php
				woocommerce_wp_checkbox(
					array(
						'id'          => '_wr_is_license_product',
						'label'       => __( 'License Product', 'widerrufsrecht-button' ),
						'description' => __( 'Check this if this product grants a license for the Widerrufsrecht Button plugin.', 'widerrufsrecht-button' ),
						'value'       => $is_license_product,
					)
				);

				woocommerce_wp_select(
					array(
						'id'          => '_wr_license_plan',
						'label'       => __( 'License Plan', 'widerrufsrecht-button' ),
						'description' => __( 'Select the license plan type this product provides.', 'widerrufsrecht-button' ),
						'value'       => $license_plan,
						'options'     => array(
							''          => __( 'Select plan...', 'widerrufsrecht-button' ),
							'single'    => __( 'Starter (1 domain)', 'widerrufsrecht-button' ),
							'five'      => __( 'Business (5 domains)', 'widerrufsrecht-button' ),
							'unlimited' => __( 'Unlimited domains', 'widerrufsrecht-button' ),
							'developer' => __( 'Developer Unlimited (internal)', 'widerrufsrecht-button' ),
						),
					)
				);

				woocommerce_wp_text_input(
					array(
						'id'          => '_wr_license_duration_months',
						'label'       => __( 'License Duration (months)', 'widerrufsrecht-button' ),
						'description' => __( 'Number of months the license is valid for.', 'widerrufsrecht-button' ),
						'type'        => 'number',
						'value'       => $duration_months,
						'custom_attributes' => array(
							'min'  => 1,
							'step' => 1,
						),
					)
				);

				woocommerce_wp_checkbox(
					array(
						'id'          => '_wr_auto_renew',
						'label'       => __( 'Auto Renewal', 'widerrufsrecht-button' ),
						'description' => __( 'Enable automatic renewal of the license.', 'widerrufsrecht-button' ),
						'value'       => $auto_renew,
					)
				);
				?>
			</div>
		</div>
		<?php
	}

	public function save_license_meta( int $post_id ): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$is_license_product = isset( $_POST['_wr_is_license_product'] ) ? 'yes' : 'no';
		update_post_meta( $post_id, '_wr_is_license_product', $is_license_product );

		if ( isset( $_POST['_wr_license_plan'] ) ) {
			$license_plan = sanitize_text_field( $_POST['_wr_license_plan'] );
			if ( in_array( $license_plan, array( 'single', 'five', 'unlimited', 'developer' ), true ) ) {
				update_post_meta( $post_id, '_wr_license_plan', $license_plan );
			}
		}

		if ( isset( $_POST['_wr_license_duration_months'] ) ) {
			$duration_months = absint( $_POST['_wr_license_duration_months'] );
			if ( $duration_months > 0 ) {
				update_post_meta( $post_id, '_wr_license_duration_months', $duration_months );
			}
		}

		$auto_renew = isset( $_POST['_wr_auto_renew'] ) ? 'yes' : 'no';
		update_post_meta( $post_id, '_wr_auto_renew', $auto_renew );
	}

	public static function is_license_product( int $product_id ): bool {
		return get_post_meta( $product_id, '_wr_is_license_product', true ) === 'yes';
	}

	public static function get_license_plan( int $product_id ): string {
		return get_post_meta( $product_id, '_wr_license_plan', true ) ?: '';
	}

	public static function get_license_duration( int $product_id ): int {
		$duration = get_post_meta( $product_id, '_wr_license_duration_months', true );
		return $duration ? absint( $duration ) : 12;
	}

	public static function is_auto_renew( int $product_id ): bool {
		return get_post_meta( $product_id, '_wr_auto_renew', true ) !== 'no';
	}
}