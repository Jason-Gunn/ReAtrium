<?php
/**
 * Module: Company Home, Announcements & AI "Catch Me Up" Digest.
 *
 * @package ReAtrium
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ReAtrium_Module_Announcements extends ReAtrium_Abstract_Module {

	public function id(): string {
		return 'announcements';
	}

	public function name(): string {
		return __( 'Company Announcements & AI Digest', 'reatrium' );
	}

	public function description(): string {
		return __( 'Internal company feed with pinned updates and an AI "Catch Me Up" executive digest.', 'reatrium' );
	}

	public function icon(): string {
		return '🏠';
	}

	public function is_core(): bool {
		return true;
	}

	public function post_types(): array {
		return [ 'reatrium_announce' ];
	}

	public function abilities(): array {
		return [ 'reatrium/summarize-updates' ];
	}

	public function agents(): array {
		return [
			[
				'slug'              => 'reatrium-digest',
				'name'              => 'ReAtrium Announcements Digest',
				'description'       => 'Summarizes internal company announcements for employees.',
				'allowed_abilities' => [ 'reatrium/summarize-updates', 'aigis/check-guardrail' ],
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
			'reatrium_announce',
			[
				'labels'              => [
					'name'          => __( 'Announcements', 'reatrium' ),
					'singular_name' => __( 'Announcement', 'reatrium' ),
					'add_new_item'  => __( 'Add Announcement', 'reatrium' ),
				],
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => 'reatrium-settings',
				'show_in_rest'        => true,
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
			'reatrium/summarize-updates',
			[
				'label'               => __( 'Summarize Company Announcements', 'reatrium' ),
				'description'         => __( 'Generates an executive "Catch Me Up" digest of recent internal announcements.', 'reatrium' ),
				'category'            => 'reatrium-intranet',
				'input_schema'        => [
					'type'       => 'object',
					'properties' => [
						'days' => [
							'type'    => 'integer',
							'default' => 14,
						],
					],
				],
				'output_schema'       => [
					'type'       => 'object',
					'properties' => [
						'summary' => [ 'type' => 'string' ],
						'count'   => [ 'type' => 'integer' ],
					],
				],
				'permission_callback' => static fn() => ReAtrium_Isolation::is_intranet_user(),
				'execute_callback'    => [ $this, 'execute_summarize_updates' ],
			]
		);
	}

	public function execute_summarize_updates( array $input = [] ): array {
		$days  = min( 90, max( 1, (int) ( $input['days'] ?? 14 ) ) );
		$posts = get_posts( [
			'post_type'      => 'reatrium_announce',
			'post_status'    => 'publish',
			'posts_per_page' => 15,
			'date_query'     => [ [ 'after' => $days . ' days ago' ] ],
			'reatrium_internal_query' => true,
		] );

		if ( empty( $posts ) ) {
			return [
				'summary' => __( 'No announcements posted in this period.', 'reatrium' ),
				'count'   => 0,
			];
		}

		$corpus = '';
		foreach ( $posts as $post ) {
			$corpus .= sprintf(
				"- [%s] %s: %s\n",
				get_the_date( 'Y-m-d', $post ),
				$post->post_title,
				wp_strip_all_tags( $post->post_content )
			);
		}

		$ai = ReAtrium_AI_Gateway::generate(
			"Summarize these company announcements into a concise bulleted 'Catch Me Up' digest for an employee:\n\n" . $corpus,
			[
				'agent_slug'  => 'reatrium-digest',
				'module'      => 'announcements',
				'zone'        => 'intranet',
				'sensitivity' => 'internal',
				'system'      => 'You are an internal communications assistant. Be concise, accurate, and highlight action items.',
			]
		);

		$summary = $ai['ok']
			? $ai['text']
			: sprintf(
				/* translators: 1: error message, 2: announcement count */
				__( 'AI digest unavailable (%1$s). %2$d recent announcement(s) are listed below.', 'reatrium' ),
				$ai['error'],
				count( $posts )
			);

		return [
			'summary' => $summary,
			'count'   => count( $posts ),
		];
	}

	/** @var array|null Cached digest output for the current request. */
	private ?array $digest_result = null;

	public function register_portal_view( array $views ): array {
		$views['home'] = [
			'label'          => __( 'Home & Feed', 'reatrium' ),
			'icon'           => '🏠',
			'description'    => __( 'Company updates, pinned alerts & AI digest', 'reatrium' ),
			'callback'       => [ $this, 'render_portal_view' ],
			'left_callback'  => [ $this, 'render_left_rail' ],
			'right_callback' => [ $this, 'render_right_rail' ],
		];
		return $views;
	}

	/**
	 * Handle quick announcement creation, pin toggle, acknowledge, and delete before HTML output.
	 */
	public function handle_portal_post( string $current_view ): void {
		if ( $current_view !== 'home' ) {
			return;
		}

		if ( isset( $_POST['reatrium_post_announce'] ) && check_admin_referer( 'reatrium_announce_nonce' ) && current_user_can( 'publish_posts' ) ) {
			$title   = sanitize_text_field( wp_unslash( $_POST['announce_title'] ?? '' ) );
			$content = wp_kses_post( wp_unslash( $_POST['announce_content'] ?? '' ) );
			$dept    = sanitize_text_field( wp_unslash( $_POST['announce_dept'] ?? 'All Company' ) );
			$pinned  = ! empty( $_POST['announce_pinned'] ) ? '1' : '0';

			if ( $title !== '' && $content !== '' ) {
				$post_id = wp_insert_post( [
					'post_type'    => 'reatrium_announce',
					'post_status'  => 'publish',
					'post_title'   => $title,
					'post_content' => $content,
					'post_author'  => get_current_user_id(),
				] );
				if ( $post_id && ! is_wp_error( $post_id ) ) {
					update_post_meta( $post_id, '_reatrium_pinned', $pinned );
					update_post_meta( $post_id, '_reatrium_announce_dept', $dept ?: 'All Company' );
					wp_safe_redirect( add_query_arg( 'reatrium_notice', 'announce_published', ReAtrium_Portal::portal_url( 'home' ) ) );
					exit;
				}
			}
		}

		// Employee read-acknowledgement toggle.
		if ( isset( $_POST['reatrium_ack_announce'] ) && check_admin_referer( 'reatrium_announce_action_nonce' ) ) {
			$post_id = absint( $_POST['announce_id'] ?? 0 );
			if ( $post_id > 0 && get_post_type( $post_id ) === 'reatrium_announce' ) {
				$acks = (array) get_post_meta( $post_id, '_reatrium_ack_users', true );
				$acks = array_values( array_filter( array_map( 'intval', $acks ) ) );
				$uid  = get_current_user_id();
				if ( ! in_array( $uid, $acks, true ) ) {
					$acks[] = $uid;
					update_post_meta( $post_id, '_reatrium_ack_users', $acks );
				}
				wp_safe_redirect( ReAtrium_Portal::portal_url( 'home' ) );
				exit;
			}
		}

		// Editor pin/unpin or delete.
		if ( isset( $_POST['reatrium_manage_announce'] ) && check_admin_referer( 'reatrium_announce_action_nonce' ) && current_user_can( 'edit_others_posts' ) ) {
			$post_id = absint( $_POST['announce_id'] ?? 0 );
			$action  = sanitize_key( wp_unslash( $_POST['reatrium_manage_announce'] ) );
			if ( $post_id > 0 && get_post_type( $post_id ) === 'reatrium_announce' ) {
				if ( $action === 'toggle_pin' ) {
					$current = get_post_meta( $post_id, '_reatrium_pinned', true ) === '1';
					update_post_meta( $post_id, '_reatrium_pinned', $current ? '0' : '1' );
				} elseif ( $action === 'delete' ) {
					wp_trash_post( $post_id );
				}
				wp_safe_redirect( ReAtrium_Portal::portal_url( 'home' ) );
				exit;
			}
		}
		// Handle "Catch Me Up" AI Digest request before rendering so right rail can show it cleanly.
		if ( isset( $_POST['reatrium_catch_me_up'] ) && check_admin_referer( 'reatrium_digest_nonce' ) ) {
			$this->digest_result = $this->execute_summarize_updates( [ 'days' => 14 ] );
		}
	}

	/**
	 * Left Rail: Department channel filters with live counts + mobile dropdown.
	 */
	public function render_left_rail(): void {
		$filter_dept = sanitize_text_field( wp_unslash( $_GET['dept'] ?? '' ) );
		$departments = array_values( array_unique( array_merge( [ 'All Company' ], (array) get_option( 'reatrium_departments', [ 'General', 'Operations', 'IT', 'HR', 'Sales' ] ) ) ) );

		$all_ids = get_posts( [
			'post_type'               => 'reatrium_announce',
			'post_status'             => 'publish',
			'posts_per_page'          => 200,
			'fields'                  => 'ids',
			'reatrium_internal_query' => true,
		] );

		$counts = [];
		foreach ( $departments as $d ) {
			$counts[ $d ] = 0;
		}
		foreach ( $all_ids as $pid ) {
			$d            = (string) get_post_meta( (int) $pid, '_reatrium_announce_dept', true ) ?: 'All Company';
			$counts[ $d ] = ( $counts[ $d ] ?? 0 ) + 1;
		}

		$items = [
			[
				'key'           => '',
				'label'         => __( 'All Updates', 'reatrium' ),
				'url'           => ReAtrium_Portal::portal_url( 'home' ),
				'count'         => count( $all_ids ),
				'divider_after' => true,
			],
		];

		foreach ( $departments as $dept ) {
			$items[] = [
				'key'   => $dept,
				'label' => $dept,
				'url'   => add_query_arg( 'dept', $dept, ReAtrium_Portal::portal_url( 'home' ) ),
				'count' => $counts[ $dept ] ?? 0,
				'color' => ReAtrium_Portal::dept_color( $dept ),
			];
		}

		ReAtrium_Portal::render_filter_rail(
			$items,
			$filter_dept,
			__( 'Click to filter by Department', 'reatrium' )
		);
	}

	/**
	 * Right Rail: Catch Me Up AI Digest, At a Glance KPIs, and Quick Announcement Composer.
	 */
	public function render_right_rail(): void {
		$departments = array_values( array_unique( array_merge( [ 'All Company' ], (array) get_option( 'reatrium_departments', [ 'General', 'Operations', 'IT', 'HR', 'Sales' ] ) ) ) );
		$current_uid = get_current_user_id();

		$recent_ids = get_posts( [
			'post_type'               => 'reatrium_announce',
			'post_status'             => 'publish',
			'posts_per_page'          => 100,
			'date_query'              => [ [ 'after' => '14 days ago' ] ],
			'fields'                  => 'ids',
			'reatrium_internal_query' => true,
		] );

		$pinned_ids = get_posts( [
			'post_type'               => 'reatrium_announce',
			'post_status'             => 'publish',
			'posts_per_page'          => 50,
			'meta_key'                => '_reatrium_pinned',
			'meta_value'              => '1',
			'fields'                  => 'ids',
			'reatrium_internal_query' => true,
		] );

		$waiting = 0;
		foreach ( $pinned_ids as $pid ) {
			$acks = array_map( 'intval', (array) get_post_meta( (int) $pid, '_reatrium_ack_users', true ) );
			if ( ! in_array( $current_uid, $acks, true ) ) {
				$waiting++;
			}
		}
		?>
		<div class="ra-widget">
			<form method="post" style="margin:0;">
				<?php wp_nonce_field( 'reatrium_digest_nonce' ); ?>
				<button type="submit" name="reatrium_catch_me_up" value="1" class="ra-btn-primary">
					✨ <?php esc_html_e( 'Generate last 14 day digest', 'reatrium' ); ?>
				</button>
			</form>
			<?php if ( is_array( $this->digest_result ) ) : ?>
				<div class="reatrium-ai-box">
					<?php echo wp_kses_post( wpautop( esc_html( $this->digest_result['summary'] ) ) ); ?>
				</div>
			<?php endif; ?>
		</div>

		<div class="ra-widget">
			<h3><?php esc_html_e( 'At a glance', 'reatrium' ); ?></h3>
			<div class="ra-stat-list">
				<div class="ra-stat-row">
					<span class="ra-stat-label">
						<span class="ra-dot" style="background:var(--ra-accent-text);"></span>
						<span><?php esc_html_e( 'Waiting on you', 'reatrium' ); ?></span>
					</span>
					<span class="ra-stat-val is-accent"><?php echo esc_html( (string) $waiting ); ?></span>
				</div>
				<div class="ra-stat-row">
					<span class="ra-stat-label">
						<span class="ra-dot" style="background:#38bdf8;"></span>
						<span><?php esc_html_e( 'Pinned', 'reatrium' ); ?></span>
					</span>
					<span class="ra-stat-val"><?php echo esc_html( (string) count( $pinned_ids ) ); ?></span>
				</div>
				<div class="ra-stat-row">
					<span class="ra-stat-label">
						<span class="ra-dot" style="background:#94a3b8;"></span>
						<span><?php esc_html_e( 'Updates in 14 days', 'reatrium' ); ?></span>
					</span>
					<span class="ra-stat-val"><?php echo esc_html( (string) count( $recent_ids ) ); ?></span>
				</div>
			</div>
		</div>

		<?php if ( current_user_can( 'publish_posts' ) ) : ?>
			<div class="ra-widget">
				<button class="ra-rail-action" type="button" data-ra-modal-open="raAnnounceModal">
					<span><?php esc_html_e( 'Post a company announcement', 'reatrium' ); ?></span>
					<span class="ra-rail-action-plus">+</span>
				</button>
			</div>

			<dialog class="ra-modal" id="raAnnounceModal" aria-labelledby="raAnnounceModalTitle">
				<div class="ra-modal-head">
					<h2 id="raAnnounceModalTitle"><?php esc_html_e( 'Post a company announcement', 'reatrium' ); ?></h2>
					<button class="ra-modal-close" type="button" data-ra-modal-close aria-label="<?php esc_attr_e( 'Close', 'reatrium' ); ?>">✕</button>
				</div>
				<form method="post">
					<?php wp_nonce_field( 'reatrium_announce_nonce' ); ?>
					<div class="ra-modal-body">
						<div class="ra-modal-field">
							<label for="raAnnounceTitle"><?php esc_html_e( 'Announcement title', 'reatrium' ); ?></label>
							<input type="text" id="raAnnounceTitle" name="announce_title" placeholder="<?php esc_attr_e( 'e.g. Q1 Product Roadmap & Kickoff', 'reatrium' ); ?>" required>
						</div>
						<div style="display:grid;grid-template-columns:1fr auto;gap:14px;align-items:end;">
							<div class="ra-modal-field">
								<label for="raAnnounceDept"><?php esc_html_e( 'Audience / Department', 'reatrium' ); ?></label>
								<select id="raAnnounceDept" name="announce_dept">
									<?php foreach ( $departments as $dept ) : ?>
										<option value="<?php echo esc_attr( $dept ); ?>"><?php echo esc_html( $dept ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<label style="display:inline-flex;align-items:center;gap:7px;font-size:13px;padding-bottom:9px;cursor:pointer;white-space:nowrap;">
								<input type="checkbox" name="announce_pinned" value="1" style="width:auto;"> <?php esc_html_e( 'Pin & require ack', 'reatrium' ); ?>
							</label>
						</div>
						<div class="ra-modal-field">
							<label for="raAnnounceBody"><?php esc_html_e( 'Message', 'reatrium' ); ?></label>
							<textarea id="raAnnounceBody" name="announce_content" rows="5" placeholder="<?php esc_attr_e( 'Write your update for the team...', 'reatrium' ); ?>" required></textarea>
						</div>
					</div>
					<div class="ra-modal-foot">
						<button class="ra-btn-ghost" type="button" data-ra-modal-close><?php esc_html_e( 'Cancel', 'reatrium' ); ?></button>
						<button type="submit" name="reatrium_post_announce" value="1" class="ra-btn-solid">
							<?php esc_html_e( 'Publish announcement', 'reatrium' ); ?>
						</button>
					</div>
				</form>
			</dialog>
		<?php endif; ?>
		<?php
	}

	public function render_portal_view(): void {
		$notice_key    = sanitize_key( wp_unslash( $_GET['reatrium_notice'] ?? '' ) );
		$posted_notice = $notice_key === 'announce_published' ? __( 'Announcement published.', 'reatrium' ) : '';
		$filter_dept   = sanitize_text_field( wp_unslash( $_GET['dept'] ?? '' ) );

		$base_meta = [];
		if ( $filter_dept !== '' ) {
			$base_meta[] = [
				'key'   => '_reatrium_announce_dept',
				'value' => $filter_dept,
			];
		}

		// Fetch pinned announcements first, then fill up to 20 with recent unpinned posts.
		$pinned_meta   = $base_meta;
		$pinned_meta[] = [
			'key'   => '_reatrium_pinned',
			'value' => '1',
		];

		$pinned_posts = get_posts( [
			'post_type'               => 'reatrium_announce',
			'post_status'             => 'publish',
			'posts_per_page'          => 20,
			'orderby'                 => 'date',
			'order'                   => 'DESC',
			'meta_query'              => $pinned_meta,
			'reatrium_internal_query' => true,
		] );

		$pinned_ids = wp_list_pluck( $pinned_posts, 'ID' );
		$remaining  = max( 0, 20 - count( $pinned_posts ) );
		$other_args = [
			'post_type'               => 'reatrium_announce',
			'post_status'             => 'publish',
			'posts_per_page'          => $remaining,
			'orderby'                 => 'date',
			'order'                   => 'DESC',
			'post__not_in'            => $pinned_ids,
			'reatrium_internal_query' => true,
		];
		if ( ! empty( $base_meta ) ) {
			$other_args['meta_query'] = $base_meta;
		}

		$other         = $remaining > 0 ? get_posts( $other_args ) : [];
		$announcements = array_merge( $pinned_posts, $other );
		$current_uid   = get_current_user_id();
		?>
		<?php if ( $posted_notice !== '' ) : ?>
			<div class="reatrium-alert is-ok"><?php echo esc_html( $posted_notice ); ?></div>
		<?php endif; ?>

		<?php if ( empty( $announcements ) ) : ?>
			<div class="ra-widget">
				<p class="reatrium-muted" style="margin:0;"><?php esc_html_e( 'No announcements found for this filter.', 'reatrium' ); ?></p>
			</div>
		<?php else : ?>
			<?php foreach ( $announcements as $item ) : ?>
				<?php
				$is_pinned   = get_post_meta( $item->ID, '_reatrium_pinned', true ) === '1';
				$dept        = (string) get_post_meta( $item->ID, '_reatrium_announce_dept', true ) ?: 'All Company';
				$acks        = array_values( array_filter( array_map( 'intval', (array) get_post_meta( $item->ID, '_reatrium_ack_users', true ) ) ) );
				$user_ack    = in_array( $current_uid, $acks, true );
				$author_name = (string) get_the_author_meta( 'display_name', (int) $item->post_author );
				$initials    = ReAtrium_Portal::user_initials( $author_name );
				$dot_color   = ReAtrium_Portal::dept_color( $dept );
				?>
				<article class="ra-card" id="post-<?php echo esc_attr( $item->ID ); ?>">
					<?php if ( $is_pinned ) : ?>
						<div class="ra-pinned-strip">
							<span class="ra-pinned-tag">📌 <?php esc_html_e( 'Pinned', 'reatrium' ); ?></span>
							<?php if ( ! $user_ack ) : ?>
								<span class="ra-pinned-note"><?php esc_html_e( 'Needs your acknowledgement', 'reatrium' ); ?></span>
							<?php endif; ?>
						</div>
					<?php endif; ?>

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
									<span><?php echo esc_html( get_the_date( 'M j', $item ) ); ?></span>
									<?php if ( current_user_can( 'edit_others_posts' ) ) : ?>
										<div class="ra-popover-anchor">
											<button class="ra-more-btn" type="button" data-ra-popover-target="post-menu-<?php echo esc_attr( $item->ID ); ?>" aria-label="<?php esc_attr_e( 'Post actions', 'reatrium' ); ?>">•••</button>
											<div class="ra-popover" id="post-menu-<?php echo esc_attr( $item->ID ); ?>" style="min-width:155px;">
												<form method="post" style="margin:0;">
													<?php wp_nonce_field( 'reatrium_announce_action_nonce' ); ?>
													<input type="hidden" name="announce_id" value="<?php echo esc_attr( $item->ID ); ?>">
													<button type="submit" name="reatrium_manage_announce" value="toggle_pin" class="ra-menu-item">
														<?php echo $is_pinned ? esc_html__( 'Unpin post', 'reatrium' ) : esc_html__( 'Pin to top', 'reatrium' ); ?>
													</button>
													<button type="submit" name="reatrium_manage_announce" value="delete" class="ra-menu-item is-danger" onclick="return confirm('<?php echo esc_js( __( 'Move this announcement to Trash?', 'reatrium' ) ); ?>');">
														<?php esc_html_e( 'Delete post', 'reatrium' ); ?>
													</button>
												</form>
											</div>
										</div>
									<?php endif; ?>
								</div>
							</div>

							<h2 class="ra-post-title"><?php echo esc_html( $item->post_title ); ?></h2>
							<div class="ra-post-body">
								<?php echo wp_kses_post( wpautop( $item->post_content ) ); ?>
							</div>

							<?php if ( $is_pinned ) : ?>
								<div class="ra-post-actions">
									<?php if ( $user_ack ) : ?>
										<span class="ra-ack-btn is-acked">✓ <?php esc_html_e( 'Acknowledged', 'reatrium' ); ?></span>
									<?php else : ?>
										<form method="post" style="margin:0;">
											<?php wp_nonce_field( 'reatrium_announce_action_nonce' ); ?>
											<input type="hidden" name="announce_id" value="<?php echo esc_attr( $item->ID ); ?>">
											<button type="submit" name="reatrium_ack_announce" value="1" class="ra-ack-btn">
												✓ <?php esc_html_e( 'Acknowledge', 'reatrium' ); ?>
											</button>
										</form>
									<?php endif; ?>
									<span class="ra-ack-count">
										<?php
										/* translators: %d: number of acknowledgements */
										echo esc_html( sprintf( _n( '%d person has acknowledged', '%d people have acknowledged', count( $acks ), 'reatrium' ), count( $acks ) ) );
										?>
									</span>
								</div>
							<?php endif; ?>
						</div>
					</div>
				</article>
			<?php endforeach; ?>
		<?php endif; ?>
		<?php
	}
}
