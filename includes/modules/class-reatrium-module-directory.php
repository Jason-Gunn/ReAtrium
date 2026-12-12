<?php
/**
 * Module: People & Org Directory (with AI Expert Finder).
 *
 * @package ReAtrium
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ReAtrium_Module_Directory extends ReAtrium_Abstract_Module {

	public function id(): string {
		return 'directory';
	}

	public function name(): string {
		return __( 'People & Org Directory', 'reatrium' );
	}

	public function description(): string {
		return __( 'Team directory with departments, job titles, skills, and an AI Expert Finder.', 'reatrium' );
	}

	public function icon(): string {
		return '👥';
	}

	public function is_core(): bool {
		return true;
	}

	public function abilities(): array {
		return [ 'reatrium/find-expert' ];
	}

	public function agents(): array {
		return [
			[
				'slug'              => 'reatrium-directory',
				'name'              => 'ReAtrium People Finder',
				'description'       => 'Matches employee questions to colleagues and departments.',
				'allowed_abilities' => [ 'reatrium/find-expert', 'aigis/check-guardrail' ],
				'pii_policy'        => 'warn',
			],
		];
	}

	public function register( ReAtrium_Loader $loader ): void {
		$loader->add_action( 'show_user_profile', $this, 'render_profile_fields' );
		$loader->add_action( 'edit_user_profile', $this, 'render_profile_fields' );
		$loader->add_action( 'personal_options_update', $this, 'save_profile_fields' );
		$loader->add_action( 'edit_user_profile_update', $this, 'save_profile_fields' );
		$loader->add_action( 'wp_abilities_api_init', $this, 'register_abilities' );
		$loader->add_filter( 'reatrium_portal_views', $this, 'register_portal_view' );
		$loader->add_action( 'reatrium_portal_before_render', $this, 'handle_portal_post' );
	}

	public function render_profile_fields( WP_User $user ): void {
		$departments = (array) get_option( 'reatrium_departments', [ 'General' ] );
		$dept        = (string) get_user_meta( $user->ID, 'reatrium_department', true );
		$title       = (string) get_user_meta( $user->ID, 'reatrium_job_title', true );
		$skills      = (string) get_user_meta( $user->ID, 'reatrium_skills', true );
		?>
		<h3><?php esc_html_e( 'ReAtrium Directory Profile', 'reatrium' ); ?></h3>
		<table class="form-table">
			<tr>
				<th><label for="reatrium_job_title"><?php esc_html_e( 'Job Title', 'reatrium' ); ?></label></th>
				<td><input type="text" name="reatrium_job_title" id="reatrium_job_title" value="<?php echo esc_attr( $title ); ?>" class="regular-text"></td>
			</tr>
			<tr>
				<th><label for="reatrium_department"><?php esc_html_e( 'Department', 'reatrium' ); ?></label></th>
				<td>
					<select name="reatrium_department" id="reatrium_department">
						<option value=""><?php esc_html_e( '— Select —', 'reatrium' ); ?></option>
						<?php foreach ( $departments as $d ) : ?>
							<option value="<?php echo esc_attr( $d ); ?>" <?php selected( $dept, $d ); ?>><?php echo esc_html( $d ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th><label for="reatrium_skills"><?php esc_html_e( 'Skills / Responsibilities', 'reatrium' ); ?></label></th>
				<td><input type="text" name="reatrium_skills" id="reatrium_skills" value="<?php echo esc_attr( $skills ); ?>" class="large-text" placeholder="e.g. AWS, Payroll, Onboarding, WordPress"></td>
			</tr>
		</table>
		<?php
	}

	public function save_profile_fields( int $user_id ): void {
		if ( ! current_user_can( 'edit_user', $user_id ) ) {
			return;
		}
		if ( isset( $_POST['reatrium_job_title'] ) ) {
			update_user_meta( $user_id, 'reatrium_job_title', sanitize_text_field( wp_unslash( $_POST['reatrium_job_title'] ) ) );
		}
		if ( isset( $_POST['reatrium_department'] ) ) {
			update_user_meta( $user_id, 'reatrium_department', sanitize_text_field( wp_unslash( $_POST['reatrium_department'] ) ) );
		}
		if ( isset( $_POST['reatrium_skills'] ) ) {
			update_user_meta( $user_id, 'reatrium_skills', sanitize_text_field( wp_unslash( $_POST['reatrium_skills'] ) ) );
		}
	}

	public function register_abilities(): void {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}

		wp_register_ability(
			'reatrium/find-expert',
			[
				'label'               => __( 'Find Internal Expert', 'reatrium' ),
				'description'         => __( 'Finds the right colleague or department for a topic based on the company directory.', 'reatrium' ),
				'category'            => 'reatrium-intranet',
				'input_schema'        => [
					'type'       => 'object',
					'properties' => [
						'query' => [ 'type' => 'string' ],
					],
					'required'   => [ 'query' ],
				],
				'output_schema'       => [
					'type'       => 'object',
					'properties' => [
						'recommendation' => [ 'type' => 'string' ],
					],
				],
				'permission_callback' => static fn() => ReAtrium_Isolation::is_intranet_user(),
				'execute_callback'    => [ $this, 'execute_find_expert' ],
			]
		);
	}

	public function execute_find_expert( array $input ): array {
		$query = sanitize_text_field( $input['query'] ?? '' );
		$users = get_users( [
			'role__in' => ReAtrium_Isolation::allowed_roles(),
			'number'   => 100,
			'orderby'  => 'display_name',
		] );

		$roster = '';
		foreach ( $users as $u ) {
			$dept   = (string) get_user_meta( $u->ID, 'reatrium_department', true ) ?: 'General';
			$title  = (string) get_user_meta( $u->ID, 'reatrium_job_title', true ) ?: 'Team Member';
			$skills = (string) get_user_meta( $u->ID, 'reatrium_skills', true );
			$roster .= sprintf( "- %s (%s, %s) | Skills: %s | Email: %s\n", $u->display_name, $title, $dept, $skills ?: 'n/a', $u->user_email );
		}

		$ai = ReAtrium_AI_Gateway::generate(
			"Based on the employee directory below, who should the user contact for: '{$query}'? Give 1-3 best matches with why.\n\nDirectory:\n{$roster}",
			[
				'agent_slug'  => 'reatrium-directory',
				'module'      => 'directory',
				'zone'        => 'intranet',
				'sensitivity' => 'internal',
				'system'      => 'You are a helpful internal directory assistant. Only recommend people listed in the directory.',
			]
		);

		return [
			'recommendation' => $ai['ok']
				? $ai['text']
				: sprintf( __( 'AI unavailable (%s). Browse the directory cards below.', 'reatrium' ), $ai['error'] ),
		];
	}

	private ?array $expert_result = null;
	private string $expert_query  = '';

	public function register_portal_view( array $views ): array {
		$views['directory'] = [
			'label'          => __( 'People Directory', 'reatrium' ),
			'icon'           => '👥',
			'description'    => __( 'Browse teammates, skills & AI Expert Finder', 'reatrium' ),
			'callback'       => [ $this, 'render_portal_view' ],
			'left_callback'  => [ $this, 'render_left_rail' ],
			'right_callback' => [ $this, 'render_right_rail' ],
		];
		return $views;
	}

	/**
	 * Handle self-service profile updates from the People Directory portal view.
	 */
	public function handle_portal_post( string $current_view ): void {
		if ( $current_view !== 'directory' ) {
			return;
		}

		if ( isset( $_POST['reatrium_update_my_profile'] ) && check_admin_referer( 'reatrium_my_profile_nonce' ) ) {
			$uid = get_current_user_id();
			if ( $uid > 0 ) {
				update_user_meta( $uid, 'reatrium_job_title', sanitize_text_field( wp_unslash( $_POST['my_job_title'] ?? '' ) ) );
				update_user_meta( $uid, 'reatrium_department', sanitize_text_field( wp_unslash( $_POST['my_department'] ?? '' ) ) );
				update_user_meta( $uid, 'reatrium_location', sanitize_text_field( wp_unslash( $_POST['my_location'] ?? '' ) ) );
				update_user_meta( $uid, 'reatrium_skills', sanitize_text_field( wp_unslash( $_POST['my_skills'] ?? '' ) ) );
				wp_safe_redirect( add_query_arg( 'reatrium_notice', 'profile_saved', ReAtrium_Portal::portal_url( 'directory' ) ) );
				exit;
			}
		}
		if ( isset( $_POST['reatrium_find_expert'] ) && check_admin_referer( 'reatrium_directory_nonce' ) ) {
			$this->expert_query  = sanitize_text_field( wp_unslash( $_POST['expert_query'] ?? '' ) );
			$this->expert_result = $this->execute_find_expert( [ 'query' => $this->expert_query ] );
		}
	}

	/**
	 * Left Rail: Department filter list with headcounts + mobile dropdown.
	 */
	public function render_left_rail(): void {
		$filter_dept = sanitize_text_field( wp_unslash( $_GET['dept'] ?? '' ) );
		$departments = (array) get_option( 'reatrium_departments', [ 'General', 'Operations', 'IT', 'HR', 'Sales' ] );
		$all_users   = get_users( [
			'role__in' => ReAtrium_Isolation::allowed_roles(),
			'number'   => 100,
			'orderby'  => 'display_name',
		] );

		$counts = [];
		foreach ( $departments as $d ) {
			$counts[ $d ] = 0;
		}
		foreach ( $all_users as $u ) {
			$d            = (string) get_user_meta( $u->ID, 'reatrium_department', true ) ?: 'General';
			$counts[ $d ] = ( $counts[ $d ] ?? 0 ) + 1;
		}

		$items = [
			[
				'key'           => '',
				'label'         => __( 'All People', 'reatrium' ),
				'url'           => ReAtrium_Portal::portal_url( 'directory' ),
				'count'         => count( $all_users ),
				'divider_after' => true,
			],
		];

		foreach ( $departments as $dept ) {
			$items[] = [
				'key'   => $dept,
				'label' => $dept,
				'url'   => add_query_arg( 'dept', $dept, ReAtrium_Portal::portal_url( 'directory' ) ),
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
	 * Right Rail: AI Expert Finder + Edit My Directory Profile composer.
	 */
	public function render_right_rail(): void {
		$departments = (array) get_option( 'reatrium_departments', [ 'General', 'Operations', 'IT', 'HR', 'Sales' ] );
		$total_users = count( get_users( [
			'role__in' => ReAtrium_Isolation::allowed_roles(),
			'number'   => 100,
			'fields'   => 'ID',
		] ) );
		$me_id       = get_current_user_id();
		$my_title    = (string) get_user_meta( $me_id, 'reatrium_job_title', true );
		$my_dept     = (string) get_user_meta( $me_id, 'reatrium_department', true );
		$my_location = (string) get_user_meta( $me_id, 'reatrium_location', true );
		$my_skills   = (string) get_user_meta( $me_id, 'reatrium_skills', true );
		?>
		<div class="ra-widget">
			<form method="post" style="display:flex;flex-direction:column;gap:8px;margin:0;">
				<?php wp_nonce_field( 'reatrium_directory_nonce' ); ?>
				<input type="text" name="expert_query" class="ra-input" value="<?php echo esc_attr( $this->expert_query ); ?>" placeholder="<?php esc_attr_e( 'Who handles AWS, payroll...?', 'reatrium' ); ?>" required>
				<button type="submit" name="reatrium_find_expert" value="1" class="ra-btn-primary">
					✨ <?php esc_html_e( 'Find internal expert', 'reatrium' ); ?>
				</button>
			</form>
			<p class="ra-widget-desc"><?php esc_html_e( 'Match a topic or tool to the right teammate.', 'reatrium' ); ?></p>
			<?php if ( is_array( $this->expert_result ) ) : ?>
				<div class="reatrium-ai-box">
					<?php echo wp_kses_post( wpautop( esc_html( $this->expert_result['recommendation'] ) ) ); ?>
				</div>
			<?php endif; ?>
		</div>

		<div class="ra-widget">
			<h3><?php esc_html_e( 'At a glance', 'reatrium' ); ?></h3>
			<div class="ra-stat-list">
				<div class="ra-stat-row">
					<span class="ra-stat-label">
						<span class="ra-dot" style="background:var(--ra-accent-text);"></span>
						<span><?php esc_html_e( 'Team members', 'reatrium' ); ?></span>
					</span>
					<span class="ra-stat-val is-accent"><?php echo esc_html( (string) $total_users ); ?></span>
				</div>
				<div class="ra-stat-row">
					<span class="ra-stat-label">
						<span class="ra-dot" style="background:#38bdf8;"></span>
						<span><?php esc_html_e( 'Departments', 'reatrium' ); ?></span>
					</span>
					<span class="ra-stat-val"><?php echo esc_html( (string) count( $departments ) ); ?></span>
				</div>
			</div>
		</div>

		<div class="ra-widget">
			<button class="ra-rail-action" type="button" data-ra-modal-open="raEditProfileModal">
				<span><?php esc_html_e( 'Edit my directory profile', 'reatrium' ); ?></span>
				<span class="ra-rail-action-plus">+</span>
			</button>
		</div>

		<dialog class="ra-modal" id="raEditProfileModal" aria-labelledby="raEditProfileTitle">
			<div class="ra-modal-head">
				<h2 id="raEditProfileTitle"><?php esc_html_e( 'Edit my directory profile', 'reatrium' ); ?></h2>
				<button class="ra-modal-close" type="button" data-ra-modal-close aria-label="<?php esc_attr_e( 'Close', 'reatrium' ); ?>">✕</button>
			</div>
			<form method="post">
				<?php wp_nonce_field( 'reatrium_my_profile_nonce' ); ?>
				<div class="ra-modal-body">
					<div class="ra-modal-field">
						<label for="raMyTitle"><?php esc_html_e( 'Job title', 'reatrium' ); ?></label>
						<input type="text" id="raMyTitle" name="my_job_title" value="<?php echo esc_attr( $my_title ); ?>" placeholder="<?php esc_attr_e( 'e.g. Operations Manager', 'reatrium' ); ?>">
					</div>
					<div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
						<div class="ra-modal-field">
							<label for="raMyDept"><?php esc_html_e( 'Department', 'reatrium' ); ?></label>
							<select id="raMyDept" name="my_department">
								<option value=""><?php esc_html_e( '— Select —', 'reatrium' ); ?></option>
								<?php foreach ( $departments as $d ) : ?>
									<option value="<?php echo esc_attr( $d ); ?>" <?php selected( $my_dept, $d ); ?>><?php echo esc_html( $d ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="ra-modal-field">
							<label for="raMyLoc"><?php esc_html_e( 'Location / Time Zone', 'reatrium' ); ?></label>
							<input type="text" id="raMyLoc" name="my_location" value="<?php echo esc_attr( $my_location ); ?>" placeholder="<?php esc_attr_e( 'e.g. Austin, TX (CT)', 'reatrium' ); ?>">
						</div>
					</div>
					<div class="ra-modal-field">
						<label for="raMySkills"><?php esc_html_e( 'Skills & responsibilities', 'reatrium' ); ?></label>
						<input type="text" id="raMySkills" name="my_skills" value="<?php echo esc_attr( $my_skills ); ?>" placeholder="<?php esc_attr_e( 'e.g. AWS, Payroll, Onboarding, WordPress', 'reatrium' ); ?>">
					</div>
				</div>
				<div class="ra-modal-foot">
					<button class="ra-btn-ghost" type="button" data-ra-modal-close><?php esc_html_e( 'Cancel', 'reatrium' ); ?></button>
					<button type="submit" name="reatrium_update_my_profile" value="1" class="ra-btn-solid">
						<?php esc_html_e( 'Save profile', 'reatrium' ); ?>
					</button>
				</div>
			</form>
		</dialog>
		<?php
	}

	public function render_portal_view(): void {
		$notice_key  = sanitize_key( wp_unslash( $_GET['reatrium_notice'] ?? '' ) );
		$notice      = $notice_key === 'profile_saved' ? __( 'Your directory profile has been updated.', 'reatrium' ) : '';
		$filter_dept = sanitize_text_field( wp_unslash( $_GET['dept'] ?? '' ) );
		$filter_q    = sanitize_text_field( wp_unslash( $_GET['q'] ?? '' ) );

		$all_users = get_users( [
			'role__in' => ReAtrium_Isolation::allowed_roles(),
			'number'   => 100,
			'orderby'  => 'display_name',
		] );

		$users = array_values(
			array_filter(
				$all_users,
				static function ( WP_User $u ) use ( $filter_dept, $filter_q ): bool {
					$dept   = (string) get_user_meta( $u->ID, 'reatrium_department', true ) ?: 'General';
					$title  = (string) get_user_meta( $u->ID, 'reatrium_job_title', true );
					$skills = (string) get_user_meta( $u->ID, 'reatrium_skills', true );
					$loc    = (string) get_user_meta( $u->ID, 'reatrium_location', true );

					if ( $filter_dept !== '' && strcasecmp( $dept, $filter_dept ) !== 0 ) {
						return false;
					}
					if ( $filter_q !== '' ) {
						$haystack = mb_strtolower( $u->display_name . ' ' . $title . ' ' . $dept . ' ' . $skills . ' ' . $loc, 'UTF-8' );
						if ( ! str_contains( $haystack, mb_strtolower( $filter_q, 'UTF-8' ) ) ) {
							return false;
						}
					}
					return true;
				}
			)
		);
		?>
		<?php if ( $notice !== '' ) : ?>
			<div class="reatrium-alert is-ok"><?php echo esc_html( $notice ); ?></div>
		<?php endif; ?>

		<?php if ( $filter_q !== '' ) : ?>
			<div class="ra-stage-toolbar">
				<span class="reatrium-muted">
					<?php echo esc_html( sprintf( __( 'Filtered by: "%s"', 'reatrium' ), $filter_q ) ); ?>
				</span>
				<a class="ra-btn" href="<?php echo esc_url( ReAtrium_Portal::portal_url( 'directory' ) ); ?>"><?php esc_html_e( 'Clear filter', 'reatrium' ); ?></a>
			</div>
		<?php endif; ?>

		<?php if ( empty( $users ) ) : ?>
			<div class="ra-widget">
				<p class="reatrium-muted" style="margin:0;"><?php esc_html_e( 'No team members match this filter.', 'reatrium' ); ?></p>
			</div>
		<?php else : ?>
			<div class="reatrium-grid">
				<?php foreach ( $users as $u ) : ?>
					<?php
					$dept      = (string) get_user_meta( $u->ID, 'reatrium_department', true ) ?: 'General';
					$title     = (string) get_user_meta( $u->ID, 'reatrium_job_title', true ) ?: 'Team Member';
					$skills    = (string) get_user_meta( $u->ID, 'reatrium_skills', true );
					$loc       = (string) get_user_meta( $u->ID, 'reatrium_location', true );
					$dot_color = ReAtrium_Portal::dept_color( $dept );
					$initials  = ReAtrium_Portal::user_initials( $u->display_name );
					?>
					<article class="ra-card">
						<div class="ra-post-inner">
							<div class="ra-post-avatar" aria-hidden="true"><?php echo esc_html( $initials ); ?></div>
							<div class="ra-post-content">
								<div class="ra-post-meta-row" style="margin-bottom:2px;">
									<strong style="font-size:14.5px;"><?php echo esc_html( $u->display_name ); ?></strong>
								</div>
								<div class="reatrium-muted" style="margin-bottom:8px;"><?php echo esc_html( $title ); ?></div>
								<div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:8px;font-size:12px;">
									<span class="ra-post-cat">
										<span class="ra-dot" style="background:<?php echo esc_attr( $dot_color ); ?>;"></span>
										<?php echo esc_html( $dept ); ?>
									</span>
									<?php if ( $loc !== '' ) : ?>
										<span class="reatrium-muted">· 📍 <?php echo esc_html( $loc ); ?></span>
									<?php endif; ?>
								</div>
								<?php if ( $skills !== '' ) : ?>
									<div class="ra-post-body" style="margin-bottom:8px;"><p><?php echo esc_html( $skills ); ?></p></div>
								<?php endif; ?>
								<a href="mailto:<?php echo esc_attr( $u->user_email ); ?>" style="font-size:12.5px;color:var(--ra-accent-text);"><?php echo esc_html( $u->user_email ); ?></a>
							</div>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
		<?php
	}
}
