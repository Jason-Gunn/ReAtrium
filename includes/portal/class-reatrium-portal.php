<?php
/**
 * Hybrid Frontend Intranet Portal (/intranet/).
 *
 * Provides the shared 3-column Base UI shell (left filters/sub-nav, stretching
 * center stage, right page-tools rail, collapsible navigation, centered global
 * search, and extensible top-right module utility tray) for ReAtrium and
 * connected modules such as AIGIS.
 *
 * @package ReAtrium
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ReAtrium_Portal {

	private const REWRITE_PATTERN = '^intranet(?:/([a-z0-9_-]+))?/?$';

	public function register( ReAtrium_Loader $loader ): void {
		$loader->add_action( 'init', $this, 'on_init' );
		$loader->add_filter( 'query_vars', $this, 'register_query_vars' );
		$loader->add_action( 'template_redirect', $this, 'handle_portal_request', 1 );
		$loader->add_action( 'wp_ajax_reatrium_portal_search', $this, 'ajax_global_search' );
	}

	public static function register_rewrite_rules(): void {
		add_rewrite_rule(
			self::REWRITE_PATTERN,
			'index.php?reatrium_portal=1&reatrium_view=$matches[1]',
			'top'
		);
	}

	/**
	 * Build a portal URL that works with both pretty permalinks (/intranet/)
	 * and Plain permalinks (?reatrium_portal=1).
	 */
	public static function portal_url( string $view = '' ): string {
		$view = sanitize_key( $view );
		if ( get_option( 'permalink_structure' ) !== '' ) {
			return ( $view === '' || $view === 'home' )
				? home_url( '/intranet/' )
				: home_url( '/intranet/' . $view . '/' );
		}

		$args = [ 'reatrium_portal' => '1' ];
		if ( $view !== '' && $view !== 'home' ) {
			$args['reatrium_view'] = $view;
		}
		return add_query_arg( $args, home_url( '/' ) );
	}

	/**
	 * Consistent dot color for departments/channels across all modules.
	 */
	public static function dept_color( string $name ): string {
		$map = [
			'all company' => '#818cf8',
			'general'     => '#94a3b8',
			'operations'  => '#f59e0b',
			'it'          => '#38bdf8',
			'hr'          => '#ec4899',
			'sales'       => '#22c55e',
			'engineering' => '#a78bfa',
			'finance'     => '#14b8a6',
			'marketing'   => '#fb7185',
			'open'        => '#f59e0b',
			'in_progress' => '#38bdf8',
			'resolved'    => '#22c55e',
		];

		$key = strtolower( trim( $name ) );
		if ( isset( $map[ $key ] ) ) {
			return $map[ $key ];
		}

		$palette = [ '#818cf8', '#38bdf8', '#22c55e', '#f59e0b', '#ec4899', '#a78bfa', '#14b8a6' ];
		return $palette[ abs( crc32( $key ) ) % count( $palette ) ];
	}

	/**
	 * Build 1-2 character uppercase initials for avatar circles.
	 */
	public static function user_initials( string $name ): string {
		$parts = preg_split( '/[\s._-]+/', trim( $name ) ) ?: [];
		$parts = array_values( array_filter( $parts ) );
		if ( empty( $parts ) ) {
			return 'U';
		}
		if ( count( $parts ) === 1 ) {
			return strtoupper( mb_substr( $parts[0], 0, 2, 'UTF-8' ) );
		}
		return strtoupper( mb_substr( $parts[0], 0, 1, 'UTF-8' ) . mb_substr( $parts[ count( $parts ) - 1 ], 0, 1, 'UTF-8' ) );
	}

	/**
	 * Shared renderer for the left-rail filter/sub-navigation list AND its
	 * responsive mobile dropdown equivalent.
	 *
	 * @param array<int, array{key:string, label:string, url:string, count?:int|null, color?:string, divider_after?:bool}> $items
	 * @param string $active_key  Currently active item key.
	 * @param string $mobile_hint Hint displayed inside the mobile dropdown trigger (e.g. "Click to filter by Department").
	 */
	public static function render_filter_rail( array $items, string $active_key, string $mobile_hint ): void {
		$active_item = $items[0] ?? [ 'label' => __( 'All', 'reatrium' ), 'count' => null, 'color' => '' ];
		foreach ( $items as $item ) {
			if ( (string) ( $item['key'] ?? '' ) === $active_key ) {
				$active_item = $item;
				break;
			}
		}

		$render_links = static function () use ( $items, $active_key ): void {
			foreach ( $items as $item ) {
				$is_active = (string) ( $item['key'] ?? '' ) === $active_key;
				$color     = (string) ( $item['color'] ?? '' );
				$count     = $item['count'] ?? null;
				?>
				<a class="ra-filter-btn<?php echo $is_active ? ' is-active' : ''; ?>" href="<?php echo esc_url( $item['url'] ); ?>">
					<span class="ra-filter-label">
						<?php if ( $color !== '' ) : ?>
							<span class="ra-dot" style="background:<?php echo esc_attr( $color ); ?>;"></span>
						<?php endif; ?>
						<span><?php echo esc_html( $item['label'] ); ?></span>
					</span>
					<?php if ( $count !== null ) : ?>
						<span class="ra-count"><?php echo esc_html( (string) $count ); ?></span>
					<?php endif; ?>
				</a>
				<?php if ( ! empty( $item['divider_after'] ) ) : ?>
					<div class="ra-filter-divider"></div>
				<?php endif; ?>
				<?php
			}
		};
		?>
		<div class="ra-filter-list">
			<?php $render_links(); ?>
		</div>

		<div class="ra-mobile-filter-wrap" data-ra-mobile-filter>
			<button class="ra-mobile-filter-trigger" type="button" aria-expanded="false" aria-haspopup="listbox">
				<span class="ra-mobile-filter-left">
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="flex-shrink:0;color:var(--ra-muted);" aria-hidden="true">
						<line x1="3" y1="6" x2="21" y2="6"></line>
						<line x1="3" y1="12" x2="17" y2="12"></line>
						<line x1="3" y1="18" x2="13" y2="18"></line>
					</svg>
					<span class="ra-mobile-filter-text">
						<?php if ( ! empty( $active_item['color'] ) ) : ?>
							<span class="ra-dot" style="background:<?php echo esc_attr( $active_item['color'] ); ?>;display:inline-block;margin-right:6px;vertical-align:middle;"></span>
						<?php endif; ?>
						<?php echo esc_html( $active_item['label'] ); ?>
						<span class="ra-mobile-filter-hint">(<?php echo esc_html( $mobile_hint ); ?>)</span>
					</span>
				</span>
				<svg class="ra-mobile-filter-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
					<polyline points="6 9 12 15 18 9"></polyline>
				</svg>
			</button>
			<div class="ra-mobile-filter-menu" role="listbox">
				<?php $render_links(); ?>
			</div>
		</div>
		<?php
	}

	public function on_init(): void {
		self::register_rewrite_rules();

		// Auto-flush once if pretty permalinks are active but our rewrite rule is missing.
		if ( get_option( 'permalink_structure' ) !== '' ) {
			$rules = get_option( 'rewrite_rules' );
			if ( is_array( $rules ) && ! isset( $rules[ self::REWRITE_PATTERN ] ) ) {
				flush_rewrite_rules( false );
			}
		}
	}

	public function register_query_vars( array $vars ): array {
		$vars[] = 'reatrium_portal';
		$vars[] = 'reatrium_view';
		return $vars;
	}

	/**
	 * Return registered portal navigation views (populated by enabled modules).
	 *
	 * @return array<string, array{
	 *   label:string,
	 *   icon:string,
	 *   description?:string,
	 *   callback:callable|null,
	 *   left_callback?:callable|null,
	 *   right_callback?:callable|null
	 * }>
	 */
	public static function get_views(): array {
		$views = (array) apply_filters( 'reatrium_portal_views', [] );

		if ( empty( $views ) ) {
			$views['home'] = [
				'label'       => __( 'Home', 'reatrium' ),
				'icon'        => '🏠',
				'description' => __( 'Company intranet home', 'reatrium' ),
				'callback'    => null,
			];
		}

		return $views;
	}

	/**
	 * Whole-intranet live search AJAX handler (supports module extension via filter).
	 */
	public function ajax_global_search(): void {
		if ( ! ReAtrium_Isolation::is_intranet_user() ) {
			wp_send_json_error( [ 'message' => __( 'Unauthorized.', 'reatrium' ) ], 403 );
		}

		check_ajax_referer( 'reatrium_portal_search', 'nonce' );

		$query = sanitize_text_field( wp_unslash( $_GET['q'] ?? '' ) );
		if ( mb_strlen( $query, 'UTF-8' ) < 2 ) {
			wp_send_json_success( [ 'groups' => [] ] );
		}

		$groups   = [];
		$registry = ReAtrium_Module_Registry::instance();

		// 1. Announcements.
		$announces = $registry->is_enabled( 'announcements' ) ? get_posts( [
			'post_type'               => 'reatrium_announce',
			'post_status'             => 'publish',
			's'                       => $query,
			'posts_per_page'          => 4,
			'reatrium_internal_query' => true,
		] ) : [];
		if ( ! empty( $announces ) ) {
			$items = [];
			foreach ( $announces as $p ) {
				$dept    = (string) get_post_meta( $p->ID, '_reatrium_announce_dept', true ) ?: 'All Company';
				$items[] = [
					'title' => $p->post_title,
					'meta'  => $dept,
					'url'   => self::portal_url( 'home' ) . '#post-' . $p->ID,
				];
			}
			$groups[] = [
				'label' => __( 'Home & Feed', 'reatrium' ),
				'items' => $items,
			];
		}

		// 2. Handbook & SOPs.
		$docs = $registry->is_enabled( 'knowledge_base' ) ? get_posts( [
			'post_type'               => 'reatrium_kb',
			'post_status'             => 'publish',
			's'                       => $query,
			'posts_per_page'          => 4,
			'reatrium_internal_query' => true,
		] ) : [];
		if ( ! empty( $docs ) ) {
			$items = [];
			foreach ( $docs as $doc ) {
				$terms   = wp_get_post_terms( $doc->ID, 'reatrium_department', [ 'fields' => 'names' ] );
				$dept    = ( is_array( $terms ) && ! empty( $terms ) ) ? (string) $terms[0] : 'General';
				$items[] = [
					'title' => $doc->post_title,
					'meta'  => $dept,
					'url'   => add_query_arg( 'q', $query, self::portal_url( 'handbook' ) ) . '#kb-' . $doc->ID,
				];
			}
			$groups[] = [
				'label' => __( 'Handbook & AI', 'reatrium' ),
				'items' => $items,
			];
		}

		// 3. People Directory.
		$people_hits = [];
		if ( $registry->is_enabled( 'directory' ) ) {
			$all_users = get_users( [
				'role__in' => ReAtrium_Isolation::allowed_roles(),
				'number'   => 100,
				'orderby'  => 'display_name',
			] );
			$needle    = mb_strtolower( $query, 'UTF-8' );
			foreach ( $all_users as $u ) {
				$title  = (string) get_user_meta( $u->ID, 'reatrium_job_title', true );
				$dept   = (string) get_user_meta( $u->ID, 'reatrium_department', true ) ?: 'General';
				$skills = (string) get_user_meta( $u->ID, 'reatrium_skills', true );
				$hay    = mb_strtolower( $u->display_name . ' ' . $title . ' ' . $dept . ' ' . $skills, 'UTF-8' );
				if ( str_contains( $hay, $needle ) ) {
					$people_hits[] = [
						'title' => $u->display_name,
						'meta'  => $title !== '' ? $title : $dept,
						'url'   => add_query_arg( 'q', $u->display_name, self::portal_url( 'directory' ) ),
					];
					if ( count( $people_hits ) >= 4 ) {
						break;
					}
				}
			}
		}
		if ( ! empty( $people_hits ) ) {
			$groups[] = [
				'label' => __( 'People Directory', 'reatrium' ),
				'items' => $people_hits,
			];
		}

		// 4. Internal Requests (scoped to own requests unless editor).
		$reqs = [];
		if ( $registry->is_enabled( 'requests' ) ) {
			$req_args = [
				'post_type'               => 'reatrium_request',
				'post_status'             => 'publish',
				's'                       => $query,
				'posts_per_page'          => 4,
				'reatrium_internal_query' => true,
			];
			if ( ! current_user_can( 'edit_others_posts' ) ) {
				$req_args['author'] = get_current_user_id();
			}
			$reqs = get_posts( $req_args );
		}
		if ( ! empty( $reqs ) ) {
			$items = [];
			foreach ( $reqs as $r ) {
				$status  = (string) get_post_meta( $r->ID, '_reatrium_request_status', true ) ?: 'open';
				$items[] = [
					'title' => $r->post_title,
					'meta'  => ucfirst( str_replace( '_', ' ', $status ) ),
					'url'   => self::portal_url( 'requests' ) . '#req-' . $r->ID,
				];
			}
			$groups[] = [
				'label' => __( 'Requests & Helpdesk', 'reatrium' ),
				'items' => $items,
			];
		}

		/**
		 * Allow third-party or companion modules (e.g. AIGIS) to append search result groups.
		 *
		 * @param array  $groups List of [ 'label' => string, 'items' => [ [ 'title', 'meta', 'url' ] ] ].
		 * @param string $query  Sanitized search term.
		 */
		$groups = (array) apply_filters( 'reatrium_portal_search_results', $groups, $query );

		wp_send_json_success( [ 'groups' => $groups ] );
	}

	/**
	 * Intercept /intranet/ requests, enforce login, and render the portal shell.
	 */
	public function handle_portal_request(): void {
		$is_portal      = (bool) get_query_var( 'reatrium_portal' );
		$requested_view = sanitize_key( (string) get_query_var( 'reatrium_view', '' ) );

		// Fallback path matching in case rewrite rules haven't matched or were bypassed.
		if ( ! $is_portal && isset( $_SERVER['REQUEST_URI'] ) ) {
			$req_path  = (string) wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH );
			$home_path = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
			$base      = rtrim( $home_path, '/' );
			$relative  = $base !== '' && str_starts_with( $req_path, $base )
				? ltrim( substr( $req_path, strlen( $base ) ), '/' )
				: ltrim( $req_path, '/' );

			if ( preg_match( '#^intranet(?:/([a-z0-9_-]+))?/?$#i', $relative, $matches ) ) {
				$is_portal      = true;
				$requested_view = isset( $matches[1] ) ? sanitize_key( $matches[1] ) : '';
			}
		}

		if ( ! $is_portal ) {
			return;
		}

		$redirect_to = self::portal_url( $requested_view );

		if ( ! ReAtrium_Isolation::is_intranet_user() ) {
			wp_safe_redirect( wp_login_url( $redirect_to ) );
			exit;
		}

		$views        = self::get_views();
		$default_view = isset( $views['home'] ) ? 'home' : (string) array_key_first( $views );
		$current_view = $requested_view !== '' && isset( $views[ $requested_view ] ) ? $requested_view : $default_view;

		// Allow modules to handle write POST submissions and perform POST-Redirect-GET before HTML output.
		do_action( 'reatrium_portal_before_render', $current_view );

		$company_name = (string) get_option( 'reatrium_company_name', get_bloginfo( 'name' ) );
		$current_user = wp_get_current_user();

		global $wp_query;
		if ( $wp_query instanceof WP_Query ) {
			$wp_query->is_404 = false;
		}

		status_header( 200 );
		nocache_headers();

		include REATRIUM_PLUGIN_DIR . 'templates/portal-shell.php';
		exit;
	}
}
