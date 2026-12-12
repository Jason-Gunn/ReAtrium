<?php
/**
 * Module: Internal Requests & AI Helpdesk Triage (IT, HR, Ops).
 *
 * @package ReAtrium
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ReAtrium_Module_Requests extends ReAtrium_Abstract_Module {

	public function id(): string {
		return 'requests';
	}

	public function name(): string {
		return __( 'Internal Requests & Helpdesk', 'reatrium' );
	}

	public function description(): string {
		return __( 'IT, HR, and Operations intake queue with automated AI triage and priority recommendations.', 'reatrium' );
	}

	public function icon(): string {
		return '📥';
	}

	public function is_core(): bool {
		return true;
	}

	public function post_types(): array {
		return [ 'reatrium_request' ];
	}

	public function abilities(): array {
		return [ 'reatrium/triage-request' ];
	}

	public function agents(): array {
		return [
			[
				'slug'              => 'reatrium-triage',
				'name'              => 'ReAtrium Helpdesk Triage',
				'description'       => 'Categorizes internal IT/HR/Ops requests and drafts initial responses.',
				'allowed_abilities' => [ 'reatrium/triage-request', 'aigis/check-guardrail' ],
				'pii_policy'        => 'redact',
			],
		];
	}

	public function register( ReAtrium_Loader $loader ): void {
		$loader->add_action( 'init', $this, 'register_cpt' );
		$loader->add_action( 'wp_abilities_api_init', $this, 'register_abilities' );
		$loader->add_filter( 'reatrium_portal_views', $this, 'register_portal_view' );
		$loader->add_action( 'reatrium_portal_before_render', $this, 'handle_portal_post' );
	}

	public function register_cpt(): void {
		register_post_type(
			'reatrium_request',
			[
				'labels'              => [
					'name'          => __( 'Internal Requests', 'reatrium' ),
					'singular_name' => __( 'Request', 'reatrium' ),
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
			'reatrium/triage-request',
			[
				'label'               => __( 'Triage Internal Request', 'reatrium' ),
				'description'         => __( 'Categorizes an IT/HR/Ops request, suggests priority, and drafts an initial response.', 'reatrium' ),
				'category'            => 'reatrium-intranet',
				'input_schema'        => [
					'type'       => 'object',
					'properties' => [
						'title'       => [ 'type' => 'string' ],
						'description' => [ 'type' => 'string' ],
					],
					'required'   => [ 'title', 'description' ],
				],
				'output_schema'       => [
					'type'       => 'object',
					'properties' => [
						'triage_notes' => [ 'type' => 'string' ],
					],
				],
				'permission_callback' => static fn() => ReAtrium_Isolation::is_intranet_user(),
				'execute_callback'    => [ $this, 'execute_triage_request' ],
			]
		);
	}

	public function execute_triage_request( array $input ): array {
		$title       = sanitize_text_field( $input['title'] ?? '' );
		$description = sanitize_textarea_field( $input['description'] ?? '' );
		$depts       = implode( ', ', (array) get_option( 'reatrium_departments', [ 'IT', 'HR', 'Operations' ] ) );

		$ai = ReAtrium_AI_Gateway::generate(
			"Triage this internal employee request.\nDepartments: {$depts}\nTitle: {$title}\nDetails: {$description}\n\nProvide: 1) Suggested Department, 2) Suggested Priority (Low/Medium/High), 3) Short draft response for the assignee.",
			[
				'agent_slug'  => 'reatrium-triage',
				'module'      => 'requests',
				'zone'        => 'intranet',
				'sensitivity' => 'confidential',
				'system'      => 'You are an efficient internal IT/HR/Ops helpdesk triage assistant.',
			]
		);

		return [
			'triage_notes' => $ai['ok'] ? $ai['text'] : __( 'Pending manual triage.', 'reatrium' ),
		];
	}

	public function register_portal_view( array $views ): array {
		$views['requests'] = [
			'label'          => __( 'Requests & Helpdesk', 'reatrium' ),
			'icon'           => '📥',
			'description'    => __( 'Submit & track IT, HR & Ops tickets with AI triage', 'reatrium' ),
			'callback'       => [ $this, 'render_portal_view' ],
			'left_callback'  => [ $this, 'render_left_rail' ],
			'right_callback' => [ $this, 'render_right_rail' ],
		];
		return $views;
	}

	/**
	 * Handle request submission and status updates before HTML output (POST-Redirect-GET).
	 */
	public function handle_portal_post( string $current_view ): void {
		if ( $current_view !== 'requests' ) {
			return;
		}

		if ( isset( $_POST['reatrium_submit_request'] ) && check_admin_referer( 'reatrium_request_nonce' ) ) {
			$title    = sanitize_text_field( wp_unslash( $_POST['req_title'] ?? '' ) );
			$desc     = sanitize_textarea_field( wp_unslash( $_POST['req_desc'] ?? '' ) );
			$dept     = sanitize_text_field( wp_unslash( $_POST['req_dept'] ?? 'IT' ) );
			$priority = sanitize_key( wp_unslash( $_POST['req_priority'] ?? 'medium' ) );
			if ( ! in_array( $priority, [ 'low', 'medium', 'high' ], true ) ) {
				$priority = 'medium';
			}

			if ( $title !== '' && $desc !== '' ) {
				$post_id = wp_insert_post( [
					'post_type'    => 'reatrium_request',
					'post_status'  => 'publish',
					'post_title'   => $title,
					'post_content' => $desc,
					'post_author'  => get_current_user_id(),
				] );

				if ( $post_id && ! is_wp_error( $post_id ) ) {
					$triage = $this->execute_triage_request( [ 'title' => $title, 'description' => $desc ] );
					update_post_meta( $post_id, '_reatrium_request_dept', $dept );
					update_post_meta( $post_id, '_reatrium_request_status', 'open' );
					update_post_meta( $post_id, '_reatrium_request_priority', $priority );
					update_post_meta( $post_id, '_reatrium_ai_triage', $triage['triage_notes'] );
					wp_safe_redirect( add_query_arg( 'reatrium_notice', 'req_submitted', ReAtrium_Portal::portal_url( 'requests' ) ) );
					exit;
				}
			}
		}

		if ( isset( $_POST['reatrium_update_req_status'] ) && check_admin_referer( 'reatrium_req_status_nonce' ) && current_user_can( 'edit_others_posts' ) ) {
			$req_id = (int) ( $_POST['req_id'] ?? 0 );
			$status = sanitize_key( wp_unslash( $_POST['new_status'] ?? '' ) );
			$reply  = sanitize_textarea_field( wp_unslash( $_POST['staff_reply'] ?? '' ) );
			if ( $req_id > 0 && get_post_type( $req_id ) === 'reatrium_request' && in_array( $status, [ 'open', 'in_progress', 'resolved' ], true ) ) {
				update_post_meta( $req_id, '_reatrium_request_status', $status );
				if ( $reply !== '' ) {
					update_post_meta( $req_id, '_reatrium_staff_reply', $reply );
				}
				wp_safe_redirect( add_query_arg( 'reatrium_notice', 'req_updated', ReAtrium_Portal::portal_url( 'requests' ) ) );
				exit;
			}
		}
	}

	/**
	 * Fetch visible requests for the current user (shared across rails and stage).
	 *
	 * @return WP_Post[]
	 */
	private function get_visible_requests(): array {
		$args = [
			'post_type'               => 'reatrium_request',
			'post_status'             => 'publish',
			'posts_per_page'          => 50,
			'orderby'                 => 'date',
			'order'                   => 'DESC',
			'reatrium_internal_query' => true,
		];
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			$args['author'] = get_current_user_id();
		}
		return get_posts( $args );
	}

	/**
	 * Left Rail: Status filter list with counts + mobile dropdown.
	 */
	public function render_left_rail(): void {
		$filter_status = sanitize_key( wp_unslash( $_GET['status'] ?? '' ) );
		$all_requests  = $this->get_visible_requests();
		$counts        = [ 'open' => 0, 'in_progress' => 0, 'resolved' => 0 ];
		foreach ( $all_requests as $r ) {
			$st = (string) get_post_meta( $r->ID, '_reatrium_request_status', true ) ?: 'open';
			if ( isset( $counts[ $st ] ) ) {
				$counts[ $st ]++;
			}
		}

		$items = [
			[
				'key'           => '',
				'label'         => __( 'All Requests', 'reatrium' ),
				'url'           => ReAtrium_Portal::portal_url( 'requests' ),
				'count'         => count( $all_requests ),
				'divider_after' => true,
			],
			[
				'key'   => 'open',
				'label' => __( 'Open', 'reatrium' ),
				'url'   => add_query_arg( 'status', 'open', ReAtrium_Portal::portal_url( 'requests' ) ),
				'count' => $counts['open'],
				'color' => ReAtrium_Portal::dept_color( 'open' ),
			],
			[
				'key'   => 'in_progress',
				'label' => __( 'In Progress', 'reatrium' ),
				'url'   => add_query_arg( 'status', 'in_progress', ReAtrium_Portal::portal_url( 'requests' ) ),
				'count' => $counts['in_progress'],
				'color' => ReAtrium_Portal::dept_color( 'in_progress' ),
			],
			[
				'key'   => 'resolved',
				'label' => __( 'Resolved', 'reatrium' ),
				'url'   => add_query_arg( 'status', 'resolved', ReAtrium_Portal::portal_url( 'requests' ) ),
				'count' => $counts['resolved'],
				'color' => ReAtrium_Portal::dept_color( 'resolved' ),
			],
		];

		ReAtrium_Portal::render_filter_rail(
			$items,
			$filter_status,
			__( 'Click to filter by Status', 'reatrium' )
		);
	}

	/**
	 * Right Rail: Queue At a Glance + Submit Internal Request form.
	 */
	public function render_right_rail(): void {
		$all_requests = $this->get_visible_requests();
		$counts       = [ 'open' => 0, 'in_progress' => 0, 'resolved' => 0 ];
		foreach ( $all_requests as $r ) {
			$st = (string) get_post_meta( $r->ID, '_reatrium_request_status', true ) ?: 'open';
			if ( isset( $counts[ $st ] ) ) {
				$counts[ $st ]++;
			}
		}
		$departments = (array) get_option( 'reatrium_departments', [ 'IT', 'HR', 'Operations' ] );
		?>
		<div class="ra-widget">
			<button class="ra-btn-primary" type="button" data-ra-modal-open="raSubmitRequestModal">
				+ <?php esc_html_e( 'Submit an internal request', 'reatrium' ); ?>
			</button>
			<p class="ra-widget-desc"><?php esc_html_e( 'New tickets are automatically routed and triaged with AI.', 'reatrium' ); ?></p>
		</div>

		<div class="ra-widget">
			<h3><?php esc_html_e( 'At a glance', 'reatrium' ); ?></h3>
			<div class="ra-stat-list">
				<div class="ra-stat-row">
					<span class="ra-stat-label">
						<span class="ra-dot" style="background:<?php echo esc_attr( ReAtrium_Portal::dept_color( 'open' ) ); ?>;"></span>
						<span><?php esc_html_e( 'Open', 'reatrium' ); ?></span>
					</span>
					<span class="ra-stat-val is-accent"><?php echo esc_html( (string) $counts['open'] ); ?></span>
				</div>
				<div class="ra-stat-row">
					<span class="ra-stat-label">
						<span class="ra-dot" style="background:<?php echo esc_attr( ReAtrium_Portal::dept_color( 'in_progress' ) ); ?>;"></span>
						<span><?php esc_html_e( 'In progress', 'reatrium' ); ?></span>
					</span>
					<span class="ra-stat-val"><?php echo esc_html( (string) $counts['in_progress'] ); ?></span>
				</div>
				<div class="ra-stat-row">
					<span class="ra-stat-label">
						<span class="ra-dot" style="background:<?php echo esc_attr( ReAtrium_Portal::dept_color( 'resolved' ) ); ?>;"></span>
						<span><?php esc_html_e( 'Resolved', 'reatrium' ); ?></span>
					</span>
					<span class="ra-stat-val"><?php echo esc_html( (string) $counts['resolved'] ); ?></span>
				</div>
			</div>
		</div>

		<dialog class="ra-modal" id="raSubmitRequestModal" aria-labelledby="raSubmitRequestTitle">
			<div class="ra-modal-head">
				<h2 id="raSubmitRequestTitle"><?php esc_html_e( 'Submit an internal request', 'reatrium' ); ?></h2>
				<button class="ra-modal-close" type="button" data-ra-modal-close aria-label="<?php esc_attr_e( 'Close', 'reatrium' ); ?>">✕</button>
			</div>
			<form method="post">
				<?php wp_nonce_field( 'reatrium_request_nonce' ); ?>
				<div class="ra-modal-body">
					<div class="ra-modal-field">
						<label for="raReqTitle"><?php esc_html_e( 'Subject', 'reatrium' ); ?></label>
						<input type="text" id="raReqTitle" name="req_title" required placeholder="<?php esc_attr_e( 'e.g. Need Figma seat or laptop charger', 'reatrium' ); ?>">
					</div>
					<div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
						<div class="ra-modal-field">
							<label for="raReqDept"><?php esc_html_e( 'Department', 'reatrium' ); ?></label>
							<select id="raReqDept" name="req_dept">
								<?php foreach ( $departments as $d ) : ?>
									<option value="<?php echo esc_attr( $d ); ?>"><?php echo esc_html( $d ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="ra-modal-field">
							<label for="raReqPriority"><?php esc_html_e( 'Priority', 'reatrium' ); ?></label>
							<select id="raReqPriority" name="req_priority">
								<option value="low"><?php esc_html_e( 'Low', 'reatrium' ); ?></option>
								<option value="medium" selected><?php esc_html_e( 'Medium', 'reatrium' ); ?></option>
								<option value="high"><?php esc_html_e( 'High', 'reatrium' ); ?></option>
							</select>
						</div>
					</div>
					<div class="ra-modal-field">
						<label for="raReqDesc"><?php esc_html_e( 'Details', 'reatrium' ); ?></label>
						<textarea id="raReqDesc" name="req_desc" rows="5" required placeholder="<?php esc_attr_e( 'Describe what you need...', 'reatrium' ); ?>"></textarea>
					</div>
				</div>
				<div class="ra-modal-foot">
					<button class="ra-btn-ghost" type="button" data-ra-modal-close><?php esc_html_e( 'Cancel', 'reatrium' ); ?></button>
					<button type="submit" name="reatrium_submit_request" value="1" class="ra-btn-solid">
						<?php esc_html_e( 'Submit request', 'reatrium' ); ?>
					</button>
				</div>
			</form>
		</dialog>
		<?php
	}

	public function render_portal_view(): void {
		$notice_key    = sanitize_key( wp_unslash( $_GET['reatrium_notice'] ?? '' ) );
		$filter_status = sanitize_key( wp_unslash( $_GET['status'] ?? '' ) );
		$notice        = '';
		if ( $notice_key === 'req_submitted' ) {
			$notice = __( 'Request submitted and triaged.', 'reatrium' );
		} elseif ( $notice_key === 'req_updated' ) {
			$notice = __( 'Request status updated.', 'reatrium' );
		}

		$all_requests = $this->get_visible_requests();
		$requests     = $filter_status !== ''
			? array_values(
				array_filter(
					$all_requests,
					static fn( WP_Post $r ) => ( (string) get_post_meta( $r->ID, '_reatrium_request_status', true ) ?: 'open' ) === $filter_status
				)
			)
			: $all_requests;
		?>
		<?php if ( $notice !== '' ) : ?>
			<div class="reatrium-alert is-ok"><?php echo esc_html( $notice ); ?></div>
		<?php endif; ?>

		<?php if ( empty( $requests ) ) : ?>
			<div class="ra-widget">
				<p class="reatrium-muted" style="margin:0;"><?php esc_html_e( 'No requests match this filter.', 'reatrium' ); ?></p>
			</div>
		<?php else : ?>
			<?php foreach ( $requests as $req ) : ?>
				<?php
				$dept        = (string) get_post_meta( $req->ID, '_reatrium_request_dept', true ) ?: 'General';
				$status      = (string) get_post_meta( $req->ID, '_reatrium_request_status', true ) ?: 'open';
				$priority    = (string) get_post_meta( $req->ID, '_reatrium_request_priority', true ) ?: 'medium';
				$triage      = (string) get_post_meta( $req->ID, '_reatrium_ai_triage', true );
				$reply       = (string) get_post_meta( $req->ID, '_reatrium_staff_reply', true );
				$p_class     = $priority === 'high' ? 'is-danger' : ( $priority === 'medium' ? 'is-warn' : 'is-neutral' );
				$author_name = (string) get_the_author_meta( 'display_name', (int) $req->post_author );
				$initials    = ReAtrium_Portal::user_initials( $author_name );
				$dot_color   = ReAtrium_Portal::dept_color( $dept );
				?>
				<article class="ra-card" id="req-<?php echo esc_attr( $req->ID ); ?>">
					<div class="ra-post-inner">
						<div class="ra-post-avatar" aria-hidden="true"><?php echo esc_html( $initials ); ?></div>
						<div class="ra-post-content">
							<div class="ra-post-meta-row">
								<div class="ra-post-byline">
									<strong><?php echo esc_html( $author_name ); ?></strong>
									<span><?php esc_html_e( 'in', 'reatrium' ); ?></span>
									<span class="ra-post-cat">
										<span class="ra-dot" style="background:<?php echo esc_attr( $dot_color ); ?>;"></span>
										<?php echo esc_html( $dept ); ?>
									</span>
								</div>
								<div class="ra-post-right-meta">
									<span class="reatrium-badge <?php echo esc_attr( $p_class ); ?>"><?php echo esc_html( ucfirst( $priority ) ); ?></span>
									<span class="reatrium-badge <?php echo $status === 'resolved' ? 'is-ok' : 'is-warn'; ?>">
										<?php echo esc_html( ucfirst( str_replace( '_', ' ', $status ) ) ); ?>
									</span>
									<span><?php echo esc_html( get_the_date( 'M j', $req ) ); ?></span>
								</div>
							</div>

							<h2 class="ra-post-title"><?php echo esc_html( $req->post_title ); ?></h2>
							<div class="ra-post-body">
								<p><?php echo esc_html( wp_strip_all_tags( $req->post_content ) ); ?></p>
							</div>

							<?php if ( $reply !== '' ) : ?>
								<div class="reatrium-alert is-ok" style="margin-top:12px;">
									<strong><?php esc_html_e( 'Staff Note:', 'reatrium' ); ?></strong> <?php echo esc_html( $reply ); ?>
								</div>
							<?php endif; ?>

							<?php if ( $triage !== '' ) : ?>
								<div class="reatrium-ai-box" style="margin-top:12px;">
									<strong>✨ <?php esc_html_e( 'AI Triage:', 'reatrium' ); ?></strong>
									<?php echo wp_kses_post( wpautop( esc_html( $triage ) ) ); ?>
								</div>
							<?php endif; ?>

							<?php if ( current_user_can( 'edit_others_posts' ) ) : ?>
								<form method="post" style="margin-top:14px;display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
									<?php wp_nonce_field( 'reatrium_req_status_nonce' ); ?>
									<input type="hidden" name="req_id" value="<?php echo esc_attr( $req->ID ); ?>">
									<input type="hidden" name="reatrium_update_req_status" value="1">
									<input type="text" name="staff_reply" class="ra-input" value="<?php echo esc_attr( $reply ); ?>" placeholder="<?php esc_attr_e( 'Optional staff note / resolution reply…', 'reatrium' ); ?>" style="flex:1;min-width:180px;">
									<button type="submit" name="new_status" value="in_progress" class="ra-btn"><?php esc_html_e( 'In Progress', 'reatrium' ); ?></button>
									<button type="submit" name="new_status" value="resolved" class="reatrium-btn-primary"><?php esc_html_e( 'Resolve', 'reatrium' ); ?></button>
								</form>
							<?php endif; ?>
						</div>
					</div>
				</article>
			<?php endforeach; ?>
		<?php endif; ?>
		<?php
	}
}
