# ReAtrium User & Administrator Guide

Welcome to **ReAtrium** — your self-hosted, AI-forward employee intranet for WordPress 7+. This guide covers how employees use the portal day-to-day and how administrators configure modules, access, and branding.

---

## 1. Accessing the Employee Portal

Your employee workspace lives at `/intranet/` (or `?reatrium_portal=1` if your site uses Plain permalinks).

- Only logged-in users with an approved WordPress role (configured under **ReAtrium → Settings → Access & Isolation**) can view the portal.
- Public visitors never see internal announcements, handbooks, directories, or requests — they are isolated from public search, RSS feeds, XML sitemaps, and unauthenticated REST API endpoints.

---

## 2. Navigating the 3-Column Workspace

Every section in ReAtrium uses a consistent **3-column Base UI** so you always know where to look:

| Area | Purpose |
| :--- | :--- |
| **Left Sidebar (Primary Nav)** | Switch between intranet sections (*Ask ReAtrium*, *Home & Feed*, *Handbook & AI*, *People Directory*, *Requests & Helpdesk*, plus any enabled community modules). Click **◀ Collapse menu** at the bottom to shrink it to an icon rail with hover tooltips — the freed space automatically widens your left and right tool rails. |
| **Left Column (Filters & Sub-Nav)** | Filter the current section by department, status, or quick prompt. On mobile (`≤ 820px`), this automatically becomes a full-width dropdown bar right below search. |
| **Center Column (Main Content)** | Full-width reading and workspace area for announcements, SOPs, directory cards, AI answers, or helpdesk tickets. |
| **Right Column (Section Tools)** | Contextual tools for the active page — AI digests, *At a Glance* counters, AI Q&A widgets, and quick-create forms. |

### Top Bar Controls
- **Centered Global Search (`Ctrl K` / `Cmd K`):** Searches live across *Home & Feed*, *Handbook & AI*, *People Directory*, *Requests & Helpdesk*, and any connected modules. Press `Esc` to close.
- **Notifications Bell (Top Right):** Shows alerts across ReAtrium and connected modules (such as pinned announcements waiting for your acknowledgement and AIGIS governance status).
- **Appearance / Theme Icon (Top Right):** Click the half-moon icon to pick your preferred theme preset (*Midnight*, *Daylight*, *Nordic Slate*, *Evergreen*, *Warm Paper*, or *High Contrast*). Your choice is saved to your account and follows you across devices.
- **User Avatar (Top Right):** Opens your account menu with quick links to your Directory Profile, WP Admin & Settings (for admins), and Log out.

---

## 3. Built-In Intranet Sections

### ✨ Ask ReAtrium
Your unified AI workspace assistant.
- Type any question in the center bar or click a **Quick Prompt** in the left column.
- Ask ReAtrium orchestrates all enabled WordPress 7+ intranet abilities (announcements, handbook, directory, requests, and community modules).
- The right column displays **Assistant status** (WP 7+ AI readiness, AIGIS governance status) and the list of **Connected abilities**.

### 🏠 Home & Feed
Company-wide and department announcements.
- **Left Column:** Filter by *All Updates* or any department channel (with live post counts).
- **Pinned Updates:** Important posts display a **Pinned** banner and an **✓ Acknowledge** button so leadership can track who has read critical updates.
- **Editors:** Click `•••` on any post to **Pin / Unpin** or **Delete**, or expand **Post a company announcement** in the right rail to publish a new update.
- **Catch me up:** Click **✨ Generate digest** in the right rail for an AI summary of the last 14 days of company updates.

### 📚 Handbook & AI
Your searchable company knowledge base and Standard Operating Procedures (SOPs).
- **Left Column:** Browse SOPs by department.
- **Center Column:** Click any handbook card to expand and read the full SOP.
- **Right Column:**
  - **Ask the handbook:** Ask natural-language questions (optionally scoped to a department) and receive cited answers referencing `[Doc #ID]`.
  - **Draft an SOP with AI** *(Editors)*: Paste rough bullet points to generate a structured SOP, then publish it directly to the handbook in one click.
  - **Add handbook article / SOP** *(Authors/Admins)*: Publish a new article directly from the portal.

### 👥 People Directory
Find teammates, roles, locations, and skills.
- **Left Column:** Filter the roster by department.
- **Right Column:**
  - **Find the right person:** Ask AI who handles a specific tool, client, or workflow (e.g., *"Who handles AWS billing?"*).
  - **Edit my directory profile:** Update your own job title, department, location/time zone, and skills without entering `wp-admin`.

### 📥 Requests & Helpdesk
Private internal intake queue for IT, HR, and Operations.
- **Left Column:** Filter by status (*All Requests*, *Open*, *In Progress*, *Resolved*).
- **Right Column:** View queue counts (*At a glance*) and use **Submit an internal request** to file a new ticket. New tickets are automatically triaged by AI.
- **Staff / Editors:** Add a resolution note and click **In Progress** or **Resolve** directly on any ticket card. Regular employees only see their own submitted requests.

---

## 4. Administrator Configuration (`wp-admin`)

Go to **WP Admin → ReAtrium** to manage your intranet:

1. **Setup Wizard (`ReAtrium → Setup Wizard`):** Quick initial setup for company name, departments, active modules, and optional demo data.
2. **Overview Tab:** Check portal URL, WP 7+ AI Client status, AIGIS connection status, and **Generate / Wipe Sample Data** for safe testing (sample records are tagged so wiping them never touches real users or posts).
3. **Modules Tab:** Toggle built-in core modules (*Ask ReAtrium*, *Announcements*, *Knowledge Base*, *People Directory*, *Requests*, *Public AI Drafter*, *Portal Theming & Presets*) and any installed community add-ons.
4. **Access & Isolation Tab:** Choose which WordPress roles can access `/intranet/` and appear in the directory (`Administrator` is always enabled).
5. **Branding & Theme Tab:**
   - Set your **Company Name**, **Departments**, and **Custom Company Logo URL**.
   - Choose the **Default Portal Theme** preset and decide whether employees can switch themes in the topbar.
   - Optionally check **Override theme preset accent colors** to enforce your custom brand accent across all presets.
   - Add **Custom Portal CSS** for fine-grained styling tweaks.
