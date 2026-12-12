=== MDS Release Studio ===
Contributors: bwalton64
Tags: music, discography, artists, releases, streaming
Requires at least: 7.0
Tested up to: 7.x
Requires PHP: 8.0
Stable tag: 3.2.1
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Build and manage a rudimentary WordPress music catalog in Release Studio, with Artist and Label modes, guided onboarding, a private Label pipeline, basic discography, streaming links, and standard audio previews.

== Description ==

MDS Release Studio is a standalone WordPress.org-pristine host with no required plugin. It owns baseline Release/Artist records, native presentation, core settings, and neutral extension contracts. It hosts the shared Suite SDK Release Presentation runtime: the SDK owns Release Meta, Release Links, and Release Player blocks and shortcodes; optional clients only enhance their behavior.

**Release Studio** adds dedicated **Releases** (`release`) and **Artists** (`artist`) content types to WordPress. Its visible administrative workspace is **Release Studio**; the installed plugin slug and backend compatibility names remain `mds-release-studio`. Organize the catalog with **Release Types** (`release_type`), **Media Formats** (`release_media_format`), and **Release Tags** (`release_tag`), and manage UPC/EAN barcodes, record labels, distributors, streaming links, multi-format Buy Now links, local audio previews, registry IDs, structured data, and content-protection signals.

Release Studio has two modes. **Artist** mode provides a draft-first onboarding runway, next actions, active work, upcoming dates, roster filtering, and catalog attention items. Administrators can switch to **Label** mode for a private, searchable Release pipeline with status, stage, and Artist filters; readiness scoring; pagination; sorting; and per-user saved views.

The shared Suite SDK atomically registers three canonical Release blocks and matching shortcodes:

* **Release Meta** (`mds-rs/release-meta`) — Release year, label, distributor, UPC/EAN, format, and tags.
* **Release Links** (`mds-rs/release-links`) — Streaming service buttons and multi-format Buy Now modal or direct link.
* **Release Player** (`mds-rs/release-player`) — Canonical Release audio presentation.

Release Studio separately retains the **Artist Discography** (`mds-rs/artist-discography`) block.

Audio previews use the canonical SDK Release Player with a standard WordPress/HTML5 baseline. Frontstage can enhance provider, design, and page-builder behavior but no longer owns the core Release Meta, Release Links, or Release Player surfaces.

Release and Artist pages automatically render clean, theme-aware layouts configurable under **Release Studio → Settings → Fallback Templates & Routing**. On WordPress Multisite, catalog synchronization and Hub-and-Spoke topology auto-detect across sites where `mds-release-studio` is active, with built-in coalesced cache purging and CSV/JSON/XML catalog transfer.

The standalone build is WordPress.org-pristine: it contains the catalog core and neutral extension points, requires no commercial companion, does not poll providers, and does not create provider evidence snapshots. Optional companions can contribute UI and services at runtime, while the core never displays dependency-specific dead controls.

== Installation ==

1. Upload the `mds-release-studio` folder to `wp-content/plugins`, or upload the plugin ZIP through **Plugins → Add New → Upload Plugin**.
2. Activate **Release Studio**.
3. Open **Release Studio → Dashboard**. Complete the Artist runway or select **Label** if you are an administrator who needs the catalog pipeline.
4. Review **Release Studio → Settings** (**General & Catalog**, **Fallback Templates & Routing**, **AI & Content Protection**, and **Installed Plugins**).
5. Create drafts under **Release Studio → Artists** and **Release Studio → Releases**. A normalized UPC/EAN identifies released catalog state; WordPress post status remains a separate visibility/editorial state.

== Frequently Asked Questions ==

= Do I need any page builder or commercial plugins to use Release Studio? =

No. **Release Studio** is standalone and WordPress.org-pristine. Optional companion AddOns extend the same workspace when active, but the core does not require them. Companion-only controls are absent when their integration is unavailable.

= What is the difference between Artist and Label mode? =

Artist mode is an action-led personal runway for completing catalog work and includes draft-first onboarding. Label mode is available to administrators and adds a catalog-wide pipeline with search, filters, sorting, readiness, pagination, and private saved views. The selected mode is remembered in the browser.

= Does onboarding publish my Artist or Release automatically? =

No. The Artist runway creates draft records. A Release draft can be started manually, with a UPC/EAN, or through the existing Hub-only importer. Continue editing the draft before publishing.

= Does Release Studio collect provider evidence or make provider-backed release decisions? =

No. The standalone plugin manages canonical WordPress catalog data and exposes neutral extension contracts. Provider polling, externally materialized evidence, and provider-backed decisions belong to separately installed companions.

= Are enhanced shortcodes and players included? =

No. The shared SDK supplies the three canonical Release blocks and shortcodes as part of Release Studio's pristine baseline. Frontstage remains optional for enhanced provider, design, Catalog Explorer, Elementor, and Bricks behavior; it does not own the core three surfaces.

= How are icons loaded? =

Under **Release Studio → Settings → General & Catalog**, **Font Awesome Icon Source** defaults to **Auto**: if an active Font Awesome plugin is detected, Release Studio defers to it; otherwise you can select CDN, Theme-provided, or Disabled.

= Can I use this on WordPress Multisite? =

Yes. Core Hub-and-Spoke catalog sync auto-detects cleanly when `mds-release-studio` is active across sites on a network, while optional **Backstage** adds managed multisite/remote spoke governance and VirtualMedia controls.

== Changelog ==

= 3.2.1 =
* Synced shared UI SDK v2.0 updates from `mds-cloud-gateway`.
= 3.2.0 =
* Synced UI SDK v2.0 (`mds-admin-ui.js`/`css`, `AdminUiLoader`) and refined Settings SPA (`AI & Content Protection`).
* Updated Gutenberg blocks, frontend templates, `CachePolicy`, `ReleaseSearch`, `MultisiteTransport`, and `SecretRegistry`.
* Achieved 0 WPCS/PHPCS errors and passed full WCAG 2.2 AA & Studio Modal Playwright E2E suite.
= 3.1.1 =
* Hardened REST API settings, audio embed sanitization, admin preview iframe sandboxing, JSON-LD escaping, and uninstall storage cleanup parity.
* Aligned TDM compliance settings, Artist UUID lookups, and WP.org Clean Core decoupling across blocks, shortcodes, and admin SPAs.

= 3.1.0 =
* Audience-specific Dashboard, Settings, and grouped Toolkit workflows on the shared `sdk/ui/` SDK, with neutral `ExtensionApi` v3.0.0 and portal contribution slots.

= 3.0.1 =
* Stability and compatibility updates for WordPress 7.x and PHP 8.0+.

= 3.0.0 =
* Streamlined Release Studio into a 100% standalone, WordPress.org-pristine catalog core with neutral extension hooks and `ExtensionApi` v3.0.0.

= 2.3.1 =
* Force live Multisite Topology refresh on Settings screen so Store spokes (Store Studio / WooCommerce) appear immediately.

= 2.3.0 =
* Added unified compact header & quick-nav bar across Release/Artist CPT list, Classic editor, and taxonomy screens; tokenized Settings/Dashboard/Import-Export shells via --mds-admin-* custom properties; bundled WordPress.org-pristine UI SDK v1.2.0; removed legacy GatewayBridge.

= 2.2.0 =

* Renamed the top-level WordPress admin menu to **Release Studio** and added a native React **Dashboard** as the default landing page (catalog KPIs, completeness health checklist, recent releases, active theme scheme, and Multisite Hub/Spoke status).
* Added a dedicated **Release Archive Template** panel under **Release Studio > Settings > Default Templates** with full styling controls, live preview, and **Designated Archive Page** routing (assign any published WordPress Page in any language to inherit its slug, title, intro content, and navigation menu highlighting).
* Registered native WordPress 7.x block templates (`archive-release`, `single-release`, `single-artist`) via `register_block_template()` for Site Editor and built-in Template Selector support.
* Upgraded `ThemeScheme` with multi-source detection (**Elementor Active Kit**, **Bricks Theme Styles**, **WordPress Global Styles**, **Kadence/Astra/GeneratePress**), automatic color-override baseline resets on theme/scheme switch, and a unified `ThemeSchemeBar` across Default Templates and Block Defaults.
* Replaced `dashicons-album` everywhere with the official **Musty Dungeon Studios** SVG/PNG logo (`BrandIcon` + `ExtensionApi` helpers + GitHub updater modal icons), retired user-facing "Fallback" terminology, completed 5-widget Elementor parity, added Breakdance detection, and updated licensing to **GPL-3.0-or-later**.

= 2.1.0 =

* Added the native **Catalog / Discography Explorer** (`mds-rs/catalog-explorer` Gutenberg block, `[catalog-explorer]` shortcode, `GET /mds/v1/catalog` public REST endpoint) with server-rendered initial load, live search (title, artist, UPC/EAN), faceted filters (Artist, Release Type, Year, Release Tags, Record Label, Media Format), sorting, active filter chips, bookmarkable URL query sync, configurable **Numbered Pagination** or **Load More**, inline 1-click JIT Audio Preview buttons, and an optional **Use Catalog Explorer on `/release/` Archive Page** toggle in **Default Templates**.
* Renamed `CsvHandler` → `ImportExportHandler` and `CsvFieldMapper` → `ImportFieldMapper` for format-agnostic CSV/JSON/XML import/export support.
* Moved direct Gemini/OpenAI LLM column mapping out of Free Core into companion `mds-metadata` via neutral `mds_rs_import_ai_status` / `mds_rs_import_ai_map_columns` filters for a 100% self-contained, Clean-Core WordPress.org experience.

= 2.0.4 =

* Added **Release Player** (`show_player` + `player` slot) to **Releases > Settings > Default Templates** and automatic Release fallback pages (`templates/release-fallback.php`, Live Release Preview), suppressed automatically when `mds-rs/release-player` or `[release-player]` is placed manually in post content.
* Replaced the **Component Order** dropdown in **Default Templates > Component Visibility & Order** with a visual stack-order list featuring **Up / Down arrow buttons**, inline Show/Hide toggles, `wp.a11y.speak()` announcements, and live Release Player preview.
* Added the `mds-rs/release-editor/upc-actions` SlotFill, live editor state accessor (`window.mdsRsGetReleaseEditorState`), and `mds-rs:apply-release-metadata` CustomEvent bridge for companion metadata plugins.

= 2.0.2 =

* Redesigned **Releases > Import/Export** to match **Releases > Settings** with a 3-step React Import Wizard (**Upload & Mode > Map Columns & Validate > Run Import**).
* Added **Purge & Reload** and standalone **Danger Zone: Purge Catalog Only** (`POST /mds/v1/csv/purge`) with mandatory `"PURGE"` confirmation, batched Hub + Multisite Spoke cleanup, and protection for WooCommerce `product` posts.
* Added **Smart Column Mapping** (header synonyms + sample-data sniffing for DistroKid, TuneCore, CD Baby, Symphonic, Bandcamp, and Export) plus optional AI assistance via Google Gemini (`MDS_RS_GEMINI_API_KEY`), OpenAI (`MDS_RS_OPENAI_API_KEY`), or `mds_rs_csv_ai_map_columns`.
* Added **Duplicate & Identical-Record Rules** (skip identical records without DB writes or Spoke syncs, skip all existing UPCs, or force overwrite, plus within-CSV UPC deduplication).
* Added **Multi-Format Export & Restore (CSV / JSON / XML)** with Artist, Release Type, and Status filters, Excel-safe UTF-8 BOM, separate `{Provider} Link` columns, a Blank CSV Template download, and lossless JSON/XML backup restoration (including Artist profiles and multi-format `buy_now_links`) with XXE/DOCTYPE protection.

= 2.0.1 =

* Fixed Network Admin settings save (`NetworkAdmin::register_hooks()`) where the form action name did not match the hooked `network_admin_edit_mds_rs_save_network_settings` handler.
* Added centralized native WordPress `Update URI` GitHub Releases updater (`GitHubUpdater` + `ExtensionApi::register_github_updater()`) supporting private repos via `MDS_RS_GITHUB_TOKEN` and public repos with zero token.

= 2.0.0 =

* Introduced the versioned `MDS\ReleaseStudio\Api\ExtensionApi` (`2.0.0`) facade, Unified Audio API (`AudioApi`), and mobile-first **Release Player** (`mds-rs/release-player` / `[release-player]`) with built-in HTML5 preview fallback.
* Added automatic theme color-scheme detection (`ThemeScheme`) via WordPress Global Styles (`theme.json`), sticky real-time **Live Preview** and starter presets (**Auto-Match Theme**, **Twenty Twenty-Five — Light**, **Twenty Twenty-Five — Evening**) across both **Block Defaults** and **Default Templates**, and a unified theme-swatch color picker across all four Gutenberg blocks.
* Upgraded Hub-and-Spoke Multisite synchronization with a transport-agnostic `SyncTransportInterface`, asynchronous `SyncQueue` (Action Scheduler with WP-Cron fallback), and lifecycle mirroring (`trash`/`untrash`/`delete`).
* Replaced legacy Release and Artist meta boxes with tabbed native React workspaces, added Live Preview modals, Cache Management (9 cache plugins), 2-tier Artist/Release routing, and Media Formats multi-format Buy Now modals.
* Retired the legacy `Audio Player Manager` tab and `MDS_RS_*` global class aliases; see `changelog.md` for full details.

= 1.0.0 =
Includes Release and Artist content types, Release Meta / Release Links / Release Player / Artist Discography blocks and shortcodes, theme-aware Default Templates and Block Defaults with Live Preview, Hub-and-Spoke Multisite sync with Virtual Media, CSV import/export, 9-plugin Cache Management, and WordPress Abilities API integration. See the bundled `changelog.md` for the full version history.
