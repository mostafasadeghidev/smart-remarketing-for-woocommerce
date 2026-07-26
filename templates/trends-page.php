<?php
/**
 * Trends tab template — pure SVG charts, no external libraries.
 *
 * $trends (date => counts) and $segments are prepared by
 * Advanced_Reports_Page::render_trends_tab().
 *
 * @package Advanced_Reports
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are local to the including controller method, not globals; the short ar_ prefix avoids collisions.
?>

<div class="wrap advanced-reports-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Smart Remarketing for WooCommerce', 'smart-remarketing-for-woocommerce' ); ?></h1>

	<?php Advanced_Reports_Page::render_tabs( 'trends' ); ?>

	<div class="advanced-reports-header">
		<p class="description"><?php esc_html_e( 'Daily history of segment sizes. Data is recorded once per day.', 'smart-remarketing-for-woocommerce' ); ?></p>
	</div>

	<?php if ( count( $trends ) >= 2 ) : ?>
		<div class="ar-trends-grid">
			<?php foreach ( $segments as $ar_seg_key => $ar_seg_label ) : ?>
				<?php
				$ar_values = array();
				foreach ( $trends as $ar_counts ) {
					$ar_values[] = isset( $ar_counts[ $ar_seg_key ] ) ? (int) $ar_counts[ $ar_seg_key ] : 0;
				}

				$ar_max   = max( $ar_values );
				$ar_min   = min( $ar_values );
				$ar_range = max( 1, $ar_max - $ar_min );
				$ar_w     = 560;
				$ar_h     = 120;
				$ar_pad   = 8;
				$ar_n     = count( $ar_values );

				$ar_points = array();
				foreach ( $ar_values as $ar_i => $ar_v ) {
					$ar_x        = $ar_pad + ( $ar_i / max( 1, $ar_n - 1 ) ) * ( $ar_w - 2 * $ar_pad );
					$ar_y        = $ar_pad + ( 1 - ( ( $ar_v - $ar_min ) / $ar_range ) ) * ( $ar_h - 2 * $ar_pad );
					$ar_points[] = round( $ar_x, 1 ) . ',' . round( $ar_y, 1 );
				}
				?>
				<div class="ar-trend-card">
					<h3>
						<?php echo esc_html( $ar_seg_label ); ?>
						<span class="ar-trend-current"><?php echo esc_html( number_format_i18n( end( $ar_values ) ) ); ?></span>
					</h3>
					<svg viewBox="0 0 <?php echo (int) $ar_w; ?> <?php echo (int) $ar_h; ?>" preserveAspectRatio="none" role="img"
						aria-label="<?php echo esc_attr( $ar_seg_label ); ?>">
						<polyline fill="none" stroke="#2271b1" stroke-width="2"
							points="<?php echo esc_attr( implode( ' ', $ar_points ) ); ?>"></polyline>
					</svg>
					<p class="description">
						<?php echo esc_html( number_format_i18n( $ar_min ) ); ?> – <?php echo esc_html( number_format_i18n( $ar_max ) ); ?>
					</p>
				</div>
			<?php endforeach; ?>
		</div>
	<?php else : ?>
		<div class="advanced-reports-empty">
			<div class="empty-state">
				<span class="dashicons dashicons-chart-line"></span>
				<h3><?php esc_html_e( 'Trends', 'smart-remarketing-for-woocommerce' ); ?></h3>
				<p><?php esc_html_e( 'No trend data yet. Counts are recorded daily — check back tomorrow.', 'smart-remarketing-for-woocommerce' ); ?></p>
			</div>
		</div>
	<?php endif; ?>
</div>
