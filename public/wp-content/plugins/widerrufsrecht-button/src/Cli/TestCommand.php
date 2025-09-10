<?php
/**
 * WP-CLI test command
 *
 * @package DKT\Widerrufsrecht\Cli
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Cli;

use DKT\Widerrufsrecht\Api\Routes;

class TestCommand {

	/**
	 * Test the withdrawal REST API endpoint with a mock payload
	 *
	 * ## EXAMPLES
	 *
	 *     wp widerruf test
	 *
	 * @when after_wp_load
	 */
	public function test(): void {
		\WP_CLI::log( 'Testing withdrawal REST API endpoint...' );

		$mock_data = array(
			'name'     => 'Test User',
			'email'    => 'test@example.com',
			'order_id' => 12345,
			'reason'   => 'Test submission from WP-CLI',
			'channel'  => 'cli_test',
		);

		\WP_CLI::log( 'Sending mock payload:' );
		\WP_CLI::log( json_encode( $mock_data, JSON_PRETTY_PRINT ) );

		$request = new \WP_REST_Request( 'POST', '/widerruf/v1/request' );
		$request->set_header( 'content-type', 'application/json' );

		foreach ( $mock_data as $key => $value ) {
			$request->set_param( $key, $value );
		}

		$routes   = new Routes();
		$response = $routes->handle_request( $request );

		if ( is_wp_error( $response ) ) {
			\WP_CLI::error( 'API Error: ' . $response->get_error_message() );
		} else {
			\WP_CLI::success( 'API Response:' );
			\WP_CLI::log( json_encode( $response->get_data(), JSON_PRETTY_PRINT ) );

			$log          = get_option( 'widerrufsrecht_button_log', array() );
			$latest_entry = end( $log );

			if ( $latest_entry && $latest_entry['channel'] === 'cli_test' ) {
				\WP_CLI::success( 'Log entry created successfully:' );
				\WP_CLI::log( json_encode( $latest_entry, JSON_PRETTY_PRINT ) );
			} else {
				\WP_CLI::warning( 'Log entry might not have been created properly.' );
			}
		}
	}

	/**
	 * Show withdrawal request log
	 *
	 * ## OPTIONS
	 *
	 * [--limit=<number>]
	 * : Number of entries to show
	 * ---
	 * default: 10
	 * ---
	 *
	 * [--format=<format>]
	 * : Output format
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - json
	 *   - csv
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp widerruf log
	 *     wp widerruf log --limit=20
	 *     wp widerruf log --format=json
	 *
	 * @when after_wp_load
	 */
	public function log( $args, $assoc_args ): void {
		$limit  = (int) ( $assoc_args['limit'] ?? 10 );
		$format = $assoc_args['format'] ?? 'table';

		$log = get_option( 'widerrufsrecht_button_log', array() );

		if ( empty( $log ) ) {
			\WP_CLI::log( 'No withdrawal requests found.' );
			return;
		}

		$log = array_slice( $log, -$limit );

		$formatted_log = array_map(
			function ( $entry ) {
				return array(
					'ID'        => substr( $entry['id'] ?? '', 0, 8 ) . '...',
					'Timestamp' => $entry['ts'] ?? '',
					'Name'      => $entry['name'] ?? '',
					'Email'     => $entry['email'] ?? '',
					'Order ID'  => $entry['order_id'] ?? 'N/A',
					'Channel'   => $entry['channel'] ?? '',
				);
			},
			$log
		);

		\WP_CLI\Utils\format_items( $format, $formatted_log, array( 'ID', 'Timestamp', 'Name', 'Email', 'Order ID', 'Channel' ) );
	}

	/**
	 * Clear withdrawal request log
	 *
	 * ## OPTIONS
	 *
	 * [--yes]
	 * : Skip confirmation
	 *
	 * ## EXAMPLES
	 *
	 *     wp widerruf clear-log
	 *     wp widerruf clear-log --yes
	 *
	 * @when after_wp_load
	 */
	public function clear_log( $args, $assoc_args ): void {
		$log   = get_option( 'widerrufsrecht_button_log', array() );
		$count = count( $log );

		if ( $count === 0 ) {
			\WP_CLI::log( 'Log is already empty.' );
			return;
		}

		\WP_CLI::confirm( sprintf( 'Are you sure you want to clear %d log entries?', $count ), $assoc_args );

		update_option( 'widerrufsrecht_button_log', array() );
		\WP_CLI::success( sprintf( 'Cleared %d log entries.', $count ) );
	}
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	\WP_CLI::add_command( 'widerruf', TestCommand::class );
}

