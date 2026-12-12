<?php
/**
 * Module: Unified "Ask ReAtrium" Workspace Assistant.
 *
 * Orchestrates all enabled intranet WordPress 7+ Abilities (core and community)
 * from a single employee workspace command center, governed by AIGIS when active.
 *
 * @package ReAtrium
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ReAtrium_Module_Assistant extends ReAtrium_Abstract_Module {

	public function id(): string {
		return 'assistant';
	}

	public function name(): string {
		return __( 'Ask ReAtrium (AI Assistant)', 'reatrium' );
	}

	public function description(): string {
		return __( 'Unified intranet assistant that orchestrates enabled WordPress 7+ Abilities across Handbook, Directory, Announcements, and community modules.', 'reatrium' );
	}

	public function icon(): string {
		return '✨';
	}

	public function is_core(): bool {
		return true;
	}

	public function agents(): array {
		$intranet_abilities = ReAtrium_Module_Registry::instance()->collect_abilities( 'intranet' );
		$allowed            = array_values( array_unique( array_merge( $intranet_abilities, [ 'aigis/check-guardrail' ] ) ) );

		return [
			[
				'slug'              => 'reatrium-assistant',
				'name'              => 'Ask ReAtrium Workspace Assistant',
				'description'       => 'Unified intranet copilot that routes employee questions across enabled company abilities.',
				'allowed_abilities' => $allowed,
				'pii_policy'        => 'redact',
				'zone'              => 'intranet',
			],
		];
	}

	public function register( ReAtrium_Loader $loader ): void {
		$loader->add_filter( 'reatrium_portal_views', $this, 'register_portal_view', 5 );
	}

	public function register_portal_view( array $views ): array {
		$views['assistant'] = [
			'label'          => __( 'Ask ReAtrium', 'reatrium' ),
			'icon'           => '✨',
			'description'    => __( 'AI assistant across handbook, people & SOPs', 'reatrium' ),
			'callback'       => [ $this, 'render_portal_view' ],
			'left_callback'  => [ $this, 'render_left_rail' ],
			'right_callback' => [ $this, 'render_right_rail' ],
		];
		return $views;
	}

	/**
	 * Left Rail: Quick prompt starters + mobile dropdown.
	 */
	public function render_left_rail(): void {
		$starters = [
			[
				'label' => __( 'Catch me up on recent updates', 'reatrium' ),
				'color' => '#818cf8',
				'prompt' => __( 'Catch me up on recent company announcements.', 'reatrium' ),
			],
			[
				'label' => __( 'PTO & holiday policy', 'reatrium' ),
				'color' => '#ec4899',
				'prompt' => __( 'What is our PTO and holiday policy?', 'reatrium' ),
			],
			[
				'label' => __( 'IT & HR support contacts', 'reatrium' ),
				'color' => '#38bdf8',
				'prompt' => __( 'Who should I contact for IT or HR support?', 'reatrium' ),
			],
			[
				'label' => __( 'VPN & hardware setup', 'reatrium' ),
				'color' => '#f59e0b',
				'prompt' => __( 'How do I set up Okta SSO and WireGuard VPN?', 'reatrium' ),
			],
			[
				'label' => __( 'AI governance guidelines', 'reatrium' ),
				'color' => '#22c55e',
				'prompt' => __( 'What are our AI governance guidelines for public content?', 'reatrium' ),
			],
		];

		$render_buttons = static function () use ( $starters ): void {
			foreach ( $starters as $item ) :
				?>
				<form method="post" style="margin:0;">
					<?php wp_nonce_field( 'reatrium_assistant_nonce' ); ?>
					<input type="hidden" name="reatrium_assistant_ask" value="1">
					<button type="submit" name="assistant_prompt" value="<?php echo esc_attr( $item['prompt'] ); ?>" class="ra-filter-btn">
						<span class="ra-filter-label">
							<span class="ra-dot" style="background:<?php echo esc_attr( $item['color'] ); ?>;"></span>
							<span><?php echo esc_html( $item['label'] ); ?></span>
						</span>
					</button>
				</form>
				<?php
			endforeach;
		};
		?>
		<div class="ra-filter-list">
			<div class="ra-rail-heading"><?php esc_html_e( 'Quick Prompts', 'reatrium' ); ?></div>
			<?php $render_buttons(); ?>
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
						<?php esc_html_e( 'Quick Prompts', 'reatrium' ); ?>
						<span class="ra-mobile-filter-hint">(<?php esc_html_e( 'Click to run a starter question', 'reatrium' ); ?>)</span>
					</span>
				</span>
				<svg class="ra-mobile-filter-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
					<polyline points="6 9 12 15 18 9"></polyline>
				</svg>
			</button>
			<div class="ra-mobile-filter-menu" role="listbox">
				<?php $render_buttons(); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Right Rail: AI / AIGIS Governance Status & Connected WP 7+ Abilities.
	 */
	public function render_right_rail(): void {
		$active_abilities = ReAtrium_Module_Registry::instance()->collect_abilities( 'intranet' );
		$ai_ready         = ReAtrium_AI_Gateway::is_ai_available();
		$aigis_on         = ReAtrium_AI_Gateway::is_aigis_active();
		?>
		<div class="ra-widget">
			<h3><?php esc_html_e( 'Assistant status', 'reatrium' ); ?></h3>
			<div class="ra-stat-list">
				<div class="ra-stat-row">
					<span class="ra-stat-label">
						<span class="ra-dot" style="background:var(--ra-accent-text);"></span>
						<span><?php esc_html_e( 'Active abilities', 'reatrium' ); ?></span>
					</span>
					<span class="ra-stat-val is-accent"><?php echo esc_html( (string) count( $active_abilities ) ); ?></span>
				</div>
				<div class="ra-stat-row">
					<span class="ra-stat-label">
						<span class="ra-dot" style="background:<?php echo $ai_ready ? '#22c55e' : '#f59e0b'; ?>;"></span>
						<span><?php esc_html_e( 'WP 7+ AI Client', 'reatrium' ); ?></span>
					</span>
					<span class="ra-stat-val"><?php echo $ai_ready ? esc_html__( 'Ready', 'reatrium' ) : esc_html__( 'Offline', 'reatrium' ); ?></span>
				</div>
				<div class="ra-stat-row">
					<span class="ra-stat-label">
						<span class="ra-dot" style="background:<?php echo $aigis_on ? '#38bdf8' : '#94a3b8'; ?>;"></span>
						<span><?php esc_html_e( 'Governance', 'reatrium' ); ?></span>
					</span>
					<span class="ra-stat-val"><?php echo $aigis_on ? esc_html__( 'AIGIS', 'reatrium' ) : esc_html__( 'Built-in', 'reatrium' ); ?></span>
				</div>
			</div>
		</div>

		<div class="ra-widget">
			<h3><?php esc_html_e( 'Connected abilities', 'reatrium' ); ?></h3>
			<?php if ( empty( $active_abilities ) ) : ?>
				<p class="ra-widget-desc"><?php esc_html_e( 'Enable intranet modules in Settings → Modules to connect abilities.', 'reatrium' ); ?></p>
			<?php else : ?>
				<div style="display:flex;flex-wrap:wrap;gap:6px;padding:0 12px;">
					<?php foreach ( $active_abilities as $ability ) : ?>
						<code class="ra-code-chip"><?php echo esc_html( $ability ); ?></code>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Execute a cross-module workspace query using all enabled intranet abilities.
	 */
	public function execute_ask_workspace( string $question ): array {
		$question = sanitize_textarea_field( $question );
		if ( $question === '' ) {
			return [
				'ok'         => false,
				'text'       => '',
				'error'      => __( 'Please enter a question.', 'reatrium' ),
				'latency_ms' => 0.0,
				'redacted'   => false,
				'abilities'  => [],
			];
		}

		$company_name = (string) get_option( 'reatrium_company_name', get_bloginfo( 'name' ) );
		$abilities    = ReAtrium_Module_Registry::instance()->collect_abilities( 'intranet' );

		$ai = ReAtrium_AI_Gateway::generate(
			$question,
			[
				'agent_slug'  => 'reatrium-assistant',
				'module'      => 'assistant',
				'department'  => 'intranet',
				'zone'        => 'intranet',
				'sensitivity' => 'internal',
				'abilities'   => $abilities,
				'system'      => sprintf(
					'You are Ask ReAtrium, the internal workplace assistant for %s. Use the available WordPress Abilities to look up handbook policies, summarize announcements, find the right colleague, or triage requests. Always cite sources when available and never fabricate internal policies.',
					$company_name
				),
			]
		);

		$ai['abilities'] = $abilities;
		return $ai;
	}

	public function render_portal_view(): void {
		$result   = null;
		$question = '';

		if ( isset( $_POST['reatrium_assistant_ask'] ) && check_admin_referer( 'reatrium_assistant_nonce' ) ) {
			$question = sanitize_textarea_field( wp_unslash( $_POST['assistant_prompt'] ?? '' ) );
			$result   = $this->execute_ask_workspace( $question );
		}
		?>
		<article class="ra-card">
			<div class="ra-post-inner">
				<div class="ra-post-avatar" aria-hidden="true">✨</div>
				<div class="ra-post-content">
					<h2 class="ra-post-title"><?php esc_html_e( 'Ask ReAtrium — Workspace AI Assistant', 'reatrium' ); ?></h2>
					<div class="ra-post-body" style="margin-bottom:14px;">
						<p><?php esc_html_e( 'Ask anything across your company handbook, announcements, people directory, and enabled intranet modules.', 'reatrium' ); ?></p>
					</div>

					<form method="post" class="reatrium-inline-form">
						<?php wp_nonce_field( 'reatrium_assistant_nonce' ); ?>
						<input type="text" name="assistant_prompt" value="<?php echo esc_attr( $question ); ?>" placeholder="<?php esc_attr_e( 'Ask about policies, recent updates, colleagues, or helpdesk requests…', 'reatrium' ); ?>" required>
						<button type="submit" name="reatrium_assistant_ask" value="1" class="reatrium-btn-primary">
							✨ <?php esc_html_e( 'Ask', 'reatrium' ); ?>
						</button>
					</form>

					<?php if ( is_array( $result ) ) : ?>
						<div class="reatrium-ai-box" style="margin-top:16px;">
							<?php if ( ! empty( $result['ok'] ) ) : ?>
								<?php echo wp_kses_post( wpautop( esc_html( $result['text'] ) ) ); ?>
							<?php else : ?>
								<p><strong><?php esc_html_e( 'Assistant unavailable:', 'reatrium' ); ?></strong> <?php echo esc_html( $result['error'] ); ?></p>
							<?php endif; ?>

							<div class="reatrium-muted" style="margin-top:10px;display:flex;gap:12px;flex-wrap:wrap;">
								<?php if ( ! empty( $result['latency_ms'] ) ) : ?>
									<span><?php echo esc_html( sprintf( __( 'Latency: %s ms', 'reatrium' ), $result['latency_ms'] ) ); ?></span>
								<?php endif; ?>
								<?php if ( ! empty( $result['redacted'] ) ) : ?>
									<span>🛡 <?php esc_html_e( 'PII redacted by AIGIS', 'reatrium' ); ?></span>
								<?php endif; ?>
							</div>
						</div>
					<?php endif; ?>
				</div>
			</div>
		</article>
		<?php
	}
}
