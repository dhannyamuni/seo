<?php
/**
 * Redirect Manager & 404 Monitor View.
 *
 * @package BlogSpud\AdvancedSEO\Admin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $wpdb;

$redirects = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}blogspud_redirects ORDER BY id DESC LIMIT 50" );
$errors_404 = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}blogspud_404 WHERE is_ignored = 0 ORDER BY hit_count DESC LIMIT 50" );
?>
<div class="wrap blogspud-admin-wrap">
	<div class="blogspud-header">
		<div class="blogspud-brand">
			<h1><?php esc_html_e( 'Redirections Manager & 404 Error Monitor', 'blogspud-advanced-seo' ); ?></h1>
			<p class="subtitle"><?php esc_html_e( 'Safely manage 301/302 redirects with automatic loop detection, chain prevention, and 404 intelligence', 'blogspud-advanced-seo' ); ?></p>
		</div>
	</div>

	<!-- Add Redirection Card -->
	<div class="blogspud-card">
		<h2><?php esc_html_e( 'Add New Redirect Rule', 'blogspud-advanced-seo' ); ?></h2>
		<form id="blogspud-add-redirect-form">
			<div class="blogspud-form-row">
				<div class="blogspud-form-col">
					<label for="new_redirect_source"><strong><?php esc_html_e( 'Source URL / Path', 'blogspud-advanced-seo' ); ?></strong></label>
					<input type="text" id="new_redirect_source" placeholder="/old-job-url/ or /expired-category/*" class="large-text" required />
				</div>
				<div class="blogspud-form-col">
					<label for="new_redirect_target"><strong><?php esc_html_e( 'Target Destination URL', 'blogspud-advanced-seo' ); ?></strong></label>
					<input type="text" id="new_redirect_target" placeholder="/new-job-url/ or https://blogspud.com/jobs/" class="large-text" required />
				</div>
				<div class="blogspud-form-col-sm">
					<label for="new_redirect_type"><strong><?php esc_html_e( 'Status Code', 'blogspud-advanced-seo' ); ?></strong></label>
					<select id="new_redirect_type">
						<option value="301"><?php esc_html_e( '301 Permanent', 'blogspud-advanced-seo' ); ?></option>
						<option value="302"><?php esc_html_e( '302 Temporary', 'blogspud-advanced-seo' ); ?></option>
						<option value="307"><?php esc_html_e( '307 Temporary', 'blogspud-advanced-seo' ); ?></option>
						<option value="308"><?php esc_html_e( '308 Permanent', 'blogspud-advanced-seo' ); ?></option>
					</select>
				</div>
				<div class="blogspud-form-col-btn">
					<button type="submit" class="button button-primary" id="btn-add-redirect"><?php esc_html_e( 'Add Redirect', 'blogspud-advanced-seo' ); ?></button>
				</div>
			</div>
			<p class="description"><?php esc_html_e( 'Loop detection will automatically verify destinations and block circular chains.', 'blogspud-advanced-seo' ); ?></p>
		</form>
	</div>

	<div class="blogspud-grid-2col">
		<!-- Active Redirects List -->
		<div class="blogspud-card">
			<h2><?php esc_html_e( 'Active Redirections', 'blogspud-advanced-seo' ); ?></h2>
			<?php if ( empty( $redirects ) ) : ?>
				<p class="empty-state"><?php esc_html_e( 'No active redirects defined yet.', 'blogspud-advanced-seo' ); ?></p>
			<?php else : ?>
				<table class="widefat striped">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Source', 'blogspud-advanced-seo' ); ?></th>
							<th><?php esc_html_e( 'Target', 'blogspud-advanced-seo' ); ?></th>
							<th><?php esc_html_e( 'Type', 'blogspud-advanced-seo' ); ?></th>
							<th><?php esc_html_e( 'Hits', 'blogspud-advanced-seo' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $redirects as $r ) : ?>
							<tr>
								<td><code><?php echo esc_html( $r->source_url ); ?></code></td>
								<td><a href="<?php echo esc_url( $r->target_url ); ?>" target="_blank"><?php echo esc_html( $r->target_url ); ?></a></td>
								<td><span class="badge"><?php echo esc_html( $r->redirect_type ); ?></span></td>
								<td><strong><?php echo esc_html( number_format_i18n( $r->hit_count ) ); ?></strong></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>

		<!-- 404 Monitor List -->
		<div class="blogspud-card">
			<h2><?php esc_html_e( 'Logged 404 Errors', 'blogspud-advanced-seo' ); ?></h2>
			<?php if ( empty( $errors_404 ) ) : ?>
				<p class="empty-state"><?php esc_html_e( 'No 404 errors logged. Your site URLs are healthy.', 'blogspud-advanced-seo' ); ?></p>
			<?php else : ?>
				<table class="widefat striped">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Missing URL', 'blogspud-advanced-seo' ); ?></th>
							<th><?php esc_html_e( 'Hits', 'blogspud-advanced-seo' ); ?></th>
							<th><?php esc_html_e( 'Last Seen', 'blogspud-advanced-seo' ); ?></th>
							<th><?php esc_html_e( 'Action', 'blogspud-advanced-seo' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $errors_404 as $err ) : ?>
							<tr id="row-404-<?php echo esc_attr( $err->id ); ?>">
								<td><code><?php echo esc_html( $err->url ); ?></code></td>
								<td><strong><?php echo esc_html( number_format_i18n( $err->hit_count ) ); ?></strong></td>
								<td><?php echo esc_html( human_time_diff( strtotime( $err->last_seen ) ) ); ?> ago</td>
								<td>
									<button type="button" class="button button-small btn-convert-404" data-url="<?php echo esc_attr( $err->url ); ?>"><?php esc_html_e( 'Redirect', 'blogspud-advanced-seo' ); ?></button>
									<button type="button" class="button button-small btn-ignore-404" data-id="<?php echo esc_attr( $err->id ); ?>"><?php esc_html_e( 'Ignore', 'blogspud-advanced-seo' ); ?></button>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
	</div>
</div>
