<?php
/**
 * Help text renderer for EU Directive 2023/2673 Article 16d
 *
 * @package DKT\Widerrufsrecht\Helpers
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Helpers;

class HelpTextRenderer {

	/**
	 * Render withdrawal explanation help text
	 *
	 * @param bool $show_collapsed Whether to show initially collapsed (default: false).
	 * @return string HTML output.
	 */
	public static function render_withdrawal_explanation( bool $show_collapsed = false ): string {
		$options     = get_option( 'widerrufsrecht_button_options', array() );
		$explanation = $options['help_withdrawal_explanation'] ?? '';

		// Use default text if no custom text is set
		if ( empty( $explanation ) ) {
			$explanation = self::get_default_withdrawal_explanation();
		}

		if ( empty( $explanation ) ) {
			return '';
		}

		$is_german       = self::is_german_locale();
		$title           = $is_german ? 'Was bedeutet Widerrufsrecht?' : 'What is the right of withdrawal?';
		$collapsed_class = $show_collapsed ? ' collapsed' : '';

		ob_start();
		?>
		<div class="withdrawal-help-section<?php echo esc_attr( $collapsed_class ); ?>">
			<h4 class="help-toggle" onclick="this.parentNode.classList.toggle('collapsed')">
				<span class="help-icon">?</span>
				<?php echo esc_html( $title ); ?>
				<span class="toggle-indicator"></span>
			</h4>
			<div class="help-content">
				<p><?php echo esc_html( $explanation ); ?></p>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Render deadline explanation help text
	 *
	 * @param bool $show_collapsed Whether to show initially collapsed (default: false).
	 * @return string HTML output.
	 */
	public static function render_deadline_explanation( bool $show_collapsed = false ): string {
		$options     = get_option( 'widerrufsrecht_button_options', array() );
		$explanation = $options['help_deadline_explanation'] ?? '';

		// Use default text if no custom text is set
		if ( empty( $explanation ) ) {
			$explanation = self::get_default_deadline_explanation();
		}

		if ( empty( $explanation ) ) {
			return '';
		}

		$is_german       = self::is_german_locale();
		$title           = $is_german ? 'Wie berechnen sich die Fristen?' : 'How are deadlines calculated?';
		$collapsed_class = $show_collapsed ? ' collapsed' : '';

		ob_start();
		?>
		<div class="withdrawal-help-section<?php echo esc_attr( $collapsed_class ); ?>">
			<h4 class="help-toggle" onclick="this.parentNode.classList.toggle('collapsed')">
				<span class="help-icon">⏱</span>
				<?php echo esc_html( $title ); ?>
				<span class="toggle-indicator"></span>
			</h4>
			<div class="help-content">
				<p><?php echo esc_html( $explanation ); ?></p>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Render process explanation help text
	 *
	 * @param bool $show_collapsed Whether to show initially collapsed (default: false).
	 * @return string HTML output.
	 */
	public static function render_process_explanation( bool $show_collapsed = false ): string {
		$options     = get_option( 'widerrufsrecht_button_options', array() );
		$explanation = $options['help_process_explanation'] ?? '';

		// Use default text if no custom text is set
		if ( empty( $explanation ) ) {
			$explanation = self::get_default_process_explanation();
		}

		if ( empty( $explanation ) ) {
			return '';
		}

		$is_german       = self::is_german_locale();
		$title           = $is_german ? 'Wie läuft der Widerrufsprozess ab?' : 'How does the withdrawal process work?';
		$collapsed_class = $show_collapsed ? ' collapsed' : '';

		ob_start();
		?>
		<div class="withdrawal-help-section<?php echo esc_attr( $collapsed_class ); ?>">
			<h4 class="help-toggle" onclick="this.parentNode.classList.toggle('collapsed')">
				<span class="help-icon">→</span>
				<?php echo esc_html( $title ); ?>
				<span class="toggle-indicator"></span>
			</h4>
			<div class="help-content">
				<p><?php echo esc_html( $explanation ); ?></p>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Render all help texts as a collapsible section
	 *
	 * @param bool $show_collapsed Whether to show initially collapsed (default: true).
	 * @return string HTML output.
	 */
	public static function render_all_help_texts( bool $show_collapsed = true ): string {
		$withdrawal_help = self::render_withdrawal_explanation( true );
		$deadline_help   = self::render_deadline_explanation( true );
		$process_help    = self::render_process_explanation( true );

		if ( empty( $withdrawal_help ) && empty( $deadline_help ) && empty( $process_help ) ) {
			return '';
		}

		$is_german       = self::is_german_locale();
		$title           = $is_german ? 'Hilfe & Informationen zum Widerrufsrecht' : 'Help & Information about Withdrawal Rights';
		$collapsed_class = $show_collapsed ? ' collapsed' : '';

		ob_start();
		?>
		<div class="withdrawal-help-container<?php echo esc_attr( $collapsed_class ); ?>">
			<h3 class="help-main-toggle" onclick="this.parentNode.classList.toggle('collapsed')">
				<?php echo esc_html( $title ); ?>
				<span class="toggle-indicator main"></span>
			</h3>
			<div class="help-sections">
				<?php
				echo $withdrawal_help;
				echo $deadline_help;
				echo $process_help;
				?>
			</div>
		</div>
		<style>
			.withdrawal-help-container {
				background: #ffffff;
				border: 1px solid #e5e7eb;
				border-radius: 8px;
				margin: 24px 0;
				overflow: hidden;
				box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
			}
			.withdrawal-help-container.collapsed .help-sections {
				display: none;
			}
			.help-main-toggle {
				margin: 0;
				padding: 16px 20px;
				cursor: pointer;
				background: #f9fafb;
				color: #111827;
				font-size: 16px;
				font-weight: 500;
				display: flex;
				justify-content: space-between;
				align-items: center;
				transition: background-color 0.15s ease;
				border: none;
				border-bottom: 1px solid #e5e7eb;
			}
			.help-main-toggle:hover {
				background: #f3f4f6;
			}
			.help-sections {
				padding: 16px 20px;
				background: white;
			}
			.withdrawal-help-section {
				margin: 12px 0;
				border: 1px solid #e5e7eb;
				border-radius: 6px;
				overflow: hidden;
			}
			.withdrawal-help-section.collapsed .help-content {
				display: none;
			}
			.help-toggle {
				margin: 0;
				padding: 12px 16px;
				cursor: pointer;
				background: #ffffff;
				border: none;
				font-size: 14px;
				font-weight: 500;
				display: flex;
				align-items: center;
				gap: 10px;
				transition: background-color 0.15s ease;
				color: #374151;
				width: 100%;
				text-align: left;
			}
			.help-toggle:hover {
				background: #f9fafb;
			}
			.help-content {
				padding: 16px;
				background: #fafafa;
				border-top: 1px solid #e5e7eb;
				color: #6b7280;
				line-height: 1.5;
			}
			.help-content p {
				margin: 0;
				font-size: 13px;
			}
			.help-icon {
				font-size: 16px;
				width: 20px;
				height: 20px;
				display: flex;
				align-items: center;
				justify-content: center;
				background: #f3f4f6;
				color: #6b7280;
				border-radius: 4px;
				flex-shrink: 0;
			}
			.toggle-indicator {
				margin-left: auto;
			}
			.toggle-indicator::after {
				content: '▼';
				font-size: 14px;
				transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
				color: #64748b;
			}
			.collapsed .toggle-indicator::after {
				transform: rotate(-90deg);
			}
			.collapsed .toggle-indicator.main::after {
				transform: rotate(-90deg);
				color: rgba(255, 255, 255, 0.8);
			}
			.help-main-toggle .toggle-indicator.main::after {
				color: rgba(255, 255, 255, 0.9);
				font-size: 16px;
			}
			
			/* Responsive Design */
			@media (max-width: 768px) {
				.withdrawal-help-container {
					margin: 16px -10px;
					border-radius: 8px;
				}
				.help-main-toggle {
					padding: 16px 20px;
					font-size: 16px;
				}
				.help-sections {
					padding: 0 16px 16px;
				}
				.help-toggle {
					padding: 14px 16px;
					font-size: 14px;
				}
				.help-content {
					padding: 16px;
				}
			}
		</style>
		<?php
		return ob_get_clean();
	}

	/**
	 * Get default withdrawal explanation text
	 *
	 * @return string Default text based on locale.
	 */
	private static function get_default_withdrawal_explanation(): string {
		if ( self::is_german_locale() ) {
			return 'Sie haben das Recht, binnen vierzehn Tagen ohne Angabe von Gründen diesen Vertrag zu widerrufen. Die Widerrufsfrist beträgt vierzehn Tage ab dem Tag des Vertragsschlusses. Um Ihr Widerrufsrecht auszuüben, müssen Sie uns mittels einer eindeutigen Erklärung Ihren Entschluss, diesen Vertrag zu widerrufen, mitteilen.';
		}
		return 'You have the right to withdraw from this contract within fourteen days without giving any reason. The withdrawal period expires fourteen days from the day of the conclusion of the contract. To exercise your right of withdrawal, you must inform us of your decision to withdraw from this contract by means of a clear statement.';
	}

	/**
	 * Get default deadline explanation text
	 *
	 * @return string Default text based on locale.
	 */
	private static function get_default_deadline_explanation(): string {
		if ( self::is_german_locale() ) {
			return 'Die Widerrufsfrist beginnt mit dem Tag des Vertragsschlusses. Sie haben 14 Tage Zeit, um von Ihrem Widerrufsrecht Gebrauch zu machen. Der Widerruf muss innerhalb dieser Frist bei uns eingehen.';
		}
		return 'The withdrawal period begins on the day of the conclusion of the contract. You have 14 days to exercise your right of withdrawal. The withdrawal must be received by us within this period.';
	}

	/**
	 * Get default process explanation text
	 *
	 * @return string Default text based on locale.
	 */
	private static function get_default_process_explanation(): string {
		if ( self::is_german_locale() ) {
			return 'Nach Eingang Ihres Widerrufs werden wir Sie über die Bearbeitung informieren. Bereits geleistete Zahlungen werden Ihnen unverzüglich, spätestens binnen vierzehn Tagen zurückerstattet.';
		}
		return 'After receiving your withdrawal, we will inform you about the processing. Payments already made will be refunded to you immediately, at the latest within fourteen days.';
	}

	/**
	 * Check if current locale is German
	 *
	 * @return bool True if German locale.
	 */
	private static function is_german_locale(): bool {
		return strpos( get_locale(), 'de_' ) === 0;
	}
}