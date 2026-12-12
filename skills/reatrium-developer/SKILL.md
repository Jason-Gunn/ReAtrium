---
name: reatrium-developer
description: Build standalone WordPress modules and custom theme presets for the ReAtrium Intranet (WordPress 7+) and AIGIS shared 3-column Base UI. Use when creating a new ReAtrium module plugin, adding a 3-column portal section, registering WP 7+ Abilities or AIGIS agents, hooking global search/alerts, or authoring custom ReAtrium/AIGIS themes and CSS tokens.
---

# ReAtrium Extension Developer Skill (Modules & Themes)

Use this skill whenever you are asked to build a **ReAtrium intranet module**, **extend the ReAtrium `/intranet/` portal**, or **create a custom ReAtrium / AIGIS theme preset**.

ReAtrium is a modular WordPress 7+ employee intranet with a shared **3-column Base UI**, a **Public vs. Intranet Isolation Wall**, native **WordPress 7+ AI & Abilities API** integration, and optional **AIGIS v2** governance.

---

## 1. Architecture & Non-Negotiable Rules

Before writing code, enforce these core invariants:

1. **Plugin Registration:** Community modules live in their own WordPress plugin (`Requires Plugins: reatrium`), extend `ReAtrium_Abstract_Module`, and register on `add_action( 'reatrium_register_modules', fn( ReAtrium_Module_Registry $r ) => ... )`.
2. **Isolation Wall:**
   - Return all private CPT slugs from `post_types()` and private taxonomies from `taxonomies()`.
   - Register intranet CPTs with `'public' => false`, `'publicly_queryable' => false`, `'exclude_from_search' => true`.
   - **Always** pass `'reatrium_internal_query' => true` in `get_posts()` / `WP_Query` args when querying isolated CPTs inside the portal or AJAX handlers.
3. **3-Column Base UI Consistency:**
   - Every portal view should register `left_callback` (filters/sub-nav), `callback` (full-width center stage), `right_callback` (page-specific tools/widgets), and `description` (shown in collapsed sidebar hover tooltips).
   - Use `ReAtrium_Portal::render_filter_rail( $items, $active_key, $mobile_hint )` for the left rail so desktop vertical lists automatically convert into the full-width mobile dropdown below `820px`.
4. **Theme Safety:** Never hardcode hex colors for backgrounds, surfaces, borders, or text in module markup. Always use `var(--ra-*)` CSS custom properties so all 6 built-in themes and custom presets work seamlessly.
5. **Security & WordPress Standards:**
   - Handle write `POST` requests in `handle_portal_post( string $current_view )` hooked to `reatrium_portal_before_render`, followed by `wp_safe_redirect( ReAtrium_Portal::portal_url( 'your_slug' ) ); exit;` (POST-Redirect-GET).
   - Always verify nonces (`check_admin_referer()` / `check_ajax_referer()`), check capabilities (`current_user_can()` / `ReAtrium_Isolation::is_intranet_user()`), sanitize inputs, and escape all outputs (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`).
6. **AI Governance:** Always call `ReAtrium_AI_Gateway::generate( $prompt, $context )` — never call `wp_ai_client_prompt()` directly — so AIGIS v2 guardrails, PII redaction, budgets, and audit logs apply automatically.

---

## 2. Building a ReAtrium Module

### Step A: Plugin Bootstrap (`my-reatrium-module.php`)

```php
<?php
/**
 * Plugin Name:       ReAtrium – My Module
 * Description:       Adds [feature] to the ReAtrium employee intranet.
 * Version:           1.0.0
 * Requires at least: 7.0
 * Requires PHP:      8.1
 * Requires Plugins:  reatrium
 * Text Domain:       my-reatrium-module
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'reatrium_register_modules', static function ( ReAtrium_Module_Registry $registry ): void {
	require_once __DIR__ . '/includes/class-my-module.php';
	$registry->register( new My_ReAtrium_Module() );
} );
```

### Step B: Module Class (`includes/class-my-module.php`)

Implement `ReAtrium_Abstract_Module`:
- Required: `id(): string`, `name(): string`, `description(): string`, `register( ReAtrium_Loader $loader ): void`.
- Optional overrides: `icon(): string`, `version(): string`, `zone(): string` (`'intranet'|'public'|'hybrid'`), `is_core(): bool` (`false` for add-ons), `default_enabled(): bool`, `post_types(): array`, `taxonomies(): array`, `abilities(): array`, `agents(): array`.

### Step C: Registering a 3-Column Portal View

```php
public function register( ReAtrium_Loader $loader ): void {
	$loader->add_action( 'init', $this, 'register_cpt' );
	$loader->add_action( 'wp_abilities_api_init', $this, 'register_abilities' );
	$loader->add_filter( 'reatrium_portal_views', $this, 'register_portal_view' );
	$loader->add_action( 'reatrium_portal_before_render', $this, 'handle_portal_post' );
	$loader->add_filter( 'reatrium_portal_search_results', $this, 'append_search_results', 10, 2 );
	$loader->add_filter( 'reatrium_portal_alerts', $this, 'append_portal_alerts', 10, 2 );
}

public function register_portal_view( array $views ): array {
	$views['my_slug'] = [
		'label'          => __( 'My Section', 'my-reatrium-module' ),
		'icon'           => '🧩',
		'description'    => __( 'Short tooltip for collapsed sidebar', 'my-reatrium-module' ),
		'callback'       => [ $this, 'render_portal_view' ],
		'left_callback'  => [ $this, 'render_left_rail' ],
		'right_callback' => [ $this, 'render_right_rail' ],
	];
	return $views;
}
```

### Step D: Base UI Markup Patterns

**Left Rail (Desktop List + Automatic Mobile Dropdown):**
```php
public function render_left_rail(): void {
	$active = sanitize_text_field( wp_unslash( $_GET['dept'] ?? '' ) );
	$items  = [
		[
			'key'           => '',
			'label'         => __( 'All Items', 'my-reatrium-module' ),
			'url'           => ReAtrium_Portal::portal_url( 'my_slug' ),
			'count'         => 10,
			'divider_after' => true,
		],
		[
			'key'   => 'IT',
			'label' => 'IT',
			'url'   => add_query_arg( 'dept', 'IT', ReAtrium_Portal::portal_url( 'my_slug' ) ),
			'count' => 4,
			'color' => ReAtrium_Portal::dept_color( 'IT' ),
		],
	];

	ReAtrium_Portal::render_filter_rail( $items, $active, __( 'Click to filter by Department', 'my-reatrium-module' ) );
}
```

**Center Stage Card (Full-Width Copy):**
```html
<article class="ra-card" id="item-123">
  <div class="ra-post-inner">
    <div class="ra-post-avatar" aria-hidden="true">JD</div>
    <div class="ra-post-content">
      <div class="ra-post-meta-row">
        <div class="ra-post-byline">
          <strong>Jane Doe</strong>
          <span>in</span>
          <span class="ra-post-cat">
            <span class="ra-dot" style="background:#38bdf8;"></span> IT
          </span>
        </div>
        <span class="ra-post-right-meta">Dec 8</span>
      </div>
      <h2 class="ra-post-title">Card Title</h2>
      <div class="ra-post-body"><p>Full-width body content...</p></div>
    </div>
  </div>
</article>
```

**Right Rail (Borderless, Mirrors Left Rail + Native `<dialog>` Modal for Forms):**
- Place the primary action button (`.ra-btn-primary`) at the **top** of the right rail (aligned with the top item of the left rail); put any helper copy (`.ra-widget-desc`) *under* the button.
- Render *At a glance* stats as `.ra-stat-list` rows matching the left-rail filter rows.
- Use `.ra-rail-action` (`data-ra-modal-open="myModal"`) + `<dialog class="ra-modal" id="myModal">` for multi-field create/edit forms instead of cramming forms into the narrow `256px` rail. Add `data-ra-modal-auto-open="1"` when a POST response should re-open the modal automatically.

```html
<div class="ra-widget">
  <button class="ra-btn-primary" type="button" data-ra-modal-open="myCreateModal">✨ Primary top action</button>
  <p class="ra-widget-desc">Optional helper description sits under the button.</p>
</div>

<div class="ra-widget">
  <h3>At a glance</h3>
  <div class="ra-stat-list">
    <div class="ra-stat-row">
      <span class="ra-stat-label"><span class="ra-dot" style="background:var(--ra-accent-text);"></span><span>Open</span></span>
      <span class="ra-stat-val is-accent">4</span>
    </div>
    <div class="ra-stat-row">
      <span class="ra-stat-label"><span class="ra-dot" style="background:#38bdf8;"></span><span>Total</span></span>
      <span class="ra-stat-val">12</span>
    </div>
  </div>
</div>

<div class="ra-widget">
  <button class="ra-rail-action" type="button" data-ra-modal-open="myCreateModal">
    <span>Create new item</span>
    <span class="ra-rail-action-plus">+</span>
  </button>
</div>

<dialog class="ra-modal" id="myCreateModal" aria-labelledby="myCreateModalTitle">
  <div class="ra-modal-head">
    <h2 id="myCreateModalTitle">Create new item</h2>
    <button class="ra-modal-close" type="button" data-ra-modal-close aria-label="Close">✕</button>
  </div>
  <form method="post">
    <!-- wp_nonce_field(...) -->
    <div class="ra-modal-body">
      <div class="ra-modal-field">
        <label for="itemTitle">Title</label>
        <input type="text" id="itemTitle" name="title" required>
      </div>
      <div class="ra-modal-field">
        <label for="itemBody">Details</label>
        <textarea id="itemBody" name="body" rows="5" required></textarea>
      </div>
    </div>
    <div class="ra-modal-foot">
      <button class="ra-btn-ghost" type="button" data-ra-modal-close>Cancel</button>
      <button type="submit" name="my_submit" value="1" class="ra-btn-solid">Publish</button>
    </div>
  </form>
</dialog>
```

### Step E: Portal Extension Hooks Reference

| Hook | Type | Payload / Purpose |
| :--- | :--- | :--- |
| `reatrium_portal_views` | Filter | Register main portal navigation tabs (`label`, `icon`, `description`, `callback`, `left_callback`, `right_callback`). |
| `reatrium_portal_before_render` | Action | `( string $current_view )` — Handle `POST` writes and redirect before HTML output. |
| `reatrium_portal_search_results` | Filter | `( array $groups, string $query )` — Append `[ 'label' => string, 'items' => [ [ 'title', 'meta', 'url' ] ] ]` to global `Ctrl K` search. |
| `reatrium_portal_alerts` | Filter | `( array $alerts, string $current_view )` — Append `[ 'module' => string, 'text' => string, 'url' => string ]` to top-right bell popover. |
| `reatrium_portal_topbar_utilities` | Action | `( string $current_view )` — Inject custom icon buttons/status widgets into the top-right utility tray. |
| `reatrium_portal_left_rail` | Action | `( string $current_view )` — Append content to the left rail. |
| `reatrium_portal_right_rail` | Action | `( string $current_view )` — Append widgets to the right rail. |
| `reatrium_portal_head` | Action | `( string $current_view )` — Output `<link>` or `<style>` in portal `<head>`. |

### Step F: Calling AI & Declaring WP 7+ Abilities / AIGIS Agents

```php
$ai = ReAtrium_AI_Gateway::generate(
	$prompt,
	[
		'agent_slug'  => 'my-module-agent',
		'module'      => $this->id(),
		'department'  => $dept,
		'zone'        => $this->zone(), // 'intranet' | 'public' | 'hybrid'
		'sensitivity' => 'internal',    // 'public' | 'internal' | 'confidential'
		'system'      => 'Concise system prompt.',
	]
);
// Returns: [ 'ok' => bool, 'text' => string, 'error' => string, 'latency_ms' => float, 'redacted' => bool ]
```

Declare matching agents in `agents()` (`slug`, `name`, `description`, `allowed_abilities`, `pii_policy`, `zone`) and register abilities on `wp_abilities_api_init` using `'category' => 'reatrium-intranet'` and `'permission_callback' => static fn() => ReAtrium_Isolation::is_intranet_user()`.

---

## 3. Building a Custom Theme Preset

ReAtrium's built-in `ReAtrium_Module_Theming` renders all presets as `html[data-ra-preset="<slug>"]` CSS variable blocks and exposes them in both **WP Admin → ReAtrium → Branding & Theme** and the portal's topbar **Appearance** picker.

### Required Token Map (`reatrium_theme_presets`)

```php
add_filter( 'reatrium_theme_presets', static function ( array $presets ): array {
	$presets['my-brand'] = [
		'label'    => __( 'My Brand Dark', 'my-theme' ),
		'mode'     => 'dark', // 'dark' or 'light'
		'swatches' => [ '#0b1020', '#161f38', '#f97316' ], // 3 preview colors: bg, surface, accent
		'tokens'   => [
			'--ra-bg'            => '#0b1020',
			'--ra-sidebar'       => '#10172b',
			'--ra-surface'       => '#161f38',
			'--ra-surface-2'     => '#1f2b4d',
			'--ra-surface-hover' => '#26345c',
			'--ra-pinned-bar'    => '#1b2442',
			'--ra-border'        => '#27355c',
			'--ra-border-soft'   => 'rgba(148, 163, 184, 0.14)',
			'--ra-text'          => '#f8fafc',
			'--ra-text-soft'     => '#cbd5e1',
			'--ra-muted'         => '#8b9bb8',
			'--ra-accent'        => '#f97316',
			'--ra-accent-hover'  => '#fb923c',
			'--ra-accent-soft'   => 'rgba(249, 115, 22, 0.16)',
			'--ra-accent-text'   => '#fdba74',
		],
	];
	return $presets;
} );
```

### Additional Theme Hooks & Helpers
- **Filter resolved tokens:** `add_filter( 'reatrium_theme_tokens', fn( array $tokens, string $slug ): array => ... , 10, 2 );`
- **Share active theme with AIGIS / companion UIs:**
  - `ReAtrium_Module_Theming::get_active_preset_slug( ?int $user_id = null ): string`
  - `ReAtrium_Module_Theming::get_preset_tokens( string $slug ): array`
  - `( new ReAtrium_Module_Theming() )->output_theme_styles()`
- **Contrast Checklist:** Ensure `--ra-text` on `--ra-surface` is ≥ 7:1, `--ra-text-soft` on `--ra-surface` is ≥ 4.5:1, and `--ra-accent-text` is legible on both `--ra-surface` and `--ra-accent-soft`.

---

## 4. Verification Checklist

Before finishing any module or theme:
1. Run `php -l` on every created/edited PHP file.
2. Confirm all CPT queries pass `'reatrium_internal_query' => true`.
3. Confirm all forms use `wp_nonce_field()` + `check_admin_referer()` + capability checks + `wp_safe_redirect()`.
4. Confirm all URLs use `ReAtrium_Portal::portal_url()` (works on both Pretty and Plain permalinks).
5. Confirm zero hardcoded color hex values in module HTML/CSS (use `var(--ra-*)`) and verify both desktop (`> 1280px`, collapsed & expanded sidebar) and mobile (`≤ 820px`, dropdown filter) layouts.
