# ReAtrium

An out-of-the-box, modular, AI-forward SMB intranet and company hub built on **WordPress 7+** native AI systems, with seamless optional governance via **AIGIS** (`Jason-Gunn/aigis`) — bringing an owned, self-hosted "SMB Agent 365" experience to WordPress.

## Features (v1.0.0-alpha)

- **Shared 3-Column Base UI (`/intranet/`):** Consistent, responsive employee workspace (with automatic Plain-permalink fallback `?reatrium_portal=1`) featuring a collapsible WordPress-style primary sidebar with hover tooltips, left filter/sub-nav rail (automatic mobile dropdown), stretching center content stage, right page-tools rail, centered whole-intranet search (`Ctrl K`), and an extensible top-right alerts/theme/user tray.
- **Public vs. Intranet Isolation Wall:** Keeps your public company website and blog open while isolating internal CPTs, taxonomies, REST routes, search, feeds, and sitemaps behind configurable WordPress role access.
- **Built-In Portal Theming & Presets:** Ships with 6 curated dark/light/high-contrast CSS-token presets (*Midnight*, *Daylight*, *Nordic Slate*, *Evergreen*, *Warm Paper*, *High Contrast*), per-user theme preference sync, custom brand accent overrides, and shared token hooks for AIGIS and add-on modules.
- **Extensible Module SDK & Registry:** Built-in and community-contributed modules implement `ReAtrium_Abstract_Module` and register on `reatrium_register_modules`, automatically inheriting isolation, 3-column portal navigation, global search, topbar alerts, Settings toggles, WP Abilities discovery, and AIGIS agent sync.
- **WordPress 7+ Native AI & Abilities API:** Built on `wp_ai_client_prompt()` (`Settings → Connectors`) and structured WP Abilities (`reatrium/summarize-updates`, `reatrium/ask-handbook`, `reatrium/draft-sop`, `reatrium/find-expert`, `reatrium/triage-request`, `reatrium/draft-public-post`).
- **Built-in Core Modules:**
  - **Ask ReAtrium (AI Workspace Assistant):** Unified intranet assistant orchestrating all enabled intranet WP 7+ Abilities.
  - **Announcements & AI "Catch Me Up" Digest:** Pinned company updates with read acknowledgements + executive summary digest.
  - **Knowledge Base & SOPs:** Self-contained MySQL hybrid vector/lexical store (`ReAtrium_Vector_Store_Interface`), department-filtered Q&A with citations, and AI SOP drafting.
  - **People & Org Directory:** Role-scoped team roster with self-service profile editing and AI Expert Finder.
  - **Internal Requests & Helpdesk Triage:** Private IT/HR/Ops request queue with automated AI triage.
  - **Public Website & Blog AI Drafter:** Public-zone drafting tool strictly isolated from private intranet data and abilities.
  - **Portal Theming & Presets:** Curated appearance presets, live topbar switcher, and custom CSS controls.
- **Optional AIGIS v2 Governance:** Works standalone out of the box, or pairs automatically with AIGIS v2 for centralized agent registry, kill-switches, PII guardrails, zone/sensitivity DLP, monthly budgets, and immutable audit trails.

## Documentation & Extensibility

- **User & Admin Guide:** See [docs/USER-GUIDE.md](docs/USER-GUIDE.md)
- **Theme & Appearance Development:** See [docs/THEME-DEVELOPMENT.md](docs/THEME-DEVELOPMENT.md)
- **Building Community Modules (SDK):** See [docs/MODULE-SDK.md](docs/MODULE-SDK.md)
- **AIGIS v2 Integration Contract:** See [docs/AIGIS-INTEGRATION.md](docs/AIGIS-INTEGRATION.md)
- **Starter Add-on Plugin:** See [examples/reatrium-module-starter/](examples/reatrium-module-starter/) (working 3-column Employee Onboarding Checklists module)
- **LLM / Coding Agent Skill:** Point your AI coding assistant to [skills/reatrium-developer/SKILL.md](skills/reatrium-developer/SKILL.md) to build new ReAtrium themes and modules

## Requirements

- WordPress 7.0+
- PHP 8.1+
- Optional: [AIGIS (AI Governance & Infrastructure Suite)](https://github.com/Jason-Gunn/aigis)

## License

GPL v2 or later. See [LICENSE](LICENSE).
