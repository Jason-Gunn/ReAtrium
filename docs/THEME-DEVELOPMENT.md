# ReAtrium Theme & Appearance Developer Guide

ReAtrium's 3-column Base UI is powered entirely by CSS Custom Properties (`--ra-*`) and the built-in **Portal Theming & Presets** module (`ReAtrium_Module_Theming`). Both ReAtrium and companion plugins (such as **AIGIS**) share this token system so custom themes automatically apply consistently across every module.

---

## 1. How the Theming Architecture Works

1. **Baseline Tokens (`assets/css/portal.css`):** Defines fallback Dark (`data-theme="dark"`) and Light (`data-theme="light"`) tokens so the portal always renders cleanly even if the Theming module is disabled.
2. **Curated Presets (`ReAtrium_Module_Theming`):** Outputs `html[data-ra-preset="<slug>"] { ... }` variable blocks into `<head>` via the `reatrium_portal_head` action.
3. **User Preference Sync:** When employee theme switching is enabled, selecting a preset in the topbar **Appearance** menu updates `data-ra-preset` and `data-theme` live (zero page reload) and persists the choice to `_reatrium_theme_preset` user meta via `wp_ajax_reatrium_save_user_theme`.
4. **Brand Accent Override & Custom CSS:** Admins can optionally override every preset's `--ra-accent*` tokens with their company color and append custom CSS under **ReAtrium → Settings → Branding & Theme**.

---

## 2. CSS Custom Property Reference

All theme presets override these core tokens:

### Color & Surface Tokens
| Variable | Role | Midnight Default |
| :--- | :--- | :--- |
| `--ra-bg` | Main page canvas background | `#0c101d` |
| `--ra-sidebar` | Left primary navigation sidebar background | `#111627` |
| `--ra-surface` | Primary card, widget, search box, and popover background | `#151b2e` |
| `--ra-surface-2` | Secondary surface (buttons, hover states, nested inputs) | `#1c243c` |
| `--ra-surface-hover` | Elevated hover surface | `#212a46` |
| `--ra-pinned-bar` | Top banner strip inside pinned announcement cards | `#1a213d` |
| `--ra-border` | Primary card, input, and divider border color | `#232c47` |
| `--ra-border-soft` | Subtle internal separator lines | `rgba(148, 163, 184, 0.12)` |
| `--ra-text` | Primary headings and strong body text | `#f1f5f9` |
| `--ra-text-soft` | Secondary body copy and inactive navigation items | `#b8c4db` |
| `--ra-muted` | Timestamps, counts, placeholders, and helper labels | `#7c8aa8` |
| `--ra-accent` | Primary CTA buttons, focus rings, active borders | `#6c6ff5` |
| `--ra-accent-hover` | Primary CTA button hover state | `#7d80ff` |
| `--ra-accent-soft` | Active nav/filter pill fill and subtle focus glow | `rgba(108, 111, 245, 0.16)` |
| `--ra-accent-text` | Accent-colored text and icons (high contrast on dark/light) | `#9da2ff` |

### Semantic Status & Shadow Tokens
| Variable | Role |
| :--- | :--- |
| `--ra-ok-bg`, `--ra-ok-fg` | Success alerts, acknowledged buttons, resolved badges |
| `--ra-warn-bg`, `--ra-warn-fg` | Warning / open / medium-priority badges |
| `--ra-danger-bg`, `--ra-danger-fg` | High-priority badges and destructive menu actions |
| `--ra-shadow` | Popover, tooltip, and search dropdown elevation shadow |

### Layout Dimension Tokens
| Variable | Default | Notes |
| :--- | :--- | :--- |
| `--ra-sidebar-w` | `220px` | Shrinks to `66px` when `.ra-shell.is-sidebar-collapsed` is active. |
| `--ra-rail-w` | `256px` | Shared by both left & right rails and topbar outer columns. Expands to `333px` (`+77px` each) when sidebar collapses (`224px` → `301px` below `1280px`). |
| `--ra-col-gap` | `24px` | Gap between the 3 columns (`18px` below `1280px`). |
| `--ra-topbar-h` | `64px` | Sticky top header height. |

---

## 3. Registering a Custom Theme Preset (Plugin Example)

Hook the `reatrium_theme_presets` filter in any WordPress plugin or mu-plugin to add new presets to both **WP Admin → Branding & Theme** and the portal's topbar **Appearance** picker:

```php
<?php
/**
 * Plugin Name: ReAtrium Theme — Ocean Dusk
 * Requires Plugins: reatrium
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'reatrium_theme_presets', function ( array $presets ): array {
	$presets['ocean-dusk'] = [
		'label'    => __( 'Ocean Dusk', 'my-reatrium-theme' ),
		'mode'     => 'dark', // 'dark' or 'light' (sets html[data-theme])
		'swatches' => [ '#07131c', '#0e2231', '#14b8a6' ], // 3 preview dots
		'tokens'   => [
			'--ra-bg'            => '#07131c',
			'--ra-sidebar'       => '#0a1924',
			'--ra-surface'       => '#0e2231',
			'--ra-surface-2'     => '#142e42',
			'--ra-surface-hover' => '#1a3a52',
			'--ra-pinned-bar'    => '#0d2b38',
			'--ra-border'        => '#1d3c52',
			'--ra-border-soft'   => 'rgba(148, 163, 184, 0.14)',
			'--ra-text'          => '#f0f9ff',
			'--ra-text-soft'     => '#bae6fd',
			'--ra-muted'         => '#7aa2bd',
			'--ra-accent'        => '#14b8a6',
			'--ra-accent-hover'  => '#2dd4bf',
			'--ra-accent-soft'   => 'rgba(20, 184, 166, 0.16)',
			'--ra-accent-text'   => '#5eead4',
		],
	];

	return $presets;
} );
```

### Removing or Modifying Built-In Presets
Because `reatrium_theme_presets` receives the full associative array (`midnight`, `daylight`, `slate`, `evergreen`, `warm-paper`, `high-contrast`), you can customize or restrict the list for a specific organization:

```php
add_filter( 'reatrium_theme_presets', function ( array $presets ): array {
	// Keep only brand-approved themes.
	return array_intersect_key( $presets, array_flip( [ 'midnight', 'daylight', 'ocean-dusk' ] ) );
} );
```

---

## 4. Filtering Resolved Tokens (`reatrium_theme_tokens`)

To dynamically adjust any CSS variable on the fly (e.g., per department, role, or custom option):

```php
add_filter( 'reatrium_theme_tokens', function ( array $tokens, string $slug ): array {
	if ( $slug === 'daylight' ) {
		$tokens['--ra-border'] = '#cbd5e1';
	}
	return $tokens;
}, 10, 2 );
```

---

## 5. Enqueueing Custom Stylesheets or Fonts (`reatrium_portal_head`)

The portal is a standalone shell (isolated from your public WordPress theme's CSS). To load custom fonts or extra stylesheets inside `/intranet/`:

```php
add_action( 'reatrium_portal_head', function ( string $current_view ): void {
	printf(
		'<link rel="stylesheet" href="%s">',
		esc_url( plugin_dir_url( __FILE__ ) . 'assets/custom-portal.css?ver=1.0.0' )
	);
} );
```

---

## 6. Sharing the Theme System with AIGIS & Companion Plugins

Companion plugins (like **AIGIS**) that adopt the ReAtrium 3-column Base UI can inherit the exact active user theme with three helper calls:

```php
if ( class_exists( 'ReAtrium_Module_Theming' ) ) {
	$preset_slug = ReAtrium_Module_Theming::get_active_preset_slug();
	$presets     = ReAtrium_Module_Theming::get_presets();
	$mode        = $presets[ $preset_slug ]['mode'] ?? 'dark';

	// 1. Add data-theme="{$mode}" and data-ra-preset="{$preset_slug}" to your <html> or root wrapper.
	// 2. Output all preset tokens + admin custom CSS inside <head>:
	( new ReAtrium_Module_Theming() )->output_theme_styles();
}
```

---

## 7. Responsive Breakpoints & Accessibility Guidelines

- **Breakpoints to test:**
  - `> 1280px` — Full 3-column layout (`256px` rails, `333px` when sidebar collapsed).
  - `1081px – 1280px` — Compact desktop (`224px` rails, `301px` when sidebar collapsed).
  - `821px – 1080px` — Tablet/narrow laptop (left rail stays alongside stage; right rail moves above stage as a 2-column widget row).
  - `≤ 820px` — Mobile (slide-out sidebar drawer, full-width search bar, secondary nav dropdown via `.ra-mobile-filter-wrap`, feed cards first, tools stacked below).
- **Contrast:** Keep `--ra-text` at ≥ 7:1 against `--ra-surface` and `--ra-accent-text` at ≥ 4.5:1 against both `--ra-surface` and `--ra-accent-soft`.
- **Never hardcode hex colors in module views:** Always reference `var(--ra-surface)`, `var(--ra-text)`, `var(--ra-border)`, etc. so every custom theme works automatically.
