<?php
/**
 * Standalone Hybrid Employee Portal Shell (/intranet/).
 *
 * Shared 3-column Base UI for ReAtrium and connected modules (e.g. AIGIS):
 * - Collapsible primary navigation sidebar (with rich hover tooltips)
 * - Aligned 3-column topbar (Page title | Centered global search | Module utility tray + Theme + User menu)
 * - Symmetric 3-column workspace (Left filters/sub-nav | Stretching center stage | Right page tools)
 *
 * @package ReAtrium
 *
 * @var array   $views
 * @var string  $current_view
 * @var string  $company_name
 * @var WP_User $current_user
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$default_logo  = REATRIUM_PLUGIN_URL . 'assets/img/reatrium-logo.svg';
$custom_logo   = esc_url( (string) get_option( 'reatrium_logo_url', '' ) );
$logo_url      = $custom_logo !== '' ? $custom_logo : $default_logo;
$accent_color  = sanitize_hex_color( (string) get_option( 'reatrium_accent_color', '#6c6ff5' ) ) ?: '#6c6ff5';
$active_meta   = $views[ $current_view ] ?? [ 'label' => __( 'Intranet', 'reatrium' ) ];
$user_initials = ReAtrium_Portal::user_initials( $current_user->display_name );
$user_role     = ! empty( $current_user->roles ) ? ucfirst( (string) $current_user->roles[0] ) : __( 'Member', 'reatrium' );

// Collect notifications/alerts from ReAtrium & connected modules (e.g. AIGIS).
$portal_alerts  = [];
$unacked_count  = 0;
if ( ReAtrium_Module_Registry::instance()->is_enabled( 'announcements' ) ) {
	$pinned_waiting = get_posts( [
		'post_type'               => 'reatrium_announce',
		'post_status'             => 'publish',
		'posts_per_page'          => 20,
		'meta_key'                => '_reatrium_pinned',
		'meta_value'              => '1',
		'fields'                  => 'ids',
		'reatrium_internal_query' => true,
	] );
	foreach ( $pinned_waiting as $pid ) {
		$acks = array_map( 'intval', (array) get_post_meta( (int) $pid, '_reatrium_ack_users', true ) );
		if ( ! in_array( (int) $current_user->ID, $acks, true ) ) {
			$unacked_count++;
		}
	}
}
if ( $unacked_count > 0 ) {
	$portal_alerts[] = [
		'module' => __( 'Home & Feed', 'reatrium' ),
		'text'   => sprintf(
			/* translators: %d: number of pinned announcements awaiting acknowledgement */
			_n( '%d pinned announcement requires your acknowledgement.', '%d pinned announcements require your acknowledgement.', $unacked_count, 'reatrium' ),
			$unacked_count
		),
		'url'    => ReAtrium_Portal::portal_url( 'home' ),
	];
}
if ( ReAtrium_AI_Gateway::is_aigis_active() ) {
	$portal_alerts[] = [
		'module' => __( 'AIGIS Governance', 'reatrium' ),
		'text'   => __( 'AI governance active — connectors monitored.', 'reatrium' ),
		'url'    => current_user_can( 'manage_options' ) ? admin_url( 'admin.php?page=reatrium-settings' ) : '',
	];
}
/**
 * Allow ReAtrium or companion modules (e.g. AIGIS) to add alerts to the top-right notifications tray.
 *
 * @param array  $portal_alerts List of [ 'module' => string, 'text' => string, 'url' => string ].
 * @param string $current_view  Current portal view slug.
 */
$portal_alerts = (array) apply_filters( 'reatrium_portal_alerts', $portal_alerts, $current_view );

// Capture Left Rail & Right Rail slots so we know whether to render 3-column or single-stage.
ob_start();
$left_cb = $active_meta['left_callback'] ?? null;
if ( is_callable( $left_cb ) ) {
	call_user_func( $left_cb, $current_view );
}
do_action( 'reatrium_portal_left_rail', $current_view );
$left_rail_html = trim( (string) ob_get_clean() );

ob_start();
$right_cb = $active_meta['right_callback'] ?? null;
if ( is_callable( $right_cb ) ) {
	call_user_func( $right_cb, $current_view );
}
do_action( 'reatrium_portal_right_rail', $current_view );
$right_rail_html = trim( (string) ob_get_clean() );

$body_classes = (array) apply_filters( 'reatrium_portal_body_classes', [ 'reatrium-body' ], $current_view );
$search_nonce = wp_create_nonce( 'reatrium_portal_search' );
$theme_nonce  = wp_create_nonce( 'reatrium_theme_nonce' );
$ajax_url     = admin_url( 'admin-ajax.php' );

$theming_active    = ReAtrium_Module_Registry::instance()->is_enabled( 'theming' );
$theme_presets     = $theming_active ? ReAtrium_Module_Theming::get_presets() : [];
$active_preset     = $theming_active ? ReAtrium_Module_Theming::get_active_preset_slug( (int) $current_user->ID ) : '';
$active_theme_mode = ( $theming_active && isset( $theme_presets[ $active_preset ]['mode'] ) ) ? (string) $theme_presets[ $active_preset ]['mode'] : 'dark';
$allow_theme_pick  = $theming_active ? ReAtrium_Module_Theming::user_switching_allowed() : true;
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?> data-theme="<?php echo esc_attr( $active_theme_mode ); ?>"<?php echo $active_preset !== '' ? ' data-ra-preset="' . esc_attr( $active_preset ) . '"' : ''; ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?php echo esc_html( $active_meta['label'] ); ?> — <?php echo esc_html( $company_name ); ?></title>
	<link rel="icon" type="image/svg+xml" href="<?php echo esc_url( $default_logo ); ?>">
	<?php if ( ! $theming_active ) : ?>
		<script>
			(function(){
				try {
					var t = localStorage.getItem('ra_portal_theme');
					if (t === 'light' || t === 'dark') document.documentElement.setAttribute('data-theme', t);
				} catch (e) {}
			})();
		</script>
	<?php endif; ?>
	<link rel="stylesheet" href="<?php echo esc_url( REATRIUM_PLUGIN_URL . 'assets/css/portal.css?ver=' . REATRIUM_VERSION ); ?>">
	<?php if ( ! $theming_active && strtolower( $accent_color ) !== '#6c6ff5' && strtolower( $accent_color ) !== '#e8420a' ) : ?>
		<style>
			:root, [data-theme="dark"], [data-theme="light"] {
				--ra-accent: <?php echo esc_html( $accent_color ); ?>;
				--ra-accent-hover: <?php echo esc_html( $accent_color ); ?>;
				--ra-accent-soft: color-mix(in srgb, <?php echo esc_html( $accent_color ); ?> 16%, transparent);
			}
		</style>
	<?php endif; ?>
	<?php do_action( 'reatrium_portal_head', $current_view ); ?>
</head>
<body class="<?php echo esc_attr( implode( ' ', array_map( 'sanitize_html_class', $body_classes ) ) ); ?>">
	<div class="ra-backdrop" id="raBackdrop"></div>

	<div class="ra-shell" id="raShell">
		<script>
			(function(){
				try {
					if (localStorage.getItem('ra_sidebar_collapsed') === '1') {
						document.getElementById('raShell').classList.add('is-sidebar-collapsed');
					}
				} catch (e) {}
			})();
		</script>

		<!-- PRIMARY NAVIGATION SIDEBAR (Collapsible, WP Admin style) -->
		<aside class="ra-sidebar" id="raSidebar">
			<div class="ra-brand ra-has-tip">
				<span class="ra-brand-mark">
					<img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( $company_name ); ?>">
				</span>
				<div class="ra-brand-text">
					<div class="ra-brand-title"><?php echo esc_html( $company_name ); ?></div>
					<div class="ra-brand-sub"><?php esc_html_e( 'ReAtrium Intranet', 'reatrium' ); ?></div>
				</div>
				<span class="ra-tip" role="tooltip">
					<span class="ra-tip-title"><?php echo esc_html( $company_name ); ?></span>
					<span class="ra-tip-desc"><?php esc_html_e( 'ReAtrium Intranet Portal', 'reatrium' ); ?></span>
				</span>
			</div>

			<nav class="ra-nav" aria-label="<?php esc_attr_e( 'Intranet Navigation', 'reatrium' ); ?>">
				<?php foreach ( $views as $slug => $item ) : ?>
					<?php
					$url    = ReAtrium_Portal::portal_url( $slug );
					$active = $current_view === $slug ? ' is-active' : '';
					$desc   = (string) ( $item['description'] ?? '' );
					?>
					<a class="ra-nav-link ra-has-tip<?php echo esc_attr( $active ); ?>" href="<?php echo esc_url( $url ); ?>">
						<span class="ra-nav-icon" aria-hidden="true"><?php echo esc_html( $item['icon'] ); ?></span>
						<span class="ra-nav-label"><?php echo esc_html( $item['label'] ); ?></span>
						<span class="ra-tip" role="tooltip">
							<span class="ra-tip-title"><?php echo esc_html( $item['label'] ); ?></span>
							<?php if ( $desc !== '' ) : ?>
								<span class="ra-tip-desc"><?php echo esc_html( $desc ); ?></span>
							<?php endif; ?>
						</span>
					</a>
				<?php endforeach; ?>
			</nav>

			<?php do_action( 'reatrium_portal_sidebar_after_nav', $current_view ); ?>

			<div class="ra-sidebar-footer">
				<a class="ra-footer-link ra-has-tip" href="<?php echo esc_url( home_url( '/' ) ); ?>">
					<span class="ra-nav-icon" aria-hidden="true">←</span>
					<span class="ra-footer-label"><?php esc_html_e( 'Public Website', 'reatrium' ); ?></span>
					<span class="ra-tip" role="tooltip">
						<span class="ra-tip-title"><?php esc_html_e( 'Public Website', 'reatrium' ); ?></span>
						<span class="ra-tip-desc"><?php esc_html_e( 'Return to front-end site', 'reatrium' ); ?></span>
					</span>
				</a>
				<?php if ( current_user_can( 'manage_options' ) ) : ?>
					<a class="ra-footer-link ra-has-tip" href="<?php echo esc_url( admin_url( 'admin.php?page=reatrium-settings' ) ); ?>">
						<span class="ra-nav-icon" aria-hidden="true">⚙</span>
						<span class="ra-footer-label"><?php esc_html_e( 'WP Admin & Settings', 'reatrium' ); ?></span>
						<span class="ra-tip" role="tooltip">
							<span class="ra-tip-title"><?php esc_html_e( 'WP Admin & Settings', 'reatrium' ); ?></span>
							<span class="ra-tip-desc"><?php esc_html_e( 'Manage intranet & AI settings', 'reatrium' ); ?></span>
						</span>
					</a>
				<?php endif; ?>
				<button class="ra-collapse-btn ra-has-tip" id="raCollapseSidebar" type="button" aria-expanded="true" aria-label="<?php esc_attr_e( 'Collapse navigation', 'reatrium' ); ?>">
					<span class="ra-collapse-icon" aria-hidden="true">◀</span>
					<span class="ra-footer-label"><?php esc_html_e( 'Collapse menu', 'reatrium' ); ?></span>
					<span class="ra-tip" role="tooltip">
						<span class="ra-tip-title"><?php esc_html_e( 'Expand menu', 'reatrium' ); ?></span>
						<span class="ra-tip-desc"><?php esc_html_e( 'Show full navigation labels', 'reatrium' ); ?></span>
					</span>
				</button>
			</div>
		</aside>

		<!-- MAIN CANVAS -->
		<main class="ra-main">
			<!-- ALIGNED 3-COLUMN TOPBAR -->
			<header class="ra-topbar">
				<div class="ra-topbar-left">
					<button class="ra-menu-btn" id="raMenuToggle" type="button" aria-label="<?php esc_attr_e( 'Toggle Navigation', 'reatrium' ); ?>">☰</button>
					<h1 class="ra-page-title"><?php echo esc_html( $active_meta['label'] ); ?></h1>
				</div>

				<!-- Centered Whole-Intranet Search Bar -->
				<div class="ra-topbar-center">
					<div class="ra-search" id="raGlobalSearch" data-ajax-url="<?php echo esc_url( $ajax_url ); ?>" data-nonce="<?php echo esc_attr( $search_nonce ); ?>">
						<div class="ra-search-box">
							<span class="ra-search-icon" aria-hidden="true">🔍</span>
							<input
								type="search"
								id="raSearchInput"
								placeholder="<?php esc_attr_e( 'Search intranet (feed, handbook, people, requests)...', 'reatrium' ); ?>"
								autocomplete="off"
								aria-label="<?php esc_attr_e( 'Search intranet', 'reatrium' ); ?>"
							>
							<button class="ra-search-clear" id="raSearchClear" type="button" aria-label="<?php esc_attr_e( 'Clear search', 'reatrium' ); ?>">✕</button>
							<span class="ra-kbd" id="raSearchKbd">Ctrl K</span>
						</div>
						<div class="ra-search-dropdown" id="raSearchDropdown" role="listbox"></div>
					</div>
				</div>

				<!-- Extensible Top-Right Utility Tray: Module Alerts + Theme Toggle + User Menu -->
				<div class="ra-topbar-right">
					<div class="ra-utility-slot" data-slot="topbar-utilities">
						<?php do_action( 'reatrium_portal_topbar_utilities', $current_view ); ?>

						<!-- Module Alerts Popover -->
						<div class="ra-popover-anchor">
							<button class="ra-icon-btn" id="raAlertsBtn" type="button" title="<?php esc_attr_e( 'Notifications & module alerts', 'reatrium' ); ?>" aria-expanded="false">
								<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
									<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
									<path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
								</svg>
								<?php if ( $unacked_count > 0 ) : ?>
									<span class="ra-alert-dot" aria-label="<?php esc_attr_e( 'Unread alerts', 'reatrium' ); ?>"></span>
								<?php endif; ?>
							</button>
							<div class="ra-popover" id="raAlertsMenu" style="min-width:270px;">
								<div class="ra-popover-head">
									<div class="ra-popover-name"><?php esc_html_e( 'Notifications & Alerts', 'reatrium' ); ?></div>
									<div class="ra-popover-sub">
										<?php echo ReAtrium_AI_Gateway::is_ai_available() ? esc_html__( 'WP 7+ AI Ready', 'reatrium' ) : esc_html__( 'AI Connector Needed', 'reatrium' ); ?>
										<?php if ( ReAtrium_AI_Gateway::is_aigis_active() ) : ?>
											· <?php esc_html_e( 'AIGIS Governed', 'reatrium' ); ?>
										<?php endif; ?>
									</div>
								</div>
								<?php if ( empty( $portal_alerts ) ) : ?>
									<div class="ra-alert-item">
										<span><?php esc_html_e( 'You are all caught up.', 'reatrium' ); ?></span>
									</div>
								<?php else : ?>
									<?php foreach ( $portal_alerts as $alert ) : ?>
										<?php $alert_url = (string) ( $alert['url'] ?? '' ); ?>
										<?php if ( $alert_url !== '' ) : ?>
											<a class="ra-alert-item" href="<?php echo esc_url( $alert_url ); ?>">
												<span class="ra-alert-tag"><?php echo esc_html( $alert['module'] ); ?></span>
												<span><?php echo esc_html( $alert['text'] ); ?></span>
											</a>
										<?php else : ?>
											<div class="ra-alert-item">
												<span class="ra-alert-tag"><?php echo esc_html( $alert['module'] ); ?></span>
												<span><?php echo esc_html( $alert['text'] ); ?></span>
											</div>
										<?php endif; ?>
									<?php endforeach; ?>
								<?php endif; ?>
							</div>
						</div>

						<!-- Theme Picker (when Theming module is active) or Quick Dark/Light Toggle -->
						<?php if ( $allow_theme_pick ) : ?>
							<?php if ( $theming_active && ! empty( $theme_presets ) ) : ?>
								<div class="ra-popover-anchor">
									<button class="ra-icon-btn" id="raThemePickerBtn" type="button" title="<?php esc_attr_e( 'Switch portal theme', 'reatrium' ); ?>" aria-expanded="false" aria-haspopup="menu">
										<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
											<circle cx="12" cy="12" r="9"></circle>
											<path d="M12 3a9 9 0 0 1 0 18z" fill="currentColor"></path>
										</svg>
									</button>
									<div class="ra-popover" id="raThemeMenu" role="menu" data-ajax-url="<?php echo esc_url( $ajax_url ); ?>" data-nonce="<?php echo esc_attr( $theme_nonce ); ?>">
										<div class="ra-popover-head">
											<div class="ra-popover-name"><?php esc_html_e( 'Appearance', 'reatrium' ); ?></div>
											<div class="ra-popover-sub"><?php esc_html_e( 'Choose your portal theme', 'reatrium' ); ?></div>
										</div>
										<?php foreach ( $theme_presets as $slug => $preset ) : ?>
											<?php $is_current = $slug === $active_preset; ?>
											<button
												class="ra-menu-item ra-theme-option<?php echo $is_current ? ' is-active' : ''; ?>"
												type="button"
												role="menuitemradio"
												aria-checked="<?php echo $is_current ? 'true' : 'false'; ?>"
												data-ra-set-preset="<?php echo esc_attr( $slug ); ?>"
												data-ra-set-mode="<?php echo esc_attr( $preset['mode'] ?? 'dark' ); ?>"
											>
												<span style="display:inline-flex;align-items:center;gap:8px;">
													<span class="ra-swatch-group" aria-hidden="true">
														<?php foreach ( (array) ( $preset['swatches'] ?? [] ) as $hex ) : ?>
															<span class="ra-swatch" style="background:<?php echo esc_attr( $hex ); ?>;"></span>
														<?php endforeach; ?>
													</span>
													<span><?php echo esc_html( $preset['label'] ); ?></span>
												</span>
												<span class="ra-theme-check" aria-hidden="true"><?php echo $is_current ? '✓' : ''; ?></span>
											</button>
										<?php endforeach; ?>
									</div>
								</div>
							<?php else : ?>
								<button class="ra-icon-btn" id="raThemeToggle" type="button" title="<?php esc_attr_e( 'Switch dark / light theme', 'reatrium' ); ?>" aria-label="<?php esc_attr_e( 'Switch theme', 'reatrium' ); ?>">
									<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
										<circle cx="12" cy="12" r="9"></circle>
										<path d="M12 3a9 9 0 0 1 0 18z" fill="currentColor"></path>
									</svg>
								</button>
							<?php endif; ?>
						<?php endif; ?>
					</div>

					<!-- User Avatar & User Menu -->
					<div class="ra-popover-anchor">
						<button class="ra-avatar-btn" id="raUserBtn" type="button" title="<?php echo esc_attr( $current_user->display_name ); ?>" aria-expanded="false" aria-haspopup="menu">
							<?php echo esc_html( $user_initials ); ?>
						</button>
						<div class="ra-popover" id="raUserMenu" role="menu">
							<div class="ra-popover-head">
								<div class="ra-popover-name"><?php echo esc_html( $current_user->display_name ); ?></div>
								<div class="ra-popover-sub"><?php echo esc_html( $user_role . ' · ' . $company_name ); ?></div>
							</div>
							<?php if ( isset( $views['directory'] ) ) : ?>
								<a class="ra-menu-item" href="<?php echo esc_url( ReAtrium_Portal::portal_url( 'directory' ) ); ?>" role="menuitem">
									<span>👤 <?php esc_html_e( 'My Directory Profile', 'reatrium' ); ?></span>
								</a>
							<?php endif; ?>
							<?php if ( current_user_can( 'manage_options' ) ) : ?>
								<a class="ra-menu-item" href="<?php echo esc_url( admin_url( 'admin.php?page=reatrium-settings' ) ); ?>" role="menuitem">
									<span>⚙ <?php esc_html_e( 'WP Admin & Settings', 'reatrium' ); ?></span>
								</a>
							<?php endif; ?>
							<?php if ( $allow_theme_pick && ! $theming_active ) : ?>
								<button class="ra-menu-item" id="raThemeMenuAction" type="button" role="menuitem">
									<span>🌗 <?php esc_html_e( 'Switch Theme', 'reatrium' ); ?></span>
								</button>
							<?php endif; ?>
							<div class="ra-filter-divider" style="margin:4px 6px;"></div>
							<a class="ra-menu-item is-danger" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>" role="menuitem">
								<span>↪ <?php esc_html_e( 'Log out', 'reatrium' ); ?></span>
							</a>
						</div>
					</div>
				</div>
			</header>

			<!-- THREE-COLUMN CORE WORKSPACE -->
			<div class="ra-workspace">
				<!-- COLUMN 1: LEFT RAIL (Filters & Section Sub-Navigation) -->
				<aside class="ra-rail-left" data-slot="left-rail" aria-label="<?php esc_attr_e( 'Section Navigation & Filters', 'reatrium' ); ?>">
					<?php echo $left_rail_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</aside>

				<!-- COLUMN 2: CENTER STAGE (Stretching Main Content) -->
				<section class="ra-stage" data-slot="main-content">
					<?php do_action( 'reatrium_portal_before_content', $current_view ); ?>
					<?php
					$callback = $active_meta['callback'] ?? null;
					if ( is_callable( $callback ) ) {
						call_user_func( $callback, $current_view );
					} else {
						?>
						<div class="ra-widget">
							<h2 style="margin:0;font-size:16px;"><?php echo esc_html( sprintf( __( 'Welcome to %s Intranet', 'reatrium' ), $company_name ) ); ?></h2>
							<p class="ra-widget-desc"><?php esc_html_e( 'Your employee portal is active and isolated from the public website. Use the navigation menu to access enabled intranet modules.', 'reatrium' ); ?></p>
						</div>
						<?php
					}
					?>
					<?php do_action( 'reatrium_portal_after_content', $current_view ); ?>
				</section>

				<!-- COLUMN 3: RIGHT RAIL (Section Tools & Module Widgets) -->
				<aside class="ra-rail-right" data-slot="right-rail" aria-label="<?php esc_attr_e( 'Section Tools', 'reatrium' ); ?>">
					<?php echo $right_rail_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</aside>
			</div>
		</main>
	</div>

	<script src="<?php echo esc_url( REATRIUM_PLUGIN_URL . 'assets/js/portal.js?ver=' . REATRIUM_VERSION ); ?>"></script>
</body>
</html>
