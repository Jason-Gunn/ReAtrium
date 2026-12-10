<?php
/**
 * Module: Portal Theming & Appearance Presets.
 *
 * Provides curated dark/light theme presets, per-user theme preference sync
 * (user_meta + localStorage), accent color overrides, optional custom CSS,
 * and shared design token helpers for ReAtrium and connected modules (e.g. AIGIS).
 *
 * @package ReAtrium
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ReAtrium_Module_Theming extends ReAtrium_Abstract_Module {

	public function id(): string {
		return 'theming';
	}

	public function name(): string {
		return __( 'Portal Theming & Presets', 'reatrium' );
	}

	public function description(): string {
		return __( 'Curated dark and light theme presets, per-user theme switcher, accent overrides, and shared design tokens for ReAtrium and AIGIS.', 'reatrium' );
	}

	public function icon(): string {
		return '🎨';
	}

	public function is_core(): bool {
		return true;
	}

	public function register( ReAtrium_Loader $loader ): void {
		$loader->add_action( 'reatrium_portal_head', $this, 'output_theme_styles', 5 );
		$loader->add_action( 'wp_ajax_reatrium_save_user_theme', $this, 'ajax_save_user_theme' );
	}

	/**
	 * Return all available theme presets (extensible by AIGIS or third-party modules).
	 *
	 * @return array<string, array{
	 *   label:string,
	 *   mode:string,
	 *   swatches:string[],
	 *   tokens:array<string,string>
	 * }>
	 */
	public static function get_presets(): array {
		$presets = [
			'midnight'      => [
				'label'    => __( 'Midnight (Default)', 'reatrium' ),
				'mode'     => 'dark',
				'swatches' => [ '#0c101d', '#151b2e', '#6c6ff5' ],
				'tokens'   => [
					'--ra-bg'            => '#0c101d',
					'--ra-sidebar'       => '#111627',
					'--ra-surface'       => '#151b2e',
					'--ra-surface-2'     => '#1c243c',
					'--ra-surface-hover' => '#212a46',
					'--ra-pinned-bar'    => '#1a213d',
					'--ra-border'        => '#232c47',
					'--ra-border-soft'   => 'rgba(148, 163, 184, 0.12)',
					'--ra-text'          => '#f1f5f9',
					'--ra-text-soft'     => '#b8c4db',
					'--ra-muted'         => '#7c8aa8',
					'--ra-accent'        => '#6c6ff5',
					'--ra-accent-hover'  => '#7d80ff',
					'--ra-accent-soft'   => 'rgba(108, 111, 245, 0.16)',
					'--ra-accent-text'   => '#9da2ff',
				],
			],
			'daylight'      => [
				'label'    => __( 'Daylight', 'reatrium' ),
				'mode'     => 'light',
				'swatches' => [ '#f3f5fa', '#ffffff', '#5b5ef0' ],
				'tokens'   => [
					'--ra-bg'            => '#f3f5fa',
					'--ra-sidebar'       => '#ffffff',
					'--ra-surface'       => '#ffffff',
					'--ra-surface-2'     => '#f6f8fc',
					'--ra-surface-hover' => '#eef2f9',
					'--ra-pinned-bar'    => '#eef0ff',
					'--ra-border'        => '#e2e7f1',
					'--ra-border-soft'   => 'rgba(15, 23, 42, 0.08)',
					'--ra-text'          => '#0f172a',
					'--ra-text-soft'     => '#334155',
					'--ra-muted'         => '#64748b',
					'--ra-accent'        => '#5b5ef0',
					'--ra-accent-hover'  => '#4c4fe0',
					'--ra-accent-soft'   => 'rgba(91, 94, 240, 0.10)',
					'--ra-accent-text'   => '#4f46e5',
				],
			],
			'slate'         => [
				'label'    => __( 'Nordic Slate', 'reatrium' ),
				'mode'     => 'dark',
				'swatches' => [ '#0f1419', '#182028', '#38bdf8' ],
				'tokens'   => [
					'--ra-bg'            => '#0f1419',
					'--ra-sidebar'       => '#131a21',
					'--ra-surface'       => '#182028',
					'--ra-surface-2'     => '#202b36',
					'--ra-surface-hover' => '#263340',
					'--ra-pinned-bar'    => '#172736',
					'--ra-border'        => '#283543',
					'--ra-border-soft'   => 'rgba(148, 163, 184, 0.12)',
					'--ra-text'          => '#f1f5f9',
					'--ra-text-soft'     => '#c2d0de',
					'--ra-muted'         => '#8295a8',
					'--ra-accent'        => '#0ea5e9',
					'--ra-accent-hover'  => '#38bdf8',
					'--ra-accent-soft'   => 'rgba(14, 165, 233, 0.16)',
					'--ra-accent-text'   => '#7dd3fc',
				],
			],
			'evergreen'     => [
				'label'    => __( 'Evergreen', 'reatrium' ),
				'mode'     => 'dark',
				'swatches' => [ '#0b1411', '#13201b', '#22c55e' ],
				'tokens'   => [
					'--ra-bg'            => '#0b1411',
					'--ra-sidebar'       => '#101b17',
					'--ra-surface'       => '#14231d',
					'--ra-surface-2'     => '#1b2e27',
					'--ra-surface-hover' => '#223830',
					'--ra-pinned-bar'    => '#142c22',
					'--ra-border'        => '#233b32',
					'--ra-border-soft'   => 'rgba(148, 163, 184, 0.12)',
					'--ra-text'          => '#f0fdf4',
					'--ra-text-soft'     => '#bdd4c7',
					'--ra-muted'         => '#7c9c8c',
					'--ra-accent'        => '#16a34a',
					'--ra-accent-hover'  => '#22c55e',
					'--ra-accent-soft'   => 'rgba(34, 197, 94, 0.16)',
					'--ra-accent-text'   => '#4ade80',
				],
			],
			'warm-paper'    => [
				'label'    => __( 'Warm Paper', 'reatrium' ),
				'mode'     => 'light',
				'swatches' => [ '#f7f5f0', '#ffffff', '#e8420a' ],
				'tokens'   => [
					'--ra-bg'            => '#f7f5f0',
					'--ra-sidebar'       => '#fffdfa',
					'--ra-surface'       => '#ffffff',
					'--ra-surface-2'     => '#f5f1e8',
					'--ra-surface-hover' => '#eee8dc',
					'--ra-pinned-bar'    => '#fff4f0',
					'--ra-border'        => '#e6dfd3',
					'--ra-border-soft'   => 'rgba(28, 25, 23, 0.08)',
					'--ra-text'          => '#1c1917',
					'--ra-text-soft'     => '#44403c',
					'--ra-muted'         => '#78716c',
					'--ra-accent'        => '#e8420a',
					'--ra-accent-hover'  => '#c93707',
					'--ra-accent-soft'   => 'rgba(232, 66, 10, 0.10)',
					'--ra-accent-text'   => '#c93707',
				],
			],
			'high-contrast' => [
				'label'    => __( 'High Contrast', 'reatrium' ),
				'mode'     => 'dark',
				'swatches' => [ '#000000', '#121212', '#60a5fa' ],
				'tokens'   => [
					'--ra-bg'            => '#000000',
					'--ra-sidebar'       => '#0a0a0a',
					'--ra-surface'       => '#121212',
					'--ra-surface-2'     => '#1f1f1f',
					'--ra-surface-hover' => '#2b2b2b',
					'--ra-pinned-bar'    => '#172554',
					'--ra-border'        => '#4b5563',
					'--ra-border-soft'   => 'rgba(255, 255, 255, 0.22)',
					'--ra-text'          => '#ffffff',
					'--ra-text-soft'     => '#e5e7eb',
					'--ra-muted'         => '#a1a1aa',
					'--ra-accent'        => '#3b82f6',
					'--ra-accent-hover'  => '#60a5fa',
					'--ra-accent-soft'   => 'rgba(59, 130, 246, 0.24)',
					'--ra-accent-text'   => '#93c5fd',
				],
			],
		];

		/**
		 * Allow AIGIS or third-party modules to register or customize theme presets.
		 *
		 * @param array $presets Theme presets keyed by slug.
		 */
		return (array) apply_filters( 'reatrium_theme_presets', $presets );
	}

	/**
	 * Whether employees can override the site's default theme preset.
	 */
	public static function user_switching_allowed(): bool {
		return get_option( 'reatrium_allow_user_theme', '1' ) === '1';
	}

	/**
	 * Return the active preset slug for a user (falling back to site default).
	 */
	public static function get_active_preset_slug( ?int $user_id = null ): string {
		$presets = self::get_presets();
		$default = sanitize_key( (string) get_option( 'reatrium_default_theme', 'midnight' ) );
		if ( ! isset( $presets[ $default ] ) ) {
			$default = (string) array_key_first( $presets );
		}

		if ( self::user_switching_allowed() ) {
			$uid = $user_id ?? get_current_user_id();
			if ( $uid > 0 ) {
				$user_pref = sanitize_key( (string) get_user_meta( $uid, '_reatrium_theme_preset', true ) );
				if ( $user_pref !== '' && isset( $presets[ $user_pref ] ) ) {
					return $user_pref;
				}
			}
		}

		return $default;
	}

	/**
	 * Return the resolved CSS custom property map for a preset (with optional accent override).
	 *
	 * @return array<string,string>
	 */
	public static function get_preset_tokens( string $slug ): array {
		$presets = self::get_presets();
		$preset  = $presets[ $slug ] ?? reset( $presets );
		$tokens  = (array) ( $preset['tokens'] ?? [] );

		$use_custom_accent = get_option( 'reatrium_override_preset_accent', '0' ) === '1';
		$accent            = sanitize_hex_color( (string) get_option( 'reatrium_accent_color', '' ) );

		if ( $use_custom_accent && $accent ) {
			$tokens['--ra-accent']       = $accent;
			$tokens['--ra-accent-hover'] = $accent;
			$tokens['--ra-accent-soft']  = sprintf( 'color-mix(in srgb, %s 16%%, transparent)', $accent );
			$tokens['--ra-accent-text']  = $accent;
		}

		/**
		 * Filter resolved CSS tokens for a theme preset (shared with AIGIS & modules).
		 *
		 * @param array  $tokens CSS variable map.
		 * @param string $slug   Preset slug.
		 */
		return (array) apply_filters( 'reatrium_theme_tokens', $tokens, $slug );
	}

	/**
	 * Output all preset CSS selectors + optional admin custom CSS into <head>.
	 * Can also be called by companion plugins (e.g. AIGIS) to inherit the exact portal theme.
	 */
	public function output_theme_styles(): void {
		$presets = self::get_presets();
		$css     = '';

		foreach ( $presets as $slug => $preset ) {
			$tokens = self::get_preset_tokens( $slug );
			$decls  = [];
			foreach ( $tokens as $var => $val ) {
				$decls[] = esc_attr( $var ) . ':' . esc_attr( $val );
			}
			$css .= sprintf( "html[data-ra-preset=\"%s\"]{%s}\n", esc_attr( $slug ), implode( ';', $decls ) );
		}

		$custom_css = str_ireplace( '</style', '', trim( wp_strip_all_tags( (string) get_option( 'reatrium_custom_portal_css', '' ) ) ) );
		if ( $custom_css !== '' ) {
			$css .= "\n/* ReAtrium Custom Portal CSS */\n" . $custom_css . "\n";
		}

		echo "<style id=\"reatrium-theming-presets\">\n" . $css . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * AJAX handler to persist an employee's chosen theme preset in user_meta.
	 */
	public function ajax_save_user_theme(): void {
		if ( ! ReAtrium_Isolation::is_intranet_user() || ! self::user_switching_allowed() ) {
			wp_send_json_error( [ 'message' => __( 'Theme switching is disabled.', 'reatrium' ) ], 403 );
		}

		check_ajax_referer( 'reatrium_theme_nonce', 'nonce' );

		$preset  = sanitize_key( wp_unslash( $_POST['preset'] ?? '' ) );
		$presets = self::get_presets();

		if ( ! isset( $presets[ $preset ] ) ) {
			wp_send_json_error( [ 'message' => __( 'Invalid theme preset.', 'reatrium' ) ], 400 );
		}

		update_user_meta( get_current_user_id(), '_reatrium_theme_preset', $preset );

		wp_send_json_success( [
			'preset' => $preset,
			'mode'   => $presets[ $preset ]['mode'] ?? 'dark',
		] );
	}
}
