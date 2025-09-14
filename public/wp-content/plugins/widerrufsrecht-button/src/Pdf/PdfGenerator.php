<?php
/**
 * PDF Generator for withdrawal forms
 *
 * @package DKT\Widerrufsrecht\Pdf
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Pdf;

use DKT\Widerrufsrecht\Helpers\WithdrawalValidator;

class PdfGenerator {

	/**
	 * Generate withdrawal form PDF
	 *
	 * @param array $data Form data including order info and customer details.
	 * @return string PDF content.
	 */
	public function generate_withdrawal_form( array $data ): string {
		// Load TCPDF if not already available
		if ( ! class_exists( 'TCPDF' ) ) {
			$this->load_tcpdf();
		}

		// Create PDF instance
		$pdf = new \TCPDF( 'P', 'mm', 'A4', true, 'UTF-8', false );
		
		// Set document information
		$pdf->SetCreator( 'Widerrufsrecht Button Plugin' );
		$pdf->SetAuthor( get_bloginfo( 'name' ) );
		$pdf->SetTitle( 'Widerrufsformular' );
		$pdf->SetSubject( 'Widerruf nach EU-Richtlinie 2023/2673' );

		// Remove default header/footer
		$pdf->setPrintHeader( false );
		$pdf->setPrintFooter( false );

		// Set margins
		$pdf->SetMargins( 20, 20, 20 );
		$pdf->SetAutoPageBreak( true, 20 );

		// Add page
		$pdf->AddPage();

		// Set font
		$pdf->SetFont( 'helvetica', '', 11 );

		// Generate content
		$html_content = $this->generate_pdf_content( $data );
		
		// Write HTML to PDF
		$pdf->writeHTML( $html_content, true, false, true, false, '' );

		// Return PDF as string
		return $pdf->Output( '', 'S' );
	}

	/**
	 * Load TCPDF library
	 */
	private function load_tcpdf(): void {
		// For now, we'll use HTML fallback since TCPDF is not included in WordPress by default
		// In production, you would install TCPDF via Composer or include it manually
		throw new \Exception( 'PDF generation not available. Using HTML fallback.' );
	}

	/**
	 * Generate PDF content HTML
	 *
	 * @param array $data Form data.
	 * @return string HTML content for PDF.
	 */
	private function generate_pdf_content( array $data ): string {
		$options = get_option( 'widerrufsrecht_button_options', array() );
		$return_address = WithdrawalValidator::get_return_address_data();
		
		ob_start();
		?>
		<style>
			body { font-family: Arial, sans-serif; font-size: 11pt; line-height: 1.4; }
			.header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #333; padding-bottom: 15px; }
			.header h1 { font-size: 16pt; margin: 0; color: #333; }
			.section { margin-bottom: 25px; }
			.section h2 { font-size: 13pt; color: #333; border-bottom: 1px solid #ccc; padding-bottom: 5px; margin-bottom: 15px; }
			.field { margin-bottom: 12px; }
			.field label { font-weight: bold; display: inline-block; width: 120px; }
			.field-line { border-bottom: 1px solid #666; display: inline-block; min-width: 200px; margin-left: 10px; }
			.checkbox { width: 12px; height: 12px; border: 1px solid #333; display: inline-block; margin-right: 8px; }
			.legal-text { font-size: 10pt; margin: 20px 0; padding: 15px; background-color: #f5f5f5; border: 1px solid #ddd; }
			.signature-area { margin-top: 40px; }
			.signature-line { border-bottom: 1px solid #333; width: 200px; display: inline-block; margin: 0 20px; }
			.footer { margin-top: 30px; font-size: 9pt; color: #666; text-align: center; }
		</style>

		<div class="header">
			<h1>WIDERRUFSFORMULAR</h1>
			<p>gemäß EU-Richtlinie 2023/2673</p>
		</div>

		<div class="section">
			<h2>An (Unternehmen):</h2>
			<div style="background: #f9f9f9; padding: 15px; border: 1px solid #ddd;">
				<?php echo nl2br( esc_html( $return_address['return_address_formatted'] ) ); ?>
				<?php if ( ! empty( $options['contact_email'] ) ): ?>
					<br><strong>E-Mail:</strong> <?php echo esc_html( $options['contact_email'] ); ?>
				<?php endif; ?>
				<?php if ( ! empty( $options['contact_phone'] ) ): ?>
					<br><strong>Telefon:</strong> <?php echo esc_html( $options['contact_phone'] ); ?>
				<?php endif; ?>
			</div>
		</div>

		<div class="section">
			<h2>Verbraucher (Kunde):</h2>
			<div class="field">
				<label>Name:</label>
				<span class="field-line"><?php echo isset( $data['customer_name'] ) ? esc_html( $data['customer_name'] ) : ''; ?></span>
			</div>
			<div class="field">
				<label>Anschrift:</label>
				<span class="field-line"><?php echo isset( $data['customer_address'] ) ? esc_html( $data['customer_address'] ) : ''; ?></span>
			</div>
			<div class="field">
				<label></label>
				<span class="field-line"></span>
			</div>
			<div class="field">
				<label>E-Mail:</label>
				<span class="field-line"><?php echo isset( $data['customer_email'] ) ? esc_html( $data['customer_email'] ) : ''; ?></span>
			</div>
		</div>

		<?php if ( isset( $data['order_id'] ) && $data['order_id'] ): ?>
		<div class="section">
			<h2>Bestellinformationen:</h2>
			<div class="field">
				<label>Bestellnummer:</label>
				<span class="field-line"><?php echo esc_html( $data['order_id'] ); ?></span>
			</div>
			<?php if ( isset( $data['order_date'] ) ): ?>
			<div class="field">
				<label>Bestelldatum:</label>
				<span class="field-line"><?php echo esc_html( $data['order_date'] ); ?></span>
			</div>
			<?php endif; ?>
		</div>
		<?php endif; ?>

		<div class="legal-text">
			<p><strong>Hiermit widerrufe(n) ich/wir (*) den von mir/uns (*) abgeschlossenen Vertrag über den Kauf der folgenden Waren (*)/ die Erbringung der folgenden Dienstleistung (*):</strong></p>
			
			<?php if ( isset( $data['order_items'] ) && is_array( $data['order_items'] ) ): ?>
				<div style="margin: 15px 0;">
					<?php foreach ( $data['order_items'] as $item ): ?>
						<div>• <?php echo esc_html( $item ); ?></div>
					<?php endforeach; ?>
				</div>
			<?php else: ?>
				<div style="border-bottom: 1px solid #666; height: 40px; margin: 15px 0;"></div>
			<?php endif; ?>

			<p style="margin-top: 20px;">
				<span class="checkbox"></span> 
				<strong>bestellt am (*) / erhalten am (*):</strong>
				<span class="field-line" style="width: 150px;"></span>
			</p>
		</div>

		<?php if ( isset( $data['withdrawal_reason'] ) && $data['withdrawal_reason'] ): ?>
		<div class="section">
			<h2>Grund des Widerrufs (optional):</h2>
			<div style="border: 1px solid #ccc; padding: 10px; min-height: 50px;">
				<?php echo nl2br( esc_html( $data['withdrawal_reason'] ) ); ?>
			</div>
		</div>
		<?php else: ?>
		<div class="section">
			<h2>Grund des Widerrufs (optional):</h2>
			<div style="border: 1px solid #ccc; min-height: 60px;"></div>
		</div>
		<?php endif; ?>

		<div class="signature-area">
			<div class="field">
				<label>Ort, Datum:</label>
				<span class="signature-line"></span>
			</div>
			<br><br>
			<div class="field">
				<label>Unterschrift:</label>
				<span class="signature-line"></span>
			</div>
		</div>

		<div class="footer">
			<p>(*) Unzutreffendes streichen.</p>
			<p style="margin-top: 15px;">
				<strong>Wichtiger Hinweis:</strong> Zur Wahrung der Widerrufsfrist reicht es aus, 
				dass Sie die Mitteilung über die Ausübung des Widerrufsrechts vor Ablauf der 
				Widerrufsfrist absenden.
			</p>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Generate and serve PDF download
	 *
	 * @param array $data Form data.
	 * @param string $filename Optional filename.
	 */
	public function serve_pdf_download( array $data, string $filename = 'widerrufsformular.pdf' ): void {
		try {
			$pdf_content = $this->generate_withdrawal_form( $data );
			
			// Set headers for PDF download
			header( 'Content-Type: application/pdf' );
			header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $filename ) . '"' );
			header( 'Content-Length: ' . strlen( $pdf_content ) );
			header( 'Cache-Control: private, max-age=0, must-revalidate' );
			header( 'Pragma: public' );
			
			echo $pdf_content;
			exit;
			
		} catch ( \Exception $e ) {
			// Fallback: Generate simple HTML version for printing
			$this->serve_html_fallback( $data );
		}
	}

	/**
	 * Serve HTML fallback if PDF generation fails
	 *
	 * @param array $data Form data.
	 */
	private function serve_html_fallback( array $data ): void {
		$html_content = $this->generate_pdf_content( $data );
		
		header( 'Content-Type: text/html; charset=UTF-8' );
		?>
		<!DOCTYPE html>
		<html lang="de">
		<head>
			<meta charset="UTF-8">
			<meta name="viewport" content="width=device-width, initial-scale=1.0">
			<title>Widerrufsformular</title>
			<style>
				body { max-width: 800px; margin: 0 auto; padding: 20px; }
				@media print { body { margin: 0; } }
			</style>
		</head>
		<body>
			<?php echo $html_content; ?>
			<script>
				// Auto-print when opened
				window.onload = function() {
					setTimeout(function() { window.print(); }, 500);
				};
			</script>
		</body>
		</html>
		<?php
		exit;
	}
}