# ReAtrium Module SDK Guide

ReAtrium is a modular intranet core built around a shared **3-column Base UI** (also shared with **AIGIS**). Companies and community developers can build standalone WordPress plugins that plug directly into ReAtrium — automatically inheriting **Public/Private Isolation**, **3-column Portal Navigation**, **Whole-Intranet Search**, **Topbar Alerts**, **Active Theme Tokens**, **Settings & Setup Wizard toggles**, **Ask ReAtrium ability discovery**, and **AIGIS v2 agent governance**.

---

## 1. Quick Start

1. Create a standard WordPress plugin.
2. Hook `reatrium_register_modules` (fires on `plugins_loaded`).
3. Extend `ReAtrium_Abstract_Module` and register an instance on `ReAtrium_Module_Registry`.

```php
<?php
/**
 * Plugin Name: ReAtrium – My Custom Module
 * Requires Plugins: reatrium
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'reatrium_register_modules', function ( ReAtrium_Module_Registry $registry ): void {
	require_once __DIR__ . '/includes/class-my-module.php';
	$registry->register( new My_ReAtrium_Module() );
} );
```

---

## 2. Implementing a Module (`ReAtrium_Abstract_Module`)

Only four methods are required: `id()`, `name()`, `description()`, and `register( ReAtrium_Loader $loader )`. Override the optional methods to unlock automatic core integrations:

| Method | Default | What ReAtrium Does Automatically |
| :--- | :--- | :--- |
| `id(): string` | *(required)* | Unique key used in `reatrium_modules` option and admin toggles. |
| `name(): string` | *(required)* | Displayed in **ReAtrium → Modules** and **Setup Wizard**. |
| `description(): string` | *(required)* | Displayed on the module toggle card. |
| `icon(): string` | `'🧩'` | Displayed in admin cards and portal nav (including collapsed icon rail). |
| `version(): string` | `REATRIUM_VERSION` | Displayed in the module card footer. |
| `zone(): string` | `'intranet'` | `'intranet'`, `'public'`, or `'hybrid'`. Controls isolation & ability scoping. |
| `is_core(): bool` | `false` | Shows a **Community Add-on** badge when `false`. |
| `default_enabled(): bool` | `true` | Initial state before an admin toggles it. |
| `post_types(): array` | `[]` | Automatically added to `ReAtrium_Isolation` (hidden from public search, feeds, sitemaps, and unauthenticated REST). |
| `taxonomies(): array` | `[]` | Automatically added to `ReAtrium_Isolation` (hidden from sitemaps and unauthenticated REST). |
| `abilities(): array` | `[]` | WP 7+ Ability names automatically discovered by **Ask ReAtrium** (for `intranet` zone) and AIGIS. |
| `agents(): array` | `[]` | Automatically synced to AIGIS v2 via `aigis_register_agent_if_missing`. |

---

## 3. Building a 3-Column Portal View

All ReAtrium portal sections share a symmetric 3-column grid:
- **Left Rail (`left_callback`):** Filters, department/status lists, or sub-navigation. Automatically becomes a full-width dropdown on mobile (`≤ 820px`) when using `ReAtrium_Portal::render_filter_rail()`.
- **Center Stage (`callback`):** Full-width main content area (`.ra-card` / `.ra-post-inner`).
- **Right Rail (`right_callback`):** Page-specific tools, AI widgets (`.ra-widget`), KPIs (`.ra-metrics`), and collapsible quick-create composers (`.ra-composer`).

### Registering Your View

```php
public function register( ReAtrium_Loader $loader ): void {
	$loader->add_filter( 'reatrium_portal_views', $this, 'register_portal_view' );
	$loader->add_action( 'reatrium_portal_before_render', $this, 'handle_portal_post' );
	$loader->add_filter( 'reatrium_portal_search_results', $this, 'append_search_results', 10, 2 );
}

public function register_portal_view( array $views ): array {
	$views['my_view'] = [
		'label'          => __( 'My Tool', 'my-module' ),
		'icon'           => '🛠️',
		'description'    => __( 'Short tooltip shown when sidebar is collapsed', 'my-module' ),
		'callback'       => [ $this, 'render_portal_view' ],
		'left_callback'  => [ $this, 'render_left_rail' ],
		'right_callback' => [ $this, 'render_right_rail' ],
	];
	return $views;
}
```

### Rendering the Left Rail (Desktop List + Mobile Dropdown)

Use `ReAtrium_Portal::render_filter_rail()` so your left rail matches core sections and automatically turns into a mobile dropdown below `820px`:

```php
public function render_left_rail(): void {
	$active = sanitize_key( wp_unslash( $_GET['filter'] ?? '' ) );

	$items = [
		[
			'key'           => '',
			'label'         => __( 'All Items', 'my-module' ),
			'url'           => ReAtrium_Portal::portal_url( 'my_view' ),
			'count'         => 12,
			'divider_after' => true,
		],
		[
			'key'   => 'it',
			'label' => __( 'IT', 'my-module' ),
			'url'   => add_query_arg( 'filter', 'it', ReAtrium_Portal::portal_url( 'my_view' ) ),
			'count' => 4,
			'color' => ReAtrium_Portal::dept_color( 'IT' ),
		],
	];

	ReAtrium_Portal::render_filter_rail(
		$items,
		$active,
		__( 'Click to filter by Department', 'my-module' )
	);
}
```

### Shared Portal Helpers & Base UI Classes

- `ReAtrium_Portal::portal_url( string $view = '' )` — Builds safe URLs for both Pretty (`/intranet/my_view/`) and Plain (`?reatrium_portal=1&reatrium_view=my_view`) permalinks.
- `ReAtrium_Portal::dept_color( string $name )` — Returns a consistent dot hex color for any department or status.
- `ReAtrium_Portal::user_initials( string $name )` — Returns 1–2 uppercase initials for `.ra-post-avatar`.
- **Card markup:** `.ra-card` → `.ra-post-inner` → `.ra-post-avatar` + `.ra-post-content` (`.ra-post-meta-row`, `.ra-post-title`, `.ra-post-body`).
- **Right-rail markup (borderless, mirrors the left rail):**
  - Place primary action buttons (`.ra-btn-primary`) at the **top** of the right rail so they align with the top item on the left rail; place optional helper text (`.ra-widget-desc`) *underneath* the button.
  - Render *At a glance* stats as lists (`.ra-stat-list` → `.ra-stat-row` → `.ra-stat-label` + `.ra-stat-val`) so they visually match the left-rail filter rows.
  - Trigger multi-field creation/editing forms via a single-line `.ra-rail-action` button (`data-ra-modal-open="myModalId"`) paired with a native `<dialog class="ra-modal" id="myModalId">` (with `.ra-modal-head`, `.ra-modal-body`, `.ra-modal-field`, `.ra-modal-foot`, and `data-ra-modal-close`). Add `data-ra-modal-auto-open="1"` if a modal should re-open automatically after a POST response (e.g. to show generated AI output).
- **Theme safety:** Always use `var(--ra-*)` CSS custom properties instead of hardcoded colors. See [THEME-DEVELOPMENT.md](THEME-DEVELOPMENT.md).

### POST-Redirect-GET Pattern

Always handle write `POST` forms inside `handle_portal_post( string $current_view )` (hooked on `reatrium_portal_before_render`), verify nonces with `check_admin_referer()`, enforce capabilities, and redirect via `wp_safe_redirect( ReAtrium_Portal::portal_url( 'my_view' ) )` so refreshing the browser never duplicates submissions.

---

## 4. Extending Other Portal Areas (Hooks)

Even without owning a view, any module (including **AIGIS**) can inject into the shared portal shell:

| Hook | Type | Purpose |
| :--- | :--- | :--- |
| `reatrium_portal_search_results` | Filter | Append grouped results (`[ 'label' => '...', 'items' => [ [ 'title', 'meta', 'url' ] ] ]`) to the centered global `Ctrl K` search bar. |
| `reatrium_portal_alerts` | Filter | Add notification items (`[ 'module' => '...', 'text' => '...', 'url' => '...' ]`) to the top-right bell popover. |
| `reatrium_portal_topbar_utilities` | Action | Render custom icon buttons or status pills inside the top-right utility tray. |
| `reatrium_portal_left_rail` | Action | Append extra sub-nav/filter blocks to the left rail for a given `$current_view`. |
| `reatrium_portal_right_rail` | Action | Append extra tool widgets to the right rail for a given `$current_view`. |
| `reatrium_portal_head` | Action | Output custom `<style>` or `<link>` assets inside `/intranet/` `<head>`. |
| `reatrium_theme_presets` | Filter | Register custom theme presets in the built-in Theming module. |

### Example: Plugging Into Whole-Intranet Search

```php
public function append_search_results( array $groups, string $query ): array {
	$posts = get_posts( [
		'post_type'               => 'my_cpt',
		'post_status'             => 'publish',
		's'                       => $query,
		'posts_per_page'          => 4,
		'reatrium_internal_query' => true, // Required for isolated CPTs!
	] );

	if ( ! empty( $posts ) ) {
		$groups[] = [
			'label' => __( 'My Tool', 'my-module' ),
			'items' => array_map(
				static fn( WP_Post $p ) => [
					'title' => $p->post_title,
					'meta'  => get_the_date( 'M j', $p ),
					'url'   => ReAtrium_Portal::portal_url( 'my_view' ) . '#item-' . $p->ID,
				],
				$posts
			),
		];
	}

	return $groups;
}
```

> **Important:** Whenever you query an isolated intranet CPT with `get_posts()` or `WP_Query`, pass `'reatrium_internal_query' => true` so `ReAtrium_Isolation` allows your internal query while still blocking public search/REST queries.

---

## 5. Calling AI Safely

Always call `ReAtrium_AI_Gateway::generate()` instead of calling `wp_ai_client_prompt()` directly so your module automatically respects AIGIS v2 guardrails, PII policies, budgets, and audit logging:

```php
$ai = ReAtrium_AI_Gateway::generate(
	$prompt,
	[
		'agent_slug'  => 'my-module-agent',
		'module'      => $this->id(),
		'zone'        => $this->zone(),
		'sensitivity' => 'internal', // 'public' | 'internal' | 'confidential'
		'system'      => 'You are a helpful internal assistant.',
	]
);
```

---

## 6. Starter Template & LLM Developer Skill

- **Working Starter Plugin:** See [`examples/reatrium-module-starter/`](../examples/reatrium-module-starter/) for a complete installable 3-column add-on (**Employee Onboarding Checklists**).
- **AI / LLM Developer Skill:** Point your coding assistant to [`skills/reatrium-developer/SKILL.md`](../skills/reatrium-developer/SKILL.md) to scaffold new ReAtrium modules and themes automatically.
