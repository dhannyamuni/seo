<?php
/**
 * SEO Action Audit Log Admin View.
 *
 * @package BlogSpud\AdvancedSEO\Admin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $wpdb;
$table_logs = $wpdb->prefix . 'blogspud_seo_logs';

// Handle clear logs action
if ( isset( $_POST['blogspud_clear_logs'] ) && current_user_can( 'manage_options' ) && check_admin_referer( 'blogspud_clear_logs_action', 'blogspud_nonce' ) ) {
	$table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_logs ) );
	if ( $table_exists === $table_logs ) {
		$wpdb->query( "TRUNCATE TABLE `{$table_logs}`" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}
	echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Audit logs cleared successfully.', 'blogspud-advanced-seo' ) . '</p></div>';
}

// Fetch real recorded logs only (no fabricated fallback entries).
$logs = array();
if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_logs ) ) === $table_logs ) {
	$logs = $wpdb->get_results( "SELECT * FROM `{$table_logs}` ORDER BY created_at DESC LIMIT 100", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}
?>
<div class="wrap blogspud-admin-wrap">
	<div class="blogspud-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; margin-bottom: 20px;">
		<div>
			<h1><?php esc_html_e( 'SEO Action Audit Log', 'blogspud-advanced-seo' ); ?></h1>
			<p class="subtitle"><?php esc_html_e( 'Chronological record of SEO actions taken via WordPress Admin, WP-Cron, and REST API automation.', 'blogspud-advanced-seo' ); ?></p>
		</div>
		<form method="post" onsubmit="return confirm('Clear all recorded audit logs?');">
			<?php wp_nonce_field( 'blogspud_clear_logs_action', 'blogspud_nonce' ); ?>
			<button type="submit" name="blogspud_clear_logs" class="button button-secondary">
				<span class="dashicons dashicons-trash" style="vertical-align: middle;"></span> <?php esc_html_e( 'Clear Audit Log', 'blogspud-advanced-seo' ); ?>
			</button>
		</form>
	</div>

	<div class="blogspud-card" style="background: #fff; border: 1px solid #ccd0d4; border-radius: 8px; padding: 20px;">
		<table class="widefat striped">
			<thead>
				<tr>
					<th style="width: 170px;"><?php esc_html_e( 'Timestamp', 'blogspud-advanced-seo' ); ?></th>
					<th style="width: 180px;"><?php esc_html_e( 'Action Type', 'blogspud-advanced-seo' ); ?></th>
					<th><?php esc_html_e( 'Details & Message', 'blogspud-advanced-seo' ); ?></th>
					<th style="width: 140px;"><?php esc_html_e( 'Source', 'blogspud-advanced-seo' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $logs ) ) : ?>
					<tr>
						<td colspan="4" style="text-align: center; padding: 24px; color: #64748b;">
							<?php esc_html_e( 'No audit events recorded yet. Actions taken via WordPress Admin, WP-Cron, and the REST API will appear here.', 'blogspud-advanced-seo' ); ?>
						</td>
					</tr>
				<?php else : ?>
					<?php foreach ( $logs as $log ) : ?>
						<tr>
							<td><code><?php echo esc_html( $log['created_at'] ); ?></code></td>
							<td>
								<strong style="color: #1d2327;">
									<span class="dashicons dashicons-yes-alt" style="color: #00a32a; font-size: 16px; width: 16px; height: 16px; vertical-align: text-top;"></span>
									<?php echo esc_html( $log['event_type'] ); ?>
								</strong>
							</td>
							<td><?php echo esc_html( $log['message'] ); ?></td>
							<td>
								<span class="badge" style="background: #f0f0f1; padding: 2px 6px; border-radius: 4px; font-size: 11px;">
									<?php echo ! empty( $log['object_id'] ) ? 'Post #' . absint( $log['object_id'] ) : 'Admin UI / API'; ?>
								</span>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
</div>
