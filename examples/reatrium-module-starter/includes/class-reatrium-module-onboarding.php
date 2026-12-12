<?php
/**
 * Example Community Module: Employee Onboarding Checklists.
 *
 * Demonstrates:
 * - Extending ReAtrium_Abstract_Module (automatically shown as a Community Add-on)
 * - Automatic Isolation Wall protection via post_types()
 * - Registering a WP 7+ Ability auto-discovered by Ask ReAtrium
 * - Declaring an AIGIS v2 governed agent via agents()
 * - Full 3-column Base UI (left_callback, callback, right_callback) with mobile dropdown
 * - Plugging into whole-intranet global search (reatrium_portal_search_results)
 *
 * @package ReAtrium_Starter_Onboarding
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ReAtrium_Module_Onboarding extends ReAtrium_Abstract_Module {

	public function id(): string {
		return 'onboarding';
	}

	public function name(): string {
		return __( 'Employee Onboarding Checklists', 'reatrium-onboarding' );
	}

	public function description(): string {
		return __( 'Track new-hire onboarding checklists and generate role-specific 30-day onboarding plans with AI.', 'reatrium-onboarding' );
	}

	public function icon(): string {
		return '🚀';
	}

	public function version(): string {
		return '1.1.0';
	}

	public function post_types(): array {
		return [ 'reatrium_onboard' ];
	}

	public function abilities(): array {
		return [ 'reatrium/generate-onboarding-plan' ];
	}

	public function agents(): array {
		return [
			[
				'slug'              => 'reatrium-onboarding',
				'name'              => 'ReAtrium Onboarding Planner',
				'description'       => 'Generates structured 30-day onboarding checklists for new hires.',
				'allowed_abilities' => [ 'reatrium/generate-onboarding-plan', 'aigis/check-guardrail' ],
				'pii_policy'        => 'redact',
				'zone'              => 'intranet',
			],
		];
	}

	public function register( ReAtrium_Loader $loader ): void {
		$loader->add_action( 'init', $this, 'register_cpt' );
		$loader->add_action( 'wp_abilities_api_init', $this, 'register_abilities' );
		$loader->add_filter( 'reatrium_portal_views', $this, 'register_portal_view' );
		$loader->add_action( 'reatrium_portal_before_render', $this, 'handle_portal_post' );
		$loader->add_filter( 'reatrium_portal_search_results', $this, 'append_search_results', 10, 2 );
	}

	public function register_cpt(): void {
		register_post_type(
			'reatrium_onboard',
			[
				'labels'              => [
					'name'          => __( 'Onboarding Plans', 'reatrium-onboarding' ),
					'singular_name' => __( 'Onboarding Plan', 'reatrium-onboarding' ),
				],
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => 'reatrium-settings',
				'show_in_rest'        => false,
				'supports'            => [ 'title', 'editor', 'author' ],
				'capability_type'     => 'post',
			]
		);
	}

	public function register_abilities(): void {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}

		wp_register_ability(
			'reatrium/generate-onboarding-plan',
			[
				'label'               => __( 'Generate New-Hire Onboarding Plan', 'reatrium-onboarding' ),
				'description'         => __( 'Drafts a structured Day 1, Week 1, and Day 30 onboarding checklist for a given role and department.', 'reatrium-onboarding' ),
				'category'            => 'reatrium-intranet',
				'input_schema'        => [
					'type'       => 'object',
					'properties' => [
						'role'       => [ 'type' => 'string' ],
						'department' => [ 'type' => 'string' ],
					],
					'required'   => [ 'role' ],
				],
				'output_schema'       => [
					'type'       => 'object',
					'properties' => [
						'plan' => [ 'type' => 'string' ],
					],
				],
				'permission_callback' => static fn() => ReAtrium_Isolation::is_intranet_user(),
				'execute_callback'    => [ $this, 'execute_generate_plan' ],
			]
		);
	}

	public function execute_generate_plan( array $input ): array {
		$role = sanitize_text_field( $input['role'] ?? '' );
		$dept = sanitize_text_field( $input['department'] ?? 'General' );

		$ai = ReAtrium_AI_Gateway::generate(
			"Create a concise, actionable onboarding checklist for a new {$role} joining the {$dept} department. Organize into Day 1, Week 1, and First 30 Days.",
			[
				'agent_slug'  => 'reatrium-onboarding',
				'module'      => $this->id(),
				'department'  => $dept,
				'zone'        => 'intranet',
				'sensitivity' => 'internal',
				'system'      => 'You are an SMB People Operations onboarding specialist.',
			]
		);

		return [
			'ok'   => (bool) $ai['ok'],
			'plan' => $ai['ok'] ? $ai['text'] : $ai['error'],
		];
	}

	public function register_portal_view( array $views ): array {
		$views['onboarding'] = [
			'label'          => __( 'Onboarding', 'reatrium-onboarding' ),
			'icon'           => $this->icon(),
			'description'    => __( 'New-hire 30-day checklists & AI planner', 'reatrium-onboarding' ),
			'callback'       => [ $this, 'render_portal_view' ],
			'left_callback'  => [ $this, 'render_left_rail' ],
			'right_callback' => [ $this, 'render_right_rail' ],
		];
		return $views;
	}

	public function append_search_results( array $groups, string $query ): array {
		$plans = get_posts( [
			'post_type'               => 'reatrium_onboard',
			'post_status'             => 'publish',
			's'                       => $query,
			'posts_per_page'          => 4,
			'reatrium_internal_query' => true,
		] );

		if ( ! empty( $plans ) ) {
			$groups[] = [
				'label' => __( 'Onboarding', 'reatrium-onboarding' ),
				'items' => array_map(
					static fn( WP_Post $p ) => [
						'title' => $p->post_title,
						'meta'  => (string) get_post_meta( $p->ID, '_reatrium_onboard_dept', true ) ?: 'General',
						'url'   => ReAtrium_Portal::portal_url( 'onboarding' ) . '#plan-' . $p->ID,
					],
					$plans
				),
			];
		}

		return $groups;
	}

	public function handle_portal_post( string $current_view ): void {
		if ( $current_view !== 'onboarding' ) {
			return;
		}

		if ( isset( $_POST['reatrium_create_onboard'] ) && check_admin_referer( 'reatrium_onboard_nonce' ) && current_user_can( 'edit_posts' ) ) {
			$role = sanitize_text_field( wp_unslash( $_POST['onboard_role'] ?? '' ) );
			$dept = sanitize_text_field( wp_unslash( $_POST['onboard_dept'] ?? 'General' ) );

			if ( $role !== '' ) {
				$generated = $this->execute_generate_plan( [
					'role'       => $role,
					'department' => $dept,
				] );

				$content = ! empty( $generated['ok'] )
					? $generated['plan']
					: __( 'Day 1: Account setup & team intro. Week 1: Review handbook SOPs. Day 30: Role check-in.', 'reatrium-onboarding' );

				$post_id = wp_insert_post( [
					'post_type'    => 'reatrium_onboard',
					'post_status'  => 'publish',
					'post_title'   => sprintf( '%s — %s', $role, $dept ),
					'post_content' => wp_kses_post( $content ),
					'post_author'  => get_current_user_id(),
				] );

				if ( $post_id && ! is_wp_error( $post_id ) ) {
					update_post_meta( $post_id, '_reatrium_onboard_dept', $dept );
					wp_safe_redirect( add_query_arg( 'reatrium_notice', 'onboard_created', ReAtrium_Portal::portal_url( 'onboarding' ) ) );
					exit;
				}
			}
		}
	}

	/**
	 * Left Rail: Department filter list + automatic mobile dropdown.
	 */
	public function render_left_rail(): void {
		$filter_dept = sanitize_text_field( wp_unslash( $_GET['dept'] ?? '' ) );
		$departments = (array) get_option( 'reatrium_departments', [ 'General', 'Operations', 'IT', 'HR', 'Sales' ] );
		$all_ids     = get_posts( [
			'post_type'               => 'reatrium_onboard',
			'post_status'             => 'publish',
			'posts_per_page'          => 100,
			'fields'                  => 'ids',
			'reatrium_internal_query' => true,
		] );

		$counts = [];
		foreach ( $departments as $d ) {
			$counts[ $d ] = 0;
		}
		foreach ( $all_ids as $pid ) {
			$d            = (string) get_post_meta( (int) $pid, '_reatrium_onboard_dept', true ) ?: 'General';
			$counts[ $d ] = ( $counts[ $d ] ?? 0 ) + 1;
		}

		$items = [
			[
				'key'           => '',
				'label'         => __( 'All Plans', 'reatrium-onboarding' ),
				'url'           => ReAtrium_Portal::portal_url( 'onboarding' ),
				'count'         => count( $all_ids ),
				'divider_after' => true,
			],
		];

		foreach ( $departments as $dept ) {
			$items[] = [
				'key'   => $dept,
				'label' => $dept,
				'url'   => add_query_arg( 'dept', $dept, ReAtrium_Portal::portal_url( 'onboarding' ) ),
				'count' => $counts[ $dept ] ?? 0,
				'color' => ReAtrium_Portal::dept_color( $dept ),
			];
		}

		ReAtrium_Portal::render_filter_rail(
			$items,
			$filter_dept,
			__( 'Click to filter by Department', 'reatrium-onboarding' )
		);
	}

	/**
	 * Right Rail: Top action button (opens modal) + At a Glance list.
	 */
	public function render_right_rail(): void {
		$departments = (array) get_option( 'reatrium_departments', [ 'General', 'Operations', 'IT', 'HR', 'Sales' ] );
		$total_plans = count( get_posts( [
			'post_type'               => 'reatrium_onboard',
			'post_status'             => 'publish',
			'posts_per_page'          => 100,
			'fields'                  => 'ids',
			'reatrium_internal_query' => true,
		] ) );
		?>
		<?php if ( current_user_can( 'edit_posts' ) ) : ?>
			<div class="ra-widget">
				<button class="ra-btn-primary" type="button" data-ra-modal-open="raOnboardModal">
					✨ <?php esc_html_e( 'Generate onboarding plan', 'reatrium-onboarding' ); ?>
				</button>
				<p class="ra-widget-desc"><?php esc_html_e( 'Draft a Day 1, Week 1, and 30-day checklist with AI.', 'reatrium-onboarding' ); ?></p>
			</div>
		<?php endif; ?>

		<div class="ra-widget">
			<h3><?php esc_html_e( 'At a glance', 'reatrium-onboarding' ); ?></h3>
			<div class="ra-stat-list">
				<div class="ra-stat-row">
					<span class="ra-stat-label">
						<span class="ra-dot" style="background:var(--ra-accent-text);"></span>
						<span><?php esc_html_e( 'Active plans', 'reatrium-onboarding' ); ?></span>
					</span>
					<span class="ra-stat-val is-accent"><?php echo esc_html( (string) $total_plans ); ?></span>
				</div>
				<div class="ra-stat-row">
					<span class="ra-stat-label">
						<span class="ra-dot" style="background:#38bdf8;"></span>
						<span><?php esc_html_e( 'Departments', 'reatrium-onboarding' ); ?></span>
					</span>
					<span class="ra-stat-val"><?php echo esc_html( (string) count( $departments ) ); ?></span>
				</div>
			</div>
		</div>

		<?php if ( current_user_can( 'edit_posts' ) ) : ?>
			<dialog class="ra-modal" id="raOnboardModal" aria-labelledby="raOnboardModalTitle">
				<div class="ra-modal-head">
					<h2 id="raOnboardModalTitle">✨ <?php esc_html_e( 'Generate new-hire onboarding plan', 'reatrium-onboarding' ); ?></h2>
					<button class="ra-modal-close" type="button" data-ra-modal-close aria-label="<?php esc_attr_e( 'Close', 'reatrium-onboarding' ); ?>">✕</button>
				</div>
				<form method="post">
					<?php wp_nonce_field( 'reatrium_onboard_nonce' ); ?>
					<div class="ra-modal-body">
						<div class="ra-modal-field">
							<label for="raOnboardRole"><?php esc_html_e( 'Role title', 'reatrium-onboarding' ); ?></label>
							<input type="text" id="raOnboardRole" name="onboard_role" required placeholder="<?php esc_attr_e( 'e.g. Account Executive or Systems Admin', 'reatrium-onboarding' ); ?>">
						</div>
						<div class="ra-modal-field">
							<label for="raOnboardDept"><?php esc_html_e( 'Department', 'reatrium-onboarding' ); ?></label>
							<select id="raOnboardDept" name="onboard_dept">
								<?php foreach ( $departments as $d ) : ?>
									<option value="<?php echo esc_attr( $d ); ?>"><?php echo esc_html( $d ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
					</div>
					<div class="ra-modal-foot">
						<button class="ra-btn-ghost" type="button" data-ra-modal-close><?php esc_html_e( 'Cancel', 'reatrium-onboarding' ); ?></button>
						<button type="submit" name="reatrium_create_onboard" value="1" class="ra-btn-solid">
							✨ <?php esc_html_e( 'Generate & save plan', 'reatrium-onboarding' ); ?>
						</button>
					</div>
				</form>
			</dialog>
		<?php endif; ?>
		<?php
	}

	/**
	 * Center Stage: Full-width onboarding plan cards.
	 */
	public function render_portal_view(): void {
		$notice_key  = sanitize_key( wp_unslash( $_GET['reatrium_notice'] ?? '' ) );
		$notice      = $notice_key === 'onboard_created' ? __( 'Onboarding plan created.', 'reatrium-onboarding' ) : '';
		$filter_dept = sanitize_text_field( wp_unslash( $_GET['dept'] ?? '' ) );

		$args = [
			'post_type'               => 'reatrium_onboard',
			'post_status'             => 'publish',
			'posts_per_page'          => 20,
			'orderby'                 => 'date',
			'order'                   => 'DESC',
			'reatrium_internal_query' => true,
		];
		if ( $filter_dept !== '' ) {
			$args['meta_query'] = [
				[
					'key'   => '_reatrium_onboard_dept',
					'value' => $filter_dept,
				],
			];
		}

		$plans = get_posts( $args );
		?>
		<?php if ( $notice !== '' ) : ?>
			<div class="reatrium-alert is-ok"><?php echo esc_html( $notice ); ?></div>
		<?php endif; ?>

		<?php if ( empty( $plans ) ) : ?>
			<div class="ra-widget">
				<p class="reatrium-muted" style="margin:0;"><?php esc_html_e( 'No onboarding plans found for this filter.', 'reatrium-onboarding' ); ?></p>
			</div>
		<?php else : ?>
			<?php foreach ( $plans as $plan ) : ?>
				<?php
				$dept        = (string) get_post_meta( $plan->ID, '_reatrium_onboard_dept', true ) ?: 'General';
				$author_name = (string) get_the_author_meta( 'display_name', (int) $plan->post_author );
				?>
				<article class="ra-card" id="plan-<?php echo esc_attr( $plan->ID ); ?>">
					<div class="ra-post-inner">
						<div class="ra-post-avatar" aria-hidden="true"><?php echo esc_html( ReAtrium_Portal::user_initials( $author_name ) ); ?></div>
						<div class="ra-post-content">
							<div class="ra-post-meta-row">
								<div class="ra-post-byline">
									<strong><?php echo esc_html( $author_name ); ?></strong>
									<span><?php esc_html_e( 'in', 'reatrium-onboarding' ); ?></span>
									<span class="ra-post-cat">
										<span class="ra-dot" style="background:<?php echo esc_attr( ReAtrium_Portal::dept_color( $dept ) ); ?>;"></span>
										<?php echo esc_html( $dept ); ?>
									</span>
								</div>
								<span class="ra-post-right-meta"><?php echo esc_html( get_the_date( 'M j', $plan ) ); ?></span>
							</div>
							<h2 class="ra-post-title"><?php echo esc_html( $plan->post_title ); ?></h2>
							<div class="ra-post-body">
								<?php echo wp_kses_post( wpautop( $plan->post_content ) ); ?>
							</div>
						</div>
					</div>
				</article>
			<?php endforeach; ?>
		<?php endif; ?>
		<?php
	}
}
