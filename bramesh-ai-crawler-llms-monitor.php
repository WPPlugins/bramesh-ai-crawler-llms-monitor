<?php
/**
 * Plugin Name: Bramesh AI Crawler & llms.txt Monitor
 * Plugin URI:  https://wordpress.org/plugins/bramesh-ai-crawler-llms-monitor/
 * Description: Auto-generates an llms.txt file for AI search engines and logs AI crawler visits (ChatGPT, Claude, Perplexity, Gemini) locally in your dashboard.
 * Version:     1.0.2
 * Author:      Bramesh Bhandari
 * License:     GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: bramesh-ai-crawler-llms-monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BRAMESH_AICM_VERSION', '1.0.2' );
define( 'BRAMESH_AICM_TABLE_SUFFIX', 'bramesh_aicm_bot_logs' );

/**
 * Known AI crawlers mapped to friendly names.
 */
function bramesh_aicm_get_ai_bots() {
	return array(
		'GPTBot'             => 'OpenAI (GPTBot)',
		'OAI-SearchBot'      => 'OpenAI (SearchBot)',
		'ChatGPT-User'       => 'ChatGPT User',
		'ClaudeBot'          => 'Anthropic (ClaudeBot)',
		'Claude-Web'         => 'Anthropic (Claude-Web)',
		'PerplexityBot'      => 'PerplexityBot',
		'Google-Extended'    => 'Google AI (Extended)',
		'Applebot-Extended'  => 'Apple Intelligence',
		'CCBot'              => 'Common Crawl (CCBot)',
		'Bytespider'         => 'ByteDance (Bytespider)',
		'meta-externalagent' => 'Meta AI',
	);
}

/**
 * Activation: create log table and flush rewrite rules for /llms.txt.
 */
function bramesh_aicm_activate() {
	global $wpdb;
	$table_name      = $wpdb->prefix . BRAMESH_AICM_TABLE_SUFFIX;
	$charset_collate = $wpdb->get_charset_collate();

	$sql = "CREATE TABLE {$table_name} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		bot_name varchar(100) NOT NULL,
		user_agent varchar(255) NOT NULL,
		request_uri varchar(255) NOT NULL,
		visited_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY  (id),
		KEY bot_name (bot_name),
		KEY visited_at (visited_at)
	) {$charset_collate};";

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );

	if ( false === get_option( 'bramesh_aicm_include_posts_count' ) ) {
		add_option( 'bramesh_aicm_include_posts_count', 25 );
	}
	if ( false === get_option( 'bramesh_aicm_custom_intro' ) ) {
		add_option( 'bramesh_aicm_custom_intro', '' );
	}

	bramesh_aicm_register_llms_rewrite();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'bramesh_aicm_activate' );

/**
 * Deactivation: flush rewrite rules cleanly.
 */
function bramesh_aicm_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'bramesh_aicm_deactivate' );

/**
 * Register /llms.txt endpoint.
 */
function bramesh_aicm_register_llms_rewrite() {
	add_rewrite_rule( '^llms\.txt$', 'index.php?bramesh_aicm_llms_txt=1', 'top' );
}
add_action( 'init', 'bramesh_aicm_register_llms_rewrite' );

function bramesh_aicm_add_query_vars( $vars ) {
	$vars[] = 'bramesh_aicm_llms_txt';
	return $vars;
}
add_filter( 'query_vars', 'bramesh_aicm_add_query_vars' );

/**
 * Build dynamic /llms.txt Markdown output.
 */
function bramesh_aicm_generate_llms_txt() {
	$site_name = get_bloginfo( 'name' );
	$site_desc = get_bloginfo( 'description' );
	$intro     = trim( (string) get_option( 'bramesh_aicm_custom_intro', '' ) );
	$limit     = absint( get_option( 'bramesh_aicm_include_posts_count', 25 ) );
	if ( $limit < 1 || $limit > 200 ) {
		$limit = 25;
	}

	$lines   = array();
	$lines[] = '# ' . $site_name;
	if ( ! empty( $site_desc ) ) {
		$lines[] = '> ' . $site_desc;
	}
	$lines[] = '';

	if ( ! empty( $intro ) ) {
		$lines[] = $intro;
		$lines[] = '';
	}

	$pages = get_pages(
		array(
			'post_status' => 'publish',
			'sort_column' => 'menu_order,post_title',
			'number'      => 20,
		)
	);
	if ( ! empty( $pages ) ) {
		$lines[] = '## Pages';
		foreach ( $pages as $page ) {
			$url     = get_permalink( $page->ID );
			$title   = wp_strip_all_tags( get_the_title( $page->ID ) );
			$lines[] = '- [' . $title . '](' . $url . ')';
		}
		$lines[] = '';
	}

	$posts = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => $limit,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);
	if ( ! empty( $posts ) ) {
		$lines[] = '## Recent Articles';
		foreach ( $posts as $post ) {
			$url     = get_permalink( $post->ID );
			$title   = wp_strip_all_tags( get_the_title( $post->ID ) );
			$excerpt = wp_strip_all_tags( get_the_excerpt( $post->ID ) );
			$excerpt = preg_replace( '/\s+/', ' ', trim( $excerpt ) );
			if ( ! empty( $excerpt ) ) {
				$excerpt = wp_trim_words( $excerpt, 20, '...' );
				$lines[] = '- [' . $title . '](' . $url . '): ' . $excerpt;
			} else {
				$lines[] = '- [' . $title . '](' . $url . ')';
			}
		}
		$lines[] = '';
	}

	return implode( "\n", $lines );
}

/**
 * Serve /llms.txt and log AI bot visits on frontend requests.
 */
function bramesh_aicm_handle_template_redirect() {
	if ( get_query_var( 'bramesh_aicm_llms_txt' ) ) {
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'X-Robots-Tag: noindex' );
		echo bramesh_aicm_generate_llms_txt(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
		return;
	}

	$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
	if ( empty( $ua ) ) {
		return;
	}

	$matched_bot = '';
	foreach ( bramesh_aicm_get_ai_bots() as $needle => $label ) {
		if ( stripos( $ua, $needle ) !== false ) {
			$matched_bot = $label;
			break;
		}
	}

	if ( empty( $matched_bot ) ) {
		return;
	}

	global $wpdb;
	$table_name = $wpdb->prefix . BRAMESH_AICM_TABLE_SUFFIX;
	$uri        = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';

	$wpdb->insert(
		$table_name,
		array(
			'bot_name'    => $matched_bot,
			'user_agent'  => substr( $ua, 0, 255 ),
			'request_uri' => substr( $uri, 0, 255 ),
			'visited_at'  => current_time( 'mysql' ),
		),
		array( '%s', '%s', '%s', '%s' )
	);
}
add_action( 'template_redirect', 'bramesh_aicm_handle_template_redirect', 1 );

/**
 * Admin menu and settings registration.
 */
function bramesh_aicm_register_admin_menu() {
	add_menu_page(
		__( 'AI Crawler Monitor', 'bramesh-ai-crawler-llms-monitor' ),
		__( 'AI Crawler Monitor', 'bramesh-ai-crawler-llms-monitor' ),
		'manage_options',
		'bramesh-ai-crawler-llms-monitor',
		'bramesh_aicm_render_admin_page',
		'dashicons-visibility',
		81
	);
}
add_action( 'admin_menu', 'bramesh_aicm_register_admin_menu' );

function bramesh_aicm_register_settings() {
	register_setting(
		'bramesh_aicm_settings_group',
		'bramesh_aicm_include_posts_count',
		array(
			'type'              => 'integer',
			'sanitize_callback' => 'absint',
			'default'           => 25,
		)
	);
	register_setting(
		'bramesh_aicm_settings_group',
		'bramesh_aicm_custom_intro',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_textarea_field',
			'default'           => '',
		)
	);
}
add_action( 'admin_init', 'bramesh_aicm_register_settings' );

/**
 * Handle CSV export of AI bot logs.
 */
function bramesh_aicm_handle_export_csv() {
	if ( ! isset( $_POST['bramesh_aicm_export_csv_nonce'] ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['bramesh_aicm_export_csv_nonce'] ) ), 'bramesh_aicm_export_csv' ) ) {
		return;
	}

	global $wpdb;
	$table_name = $wpdb->prefix . BRAMESH_AICM_TABLE_SUFFIX;
	$rows       = $wpdb->get_results(
		"SELECT bot_name, request_uri, user_agent, visited_at FROM {$table_name} ORDER BY visited_at DESC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		ARRAY_A
	);

	$filename = 'ai-bot-logs-' . gmdate( 'Y-m-d' ) . '.csv';

	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="' . $filename . '"' );

	$output = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	fputcsv( $output, array( 'AI Bot', 'URL Crawled', 'User Agent', 'Visited At' ), ',', '"', '\\' );

	if ( ! empty( $rows ) ) {
		foreach ( $rows as $row ) {
			fputcsv(
				$output,
				array(
					$row['bot_name'],
					$row['request_uri'],
					$row['user_agent'],
					$row['visited_at'],
				),
				',',
				'"',
				'\\'
			);
		}
	}

	fclose( $output ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	exit;
}
add_action( 'admin_init', 'bramesh_aicm_handle_export_csv' );

/**
 * Handle manual log clearing.
 */
function bramesh_aicm_handle_clear_logs() {
	if ( ! isset( $_POST['bramesh_aicm_clear_logs_nonce'] ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['bramesh_aicm_clear_logs_nonce'] ) ), 'bramesh_aicm_clear_logs' ) ) {
		return;
	}

	global $wpdb;
	$table_name = $wpdb->prefix . BRAMESH_AICM_TABLE_SUFFIX;
	$wpdb->query( "TRUNCATE TABLE {$table_name}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

	wp_safe_redirect( admin_url( 'admin.php?page=bramesh-ai-crawler-llms-monitor&logs_cleared=1' ) );
	exit;
}
add_action( 'admin_init', 'bramesh_aicm_handle_clear_logs' );

/**
 * Render admin dashboard page.
 */
function bramesh_aicm_render_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	global $wpdb;
	$table_name = $wpdb->prefix . BRAMESH_AICM_TABLE_SUFFIX;

	$total_hits  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table_name}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$top_bots    = $wpdb->get_results(
		"SELECT bot_name, COUNT(*) as hits FROM {$table_name} GROUP BY bot_name ORDER BY hits DESC LIMIT 10" // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	);
	$recent_logs = $wpdb->get_results(
		"SELECT bot_name, request_uri, visited_at FROM {$table_name} ORDER BY visited_at DESC LIMIT 20" // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	);

	$llms_url = home_url( '/llms.txt' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Bramesh AI Crawler & llms.txt Monitor', 'bramesh-ai-crawler-llms-monitor' ); ?></h1>
		<p>
			<?php esc_html_e( 'Your live llms.txt file:', 'bramesh-ai-crawler-llms-monitor' ); ?>
			<a href="<?php echo esc_url( $llms_url ); ?>" target="_blank" rel="noopener noreferrer">
				<code><?php echo esc_html( $llms_url ); ?></code>
			</a>
		</p>

		<details style="max-width:760px; background:#fff; border-left:4px solid #2271b1; padding:10px 14px; margin:12px 0;">
			<summary style="cursor:pointer; font-weight:600;"><?php esc_html_e( 'Using LiteSpeed Cache or Nginx? Quick tip for /llms.txt', 'bramesh-ai-crawler-llms-monitor' ); ?></summary>
			<p style="margin:8px 0 0; color:#50575e;">
				<?php esc_html_e( 'If /llms.txt returns a stale copy or a 404:', 'bramesh-ai-crawler-llms-monitor' ); ?>
			</p>
			<ul style="margin:6px 0 0 18px; list-style:disc; color:#50575e;">
				<li><strong><?php esc_html_e( 'LiteSpeed Cache:', 'bramesh-ai-crawler-llms-monitor' ); ?></strong> <?php esc_html_e( 'Go to Cache -> Excludes -> Do Not Cache URIs and add /llms.txt, then purge cache.', 'bramesh-ai-crawler-llms-monitor' ); ?></li>
				<li><strong><?php esc_html_e( 'Nginx / Static Rewrite:', 'bramesh-ai-crawler-llms-monitor' ); ?></strong> <?php esc_html_e( 'Ensure requests to /llms.txt pass to index.php (try_files $uri $uri/ /index.php?$args;), then re-save Settings -> Permalinks once.', 'bramesh-ai-crawler-llms-monitor' ); ?></li>
			</ul>
		</details>

		<?php if ( isset( $_GET['logs_cleared'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'AI bot logs cleared.', 'bramesh-ai-crawler-llms-monitor' ); ?></p></div>
		<?php endif; ?>

		<div style="display:flex; gap:20px; flex-wrap:wrap; margin:20px 0;">
			<div style="background:#fff; border:1px solid #ccd0d4; padding:16px 24px; min-width:220px;">
				<div style="font-size:13px; color:#646970;"><?php esc_html_e( 'Total AI Bot Crawls Logged', 'bramesh-ai-crawler-llms-monitor' ); ?></div>
				<div style="font-size:32px; font-weight:600; margin-top:6px;"><?php echo esc_html( number_format_i18n( $total_hits ) ); ?></div>
			</div>

			<div style="background:#fff; border:1px solid #ccd0d4; padding:16px 24px; flex:1; min-width:300px;">
				<div style="font-size:13px; color:#646970; margin-bottom:8px;"><?php esc_html_e( 'Top AI Crawlers', 'bramesh-ai-crawler-llms-monitor' ); ?></div>
				<?php if ( empty( $top_bots ) ) : ?>
					<p style="margin:0; color:#646970;"><?php esc_html_e( 'No AI bot visits recorded yet.', 'bramesh-ai-crawler-llms-monitor' ); ?></p>
				<?php else : ?>
					<table class="widefat striped" style="border:0;">
						<tbody>
						<?php foreach ( $top_bots as $bot ) : ?>
							<tr>
								<td><?php echo esc_html( $bot->bot_name ); ?></td>
								<td style="text-align:right; font-weight:600;"><?php echo esc_html( number_format_i18n( $bot->hits ) ); ?></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</div>
		</div>

		<h2><?php esc_html_e( 'llms.txt Settings', 'bramesh-ai-crawler-llms-monitor' ); ?></h2>
		<form method="post" action="options.php" style="max-width:720px; background:#fff; border:1px solid #ccd0d4; padding:16px 20px;">
			<?php settings_fields( 'bramesh_aicm_settings_group' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="bramesh_aicm_custom_intro"><?php esc_html_e( 'Custom Intro (Optional)', 'bramesh-ai-crawler-llms-monitor' ); ?></label></th>
					<td>
						<textarea id="bramesh_aicm_custom_intro" name="bramesh_aicm_custom_intro" rows="3" class="large-text" placeholder="<?php esc_attr_e( 'Short summary telling AI engines what your site is best known for...', 'bramesh-ai-crawler-llms-monitor' ); ?>"><?php echo esc_textarea( get_option( 'bramesh_aicm_custom_intro', '' ) ); ?></textarea>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="bramesh_aicm_include_posts_count"><?php esc_html_e( 'Recent Articles Count', 'bramesh-ai-crawler-llms-monitor' ); ?></label></th>
					<td>
						<input id="bramesh_aicm_include_posts_count" name="bramesh_aicm_include_posts_count" type="number" min="1" max="200" value="<?php echo esc_attr( get_option( 'bramesh_aicm_include_posts_count', 25 ) ); ?>" class="small-text" />
						<p class="description"><?php esc_html_e( 'Number of latest published posts to list in /llms.txt.', 'bramesh-ai-crawler-llms-monitor' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>

		<h2 style="margin-top:28px;"><?php esc_html_e( 'Recent AI Bot Activity', 'bramesh-ai-crawler-llms-monitor' ); ?></h2>
		<table class="widefat striped" style="max-width:960px;">
			<thead>
				<tr>
					<th><?php esc_html_e( 'AI Bot', 'bramesh-ai-crawler-llms-monitor' ); ?></th>
					<th><?php esc_html_e( 'URL Crawled', 'bramesh-ai-crawler-llms-monitor' ); ?></th>
					<th><?php esc_html_e( 'Date / Time', 'bramesh-ai-crawler-llms-monitor' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php if ( empty( $recent_logs ) ) : ?>
				<tr><td colspan="3"><?php esc_html_e( 'Waiting for the first AI bot crawl...', 'bramesh-ai-crawler-llms-monitor' ); ?></td></tr>
			<?php else : ?>
				<?php foreach ( $recent_logs as $log ) : ?>
					<tr>
						<td><strong><?php echo esc_html( $log->bot_name ); ?></strong></td>
						<td><code><?php echo esc_html( $log->request_uri ); ?></code></td>
						<td><?php echo esc_html( $log->visited_at ); ?></td>
					</tr>
				<?php endforeach; ?>
			<?php endif; ?>
			</tbody>
		</table>

		<div style="display:flex; gap:10px; margin-top:14px;">
			<form method="post">
				<?php wp_nonce_field( 'bramesh_aicm_export_csv', 'bramesh_aicm_export_csv_nonce' ); ?>
				<?php submit_button( __( 'Export CSV', 'bramesh-ai-crawler-llms-monitor' ), 'primary', 'submit', false ); ?>
			</form>
			<form method="post">
				<?php wp_nonce_field( 'bramesh_aicm_clear_logs', 'bramesh_aicm_clear_logs_nonce' ); ?>
				<?php submit_button( __( 'Clear Logs', 'bramesh-ai-crawler-llms-monitor' ), 'secondary', 'submit', false ); ?>
			</form>
		</div>
	</div>
	<?php
}