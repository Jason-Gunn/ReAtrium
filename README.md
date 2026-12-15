<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="assets/img/reatrium-github-header-hdmi.png">
    <source media="(prefers-color-scheme: light)" srcset="assets/img/reatrium-github-header-hdmi-lm.png">
    <img src="assets/img/reatrium-github-header-hdmi-lm.png" alt="ReAtrium for WordPress: The AI-native home for your team and your custom internal tools." width="100%">
  </picture>
</p>

# ReAtrium

**More than an intranet, it's a base of operations for your team and the custom tools you build for them.**

ReAtrium is an open-source, AI-native internal workspace and application platform built on **WordPress 7+**. Out of the box, it gives your team a clean, private company hub, announcements, searchable handbook & SOPs, people directory, internal helpdesk, and a unified AI workspace assistant. Under the hood, it provides the shared infrastructure, security isolation, UI shell, theming, and AI plumbing so your team can build and host **bespoke internal apps** without paying per-seat SaaS taxes or rebuilding the basics from scratch.

---

## Why ReAtrium?

We are entering a world where small and mid-sized businesses no longer need to bend their workflows around bloated, one-size-fits-all SaaS suites. With modern AI coding tools, internal teams can build focused apps tailored to *their exact business* in days instead of quarters.

The hard part isn't building the app, it's everything around it: authentication, role-based isolation, navigation, global search, dark/light theming, mobile responsiveness, AI connectors, and data governance.

**ReAtrium handles the foundation so you can focus on the tools that move your business forward.**

- **Easy Out of the Box:** Drop it into WordPress 7+, run the Setup Wizard, and launch a distraction-free employee portal at `/intranet/` in minutes, completely isolated from your public website.
- **Adaptable to Your Team:** Toggle built-in modules on or off, choose from 6 curated dark/light/high-contrast themes (or create your own), and tailor departments and role access to match how your company operates.
- **Built for Developers & AI-Assisted Builders:** Every custom tool is a clean WordPress module extending `ReAtrium_Abstract_Module`. Point your favorite LLM coding assistant at our built-in [Developer Skill](skills/reatrium-developer/SKILL.md) to scaffold new modules and themes that plug right into the UI, global search, and AI assistant.

---

## Ready to Use on Day One

ReAtrium ships with a complete set of core modules, all sharing a consistent, responsive **3-column Base UI** (collapsible sidebar, left filters/sub-nav with automatic mobile dropdown, stretching center stage, right page-tools rail, centered `Ctrl K` global search, and a top-right alerts, theme, and user tray):

| Module | What It Gives Your Team |
| :--- | :--- |
| ✨ **Ask ReAtrium** | Unified AI workspace assistant that orchestrates all enabled WordPress 7+ intranet abilities across your company data. |
| 🏠 **Home & Feed** | Company and department announcements with pinned read-acknowledgements and a one-click **Catch Me Up** 14-day AI digest. |
| 📚 **Handbook & AI** | Searchable SOPs and company policies with hybrid vector/lexical RAG Q&A, source citations, and AI-assisted SOP drafting. |
| 👥 **People Directory** | Role-scoped team roster with self-service profile updates and an **AI Expert Finder** (*"Who handles AWS billing?"*). |
| 📥 **Requests & Helpdesk** | Private IT, HR, and Operations intake queue with automated AI triage, priority tagging, and inline staff resolution. |
| 🎨 **Portal Theming & Presets** | 6 curated presets (*Midnight*, *Daylight*, *Nordic Slate*, *Evergreen*, *Warm Paper*, *High Contrast*), per-user theme sync, custom brand accents, and custom CSS. |
| ✍️ **Public AI Drafter** | Optional public-zone content drafter strictly isolated from private intranet data and abilities. |

<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="assets/img/screenshots/reatrium-requests-dark.png">
    <source media="(prefers-color-scheme: light)" srcset="assets/img/screenshots/reatrium-requests-light.png">
    <img src="assets/img/screenshots/reatrium-requests-light.png" alt="ReAtrium Requests &amp; Helpdesk module showing the 3-column Base UI, status filters, inline AI triage, and right-rail tools." width="100%">
  </picture>
  <br>
  <sub><em>The 3-column Base UI in action: Requests &amp; Helpdesk with automated AI triage, status filters, and inline staff resolution.</em></sub>
</p>

---

## Built as a Home for Your Custom Apps

When your team needs a custom tool, an onboarding tracker, equipment checkout, client intake calculator, shift scheduler, or vendor portal, you don't have to spin up a separate app stack. Build it as a **ReAtrium Module** and inherit the entire platform automatically:

- **Automatic Isolation Wall:** Declare your private CPTs and taxonomies once; ReAtrium hides them from public search, RSS feeds, XML sitemaps, and unauthenticated REST routes.
- **Consistent 3-Column UI & Mobile Support:** Register `left_callback`, `callback`, and `right_callback`, use `ReAtrium_Portal::render_filter_rail()` for automatic desktop lists + mobile dropdowns, and inherit every theme preset via `--ra-*` CSS variables.
- **Whole-Intranet Search & Alerts:** Hook `reatrium_portal_search_results` and `reatrium_portal_alerts` so your custom app shows up in the global `Ctrl K` search bar and top-right notification bell.
- **Native WordPress 7+ AI & Abilities:** Register WordPress Abilities (`wp_register_ability()`) and call `ReAtrium_AI_Gateway::generate()` your new tool is automatically discoverable by **Ask ReAtrium**.
- **AI-Ready Developer Skill:** Hand [`skills/reatrium-developer/SKILL.md`](skills/reatrium-developer/SKILL.md) to Claude, Cursor, Gemini, or Codex so your AI coding partner already knows ReAtrium's exact hooks, Base UI classes, security rules, and theme tokens.

```php
add_action( 'reatrium_register_modules', function ( ReAtrium_Module_Registry $registry ): void {
	$registry->register( new My_Custom_App_Module() );
} );
```

> Want to see a complete working add-on? Check out [`examples/reatrium-module-starter/`](examples/reatrium-module-starter/), a ready-to-install **Employee Onboarding Checklists** module with AI plan generation, 3-column UI, and global search integration.

<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="assets/img/screenshots/reatrium-search-dark.png">
    <source media="(prefers-color-scheme: light)" srcset="assets/img/screenshots/reatrium-search-light.png">
    <img src="assets/img/screenshots/reatrium-search-light.png" alt="ReAtrium global Ctrl K search returning live grouped results across Home &amp; Feed, Handbook &amp; AI, and AIGIS." width="100%">
  </picture>
  <br>
  <sub><em>Global <code>Ctrl K</code> search spanning core modules and connected add-ons from one bar.</em></sub>
</p>

---

## Enterprise-Grade AI Governance (Optional AIGIS Pairing)

ReAtrium runs standalone out of the box using WordPress 7+ native AI (`wp_ai_client_prompt()` and `Settings → Connectors`). When paired with **[AIGIS](https://github.com/Jason-Gunn/aigis)** on the same site, ReAtrium automatically connects to AIGIS as its control plane, unlocking centralized agent registries, kill-switches, PII/DLP guardrails, zone enforcement, monthly budgets, and immutable audit trails across both core and custom modules.

<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="assets/img/screenshots/reatrium-aigis-portal-dark.png">
    <source media="(prefers-color-scheme: light)" srcset="assets/img/screenshots/reatrium-aigis-portal-light.png">
    <img src="assets/img/screenshots/reatrium-aigis-portal-light.png" alt="AIGIS AI Governance Control Plane embedded inside ReAtrium's 3-column portal at /intranet/aigis/." width="100%">
  </picture>
  <br>
  <sub><em>AIGIS automatically plugs into <code>/intranet/aigis/</code>, inheriting your active ReAtrium theme and monitoring all enabled modules.</em></sub>
</p>

---

## Quick Start

1. **Install & Activate** ReAtrium on WordPress 7.0+ (PHP 8.1+).
2. Open **WP Admin → ReAtrium → Setup Wizard** to set your company name, departments, active modules, and optional demo data.
3. Configure your preferred AI provider under **Settings → Connectors** (WordPress 7+ AI Client).
4. Visit **`/intranet/`** (or `?reatrium_portal=1` on Plain permalinks) to explore your workspace.

---

## Documentation & Resources

- **For Teams & Admins:** [User & Administrator Guide](docs/USER-GUIDE.md)
- **For Module Creators:** [Module SDK Guide](docs/MODULE-SDK.md) · [Starter Module Plugin](examples/reatrium-module-starter/)
- **For Theme Developers:** [Theme & Appearance Developer Guide](docs/THEME-DEVELOPMENT.md)
- **For AI-Assisted Development:** [ReAtrium LLM Developer Skill (`SKILL.md`)](skills/reatrium-developer/SKILL.md)
- **For Governance & Security:** [AIGIS v2 Integration Specification](docs/AIGIS-INTEGRATION.md)

---

## Requirements

- WordPress 7.0+
- PHP 8.1+
- Optional: [AIGIS (AI Governance & Infrastructure Suite)](https://github.com/Jason-Gunn/aigis)

## License

GPL v2 or later. See [LICENSE](LICENSE).
