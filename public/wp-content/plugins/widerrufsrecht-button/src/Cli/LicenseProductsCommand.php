<?php
/**
 * WP-CLI command for creating license products
 *
 * @package DKT\Widerrufsrecht\Cli
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Cli;

use DKT\Widerrufsrecht\Store\ProductMeta;

class LicenseProductsCommand {

	/**
	 * Create or update license products
	 *
	 * ## EXAMPLES
	 *
	 *     wp widerruf create-products
	 *
	 * @when after_wp_load
	 */
	public function create_products(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			\WP_CLI::error( __( 'You do not have permission to create products.', 'widerrufsrecht-button' ) );
		}

		if ( ! class_exists( 'WooCommerce' ) ) {
			\WP_CLI::error( __( 'WooCommerce is not active.', 'widerrufsrecht-button' ) );
		}

		\WP_CLI::line( __( 'Creating/updating license products...', 'widerrufsrecht-button' ) );

		$products = array(
			array(
				'name'        => 'Widerrufsrecht Starter',
				'sku'         => 'WR-STARTER',
				'price'       => '49.90',
				'plan'        => 'single',
				'duration'    => 12,
				'auto_renew'  => true,
				'status'      => 'publish',
				'description' => __( 'Perfect for single websites. Includes all essential withdrawal management features for one domain.', 'widerrufsrecht-button' ),
			),
			array(
				'name'        => 'Widerrufsrecht Business',
				'sku'         => 'WR-BUSINESS-5',
				'price'       => '89.00',
				'plan'        => 'five',
				'duration'    => 12,
				'auto_renew'  => true,
				'status'      => 'publish',
				'description' => __( 'Ideal for agencies and businesses. Use the plugin on up to 5 domains with full features and priority support.', 'widerrufsrecht-button' ),
			),
			array(
				'name'        => 'Widerrufsrecht Unlimited',
				'sku'         => 'WR-UNLIMITED',
				'price'       => '299.00',
				'plan'        => 'unlimited',
				'duration'    => 12,
				'auto_renew'  => true,
				'status'      => 'publish',
				'description' => __( 'For large agencies and enterprises. Unlimited domains, all features, and dedicated support.', 'widerrufsrecht-button' ),
			),
			array(
				'name'        => 'Widerrufsrecht Developer Unlimited',
				'sku'         => 'WR-DEV',
				'price'       => '0.00',
				'plan'        => 'developer',
				'duration'    => 12,
				'auto_renew'  => true,
				'status'      => 'private',
				'description' => __( 'Internal developer license with unlimited domains for in-house development and testing.', 'widerrufsrecht-button' ),
			),
		);

		$created_products = array();

		foreach ( $products as $product_data ) {
			$product_id = $this->create_or_update_product( $product_data );
			if ( $product_id ) {
				$created_products[] = array(
					'id'   => $product_id,
					'name' => $product_data['name'],
					'sku'  => $product_data['sku'],
					'plan' => $product_data['plan'],
				);

				\WP_CLI::success(
					sprintf(
						__( 'Created/updated: %1$s (ID: %2$d, SKU: %3$s)', 'widerrufsrecht-button' ),
						$product_data['name'],
						$product_id,
						$product_data['sku']
					)
				);
			}
		}

		if ( ! empty( $created_products ) ) {
			\WP_CLI::line( '' );
			\WP_CLI::line( __( 'Product URLs:', 'widerrufsrecht-button' ) );

			foreach ( $created_products as $product ) {
				$edit_url = admin_url( 'post.php?post=' . $product['id'] . '&action=edit' );
				\WP_CLI::line(
					sprintf(
						'• %s: %s',
						$product['name'],
						$edit_url
					)
				);
			}

			\WP_CLI::line( '' );
			\WP_CLI::success(
				sprintf(
					__( 'Successfully created/updated %d license products.', 'widerrufsrecht-button' ),
					count( $created_products )
				)
			);
		} else {
			\WP_CLI::warning( __( 'No products were created or updated.', 'widerrufsrecht-button' ) );
		}
	}

	private function create_or_update_product( array $product_data ): ?int {
		// Check if product already exists by SKU
		$existing_product_id = wc_get_product_id_by_sku( $product_data['sku'] );

		if ( $existing_product_id ) {
			// Update existing product
			$product = new \WC_Product_Simple( $existing_product_id );
		} else {
			// Create new product
			$product = new \WC_Product_Simple();
		}

		// Set basic product data
		$product->set_name( $product_data['name'] );
		$product->set_sku( $product_data['sku'] );
		$product->set_regular_price( $product_data['price'] );
		$product->set_description( $product_data['description'] );
		$product->set_short_description( $product_data['description'] );
		$product->set_status( $product_data['status'] );
		$product->set_catalog_visibility( $product_data['status'] === 'private' ? 'hidden' : 'visible' );
		$product->set_virtual( true ); // License products are virtual
		$product->set_downloadable( false );

		// Set product categories
		$category_ids = $this->ensure_license_category_exists();
		if ( ! empty( $category_ids ) ) {
			$product->set_category_ids( $category_ids );
		}

		// Save the product first to get an ID
		$product_id = $product->save();

		if ( ! $product_id ) {
			\WP_CLI::error(
				sprintf(
					__( 'Failed to create/update product: %s', 'widerrufsrecht-button' ),
					$product_data['name']
				)
			);
			return null;
		}

		// Set license meta data
		update_post_meta( $product_id, '_wr_is_license_product', 'yes' );
		update_post_meta( $product_id, '_wr_license_plan', $product_data['plan'] );
		update_post_meta( $product_id, '_wr_license_duration_months', $product_data['duration'] );
		update_post_meta( $product_id, '_wr_auto_renew', $product_data['auto_renew'] ? 'yes' : 'no' );

		return $product_id;
	}

	private function ensure_license_category_exists(): array {
		$category_name = __( 'License Products', 'widerrufsrecht-button' );
		$category_slug = 'license-products';

		// Check if category exists
		$category = get_term_by( 'slug', $category_slug, 'product_cat' );

		if ( ! $category ) {
			// Create the category
			$result = wp_insert_term(
				$category_name,
				'product_cat',
				array(
					'slug'        => $category_slug,
					'description' => __( 'Products that provide plugin licenses', 'widerrufsrecht-button' ),
				)
			);

			if ( is_wp_error( $result ) ) {
				\WP_CLI::warning(
					sprintf(
						__( 'Failed to create product category: %s', 'widerrufsrecht-button' ),
						$result->get_error_message()
					)
				);
				return array();
			}

			return array( $result['term_id'] );
		}

		return array( $category->term_id );
	}
}
