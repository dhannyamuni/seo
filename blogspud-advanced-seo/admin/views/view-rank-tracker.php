<?php
/**
 * Keyword Rank Tracker View.
 *
 * @package BlogSpud\AdvancedSEO\Admin
 */

use BlogSpud\AdvancedSEO\Rank_Tracker;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$keywords = Rank_Tracker::get_all();
?>
<div class="wrap blogspud-admin-wrap">
	<div class="blogspud-header">
		<div class="blogspud-brand">
			<h1><?php esc_html_e( 'Keyword Rank Tracking Engine', 'blogspud-advanced-seo' ); ?></h1>
			<p class="subtitle"><?php esc_html_e( 'Monitor organic search visibility for high-priority Tiruppur garment, textile, and regional job queries', 'blogspud-advanced-seo' ); ?></p>
		</div>
	</div>

	<!-- Add Keyword to Tracker Form -->
	<div class="blogspud-card">
		<h2><?php esc_html_e( 'Track New Keyword', 'blogspud-advanced-seo' ); ?></h2>
		<form id="blogspud-add-keyword-form">
			<div class="blogspud-form-row">
				<div class="blogspud-form-col">
					<label for="new_kw_text"><strong><?php esc_html_e( 'Search Query / Keyword', 'blogspud-advanced-seo' ); ?></strong></label>
					<input type="text" id="new_kw_text" placeholder="e.g. Garment Merchandiser Jobs in Tiruppur" class="large-text" required />
				</div>
				<div class="blogspud-form-col">
					<label for="new_kw_target"><strong><?php esc_html_e( 'Target Ranking URL', 'blogspud-advanced-seo' ); ?></strong></label>
					<input type="url" id="new_kw_target" placeholder="https://blogspud.com/jobs/garment-merchandiser/" class="large-text" required />
				</div>
				<div class="blogspud-form-col-btn">
					<button type="submit" class="button button-primary" id="btn-add-kw"><?php esc_html_e( 'Start Tracking', 'blogspud-advanced-seo' ); ?></button>
				</div>
			</div>
		</form>
	</div>

	<!-- Tracked Keywords Table -->
	<div class="blogspud-card">
		<h2><?php esc_html_e( 'Active Keyword Trackers', 'blogspud-advanced-seo' ); ?></h2>
		<?php if ( empty( $keywords ) ) : ?>
			<p class="empty-state"><?php esc_html_e( 'No keywords currently tracked. Add your first primary keyword above.', 'blogspud-advanced-seo' ); ?></p>
		<?php else : ?>
			<table class="widefat striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Keyword Query', 'blogspud-advanced-seo' ); ?></th>
						<th><?php esc_html_e( 'Country', 'blogspud-advanced-seo' ); ?></th>
						<th><?php esc_html_e( 'Device', 'blogspud-advanced-seo' ); ?></th>
						<th><?php esc_html_e( 'Current Position', 'blogspud-advanced-seo' ); ?></th>
						<th><?php esc_html_e( 'Previous', 'blogspud-advanced-seo' ); ?></th>
						<th><?php esc_html_e( 'Best', 'blogspud-advanced-seo' ); ?></th>
						<th><?php esc_html_e( 'Target URL', 'blogspud-advanced-seo' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $keywords as $kw ) : ?>
						<tr>
							<td><strong><?php echo esc_html( $kw->keyword ); ?></strong></td>
							<td><span class="badge"><?php echo esc_html( $kw->country ); ?></span></td>
							<td><code><?php echo esc_html( $kw->device ); ?></code></td>
							<td>
								<?php if ( ! empty( $kw->current_position ) ) : ?>
									<span class="rank-badge pos-<?php echo esc_attr( $kw->current_position <= 3 ? 'top' : 'normal' ); ?>">#<?php echo esc_html( $kw->current_position ); ?></span>
								<?php else : ?>
									<span class="rank-badge pos-pending"><?php esc_html_e( 'Pending', 'blogspud-advanced-seo' ); ?></span>
								<?php endif; ?>
							</td>
							<td><?php echo ! empty( $kw->previous_position ) ? '#' . esc_html( $kw->previous_position ) : '—'; ?></td>
							<td><?php echo ! empty( $kw->best_position ) ? '#' . esc_html( $kw->best_position ) : '—'; ?></td>
							<td><a href="<?php echo esc_url( $kw->target_url ); ?>" target="_blank"><?php echo esc_html( wp_parse_url( $kw->target_url, PHP_URL_PATH ) ?: $kw->target_url ); ?></a></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>

		<div class="blogspud-disclaimer">
			<span class="dashicons dashicons-info"></span>
			<p>
				<strong><?php esc_html_e( 'Search Engine Transparency Disclaimer:', 'blogspud-advanced-seo' ); ?></strong>
				<?php esc_html_e( 'Keyword rankings fluctuate continuously due to algorithm updates, personalized search signals, and location factors. BlogSpud Advanced SEO Pro provides performance tracking tools without guaranteeing specific ranking outcomes.', 'blogspud-advanced-seo' ); ?>
			</p>
		</div>
	</div>
</div>
