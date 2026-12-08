=== MDS Release Manager ===
Contributors: bwalton64
Tags: music, discography, artists, releases, streaming
Requires at least: 7.0
Tested up to: 7.x
Requires PHP: 8.0
Stable tag: 3.2.2
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Manage music releases, artist discographies, release metadata, streaming links, and audio previews in WordPress.

== Description ==

**MDS Release Manager** adds dedicated **Releases** (`release`) and **Artists** (`artist`) content types to WordPress. Organize your catalog with **Release Types** (`release_type`), **Media Formats** (`release_media_format`), and **Release Tags** (`release_tag`), and manage UPC/EAN barcodes, record labels, distributors, streaming links, multi-format Buy Now links, local audio preview URLs, Schema.org metadata, and W3C TDM Reservation AI crawler headers from one unified workspace.

Five Gutenberg blocks (category **MDS Release Manager**) and matching shortcodes display catalog data anywhere:

* **Release Meta** (`mds-rm/release-meta` / `[release-meta]`) — Release year, label, distributor, UPC/EAN, format, and tags.
* **Release Links** (`mds-rm/release-links` / `[release-links]`) — Streaming service buttons and multi-format Buy Now modal or direct link.
* **Release Player** (`mds-rm/release-player` / `[release-player]`) — Mobile-first, zero-bandwidth Just-in-Time audio preview player.
* **Artist Discography** (`mds-rm/artist-discography` / `[artist-discography]`) — Responsive discography table.
* **Catalog / Discography Explorer** (`mds-rm/catalog-explorer` / `[catalog-explorer]`) — Filterable catalog grid and archive explorer.

Release and Artist pages automatically render clean, theme-aware layouts configurable under **Release Manager → Settings → Fallback Templates & Routing**. On WordPress Multisite, catalog sync and Hub-and-Spoke topology auto-detect cleanly across sites where `mds-release-manager` is active, with built-in coalesced cache purging across 9 popular WordPress cache plugins and CSV/JSON/XML catalog transfer.

== Installation ==

1. Upload the `mds-release-manager` folder to `wp-content/plugins`, or upload the plugin ZIP through **Plugins → Add New → Upload Plugin**.
2. Activate **MDS Release Manager**.
3. Open **Release Manager** to view your **Dashboard**, then review **Release Manager → Settings** (**General**, **Fallback Templates & Routing**, and **AI & TDM Compliance**).
4. Create an Artist under **Release Manager → All Artists**, then add a Release under **Release Manager → All Releases** with a UPC/EAN and Release Type.

== Frequently Asked Questions ==

= Do I need any page builder or commercial plugins to use MDS Release Manager? =

No. **MDS Release Manager** is 100% free, standalone, and WordPress.org compliant. Optional companion AddOns (`MDS Backstage`, `MDS Frontstage`, `MDS Commerce`, `MDS Promote`) extend the unified Studio Modal bar and Settings tabs seamlessly when active.

= Which shortcodes are available? =

Use `[release-meta]`, `[release-links]`, `[release-player]`, `[artist-discography]`, and `[catalog-explorer]`. Release shortcodes automatically detect the current Release and accept `release_id` or `upc`:

`[release-meta release_id="92" fields="release_title,release_type,upc_ean" gap="12px"]`

`[release-links release_id="92" order="Spotify,Apple Music,__buy_now" buy_now_mode="picker"]`

`[release-player release_id="92" show_tracklist="1" max_width="480px" shadow="subtle"]`

`[artist-discography artist_id="70" striped="1" header_background="#222222"]`

`[catalog-explorer per_page="12"]`

See `USER-MANUAL.md` for full attribute tables and configuration details.

= How are icons loaded? =

Under **Release Manager → Settings → General**, **Font Awesome Icon Source** defaults to **Auto**: if an active Font Awesome plugin is detected, MDS Release Manager defers to it; otherwise you can select CDN, Theme-provided, or Disabled.

= Can I use this on WordPress Multisite? =

Yes. Core Hub-and-Spoke catalog sync auto-detects cleanly when `mds-release-manager` is active across sites on a network, while optional **MDS Backstage** adds managed multisite/remote spoke governance and VirtualMedia controls.

== Changelog ==

= 3.2.2 =
* Synced the shared Suite and Admin SDKs for Cloud Broker-owned package, topology, and entitlement coordination while preserving the standalone WordPress.org core.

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
* Unified Dashboard, Settings, and CPT Modal Host SPAs on shared `sdk/ui/` with neutral `ExtensionApi` v3.0.0 extension slots.

= 3.0.1 =
* Stability and compatibility updates for WordPress 7.x and PHP 8.0+.

= 3.0.0 =
* Streamlined Release Manager into a 100% standalone, WordPress.org-pristine catalog core with neutral extension hooks and `ExtensionApi` v3.0.0.

= 2.3.1 =
* Force live Multisite Topology refresh on Settings screen so Store spokes (MDS Commerce / WooCommerce) appear immediately.

= 2.3.0 =
* Added unified compact MDS header & quick-nav bar across Release/Artist CPT list, Classic editor, and taxonomy screens; tokenized Settings/Dashboard/Import-Export shells via --mds-admin-* custom properties; bundled WordPress.org-pristine UI SDK v1.2.0; removed legacy GatewayBridge.

= 2.2.0 =

* Renamed the top-level WordPress admin menu to **Release Manager** and added a native React **Dashboard** as the default landing page (catalog KPIs, completeness health checklist, recent releases, active theme scheme, and Multisite Hub/Spoke status).
* Added a dedicated **Release Archive Template** panel under **Release Manager > Settings > Default Templates** with full styling controls, live preview, and **Designated Archive Page** routing (assign any published WordPress Page in any language to inherit its slug, title, intro content, and navigation menu highlighting).
* Registered native WordPress 7.x block templates (`archive-release`, `single-release`, `single-artist`) via `register_block_template()` for Site Editor and built-in Template Selector support.
* Upgraded `ThemeScheme` with multi-source detection (**Elementor Active Kit**, **Bricks Theme Styles**, **WordPress Global Styles**, **Kadence/Astra/GeneratePress**), automatic color-override baseline resets on theme/scheme switch, and a unified `ThemeSchemeBar` across Default Templates and Block Defaults.
* Replaced `dashicons-album` everywhere with the official **Musty Dungeon Studios** SVG/PNG logo (`BrandIcon` + `ExtensionApi` helpers + GitHub updater modal icons), retired user-facing "Fallback" terminology, completed 5-widget Elementor parity, added Breakdance detection, and updated licensing to **GPL-3.0-or-later**.

= 2.1.0 =

* Added the native **Catalog / Discography Explorer** (`mds-rm/catalog-explorer` Gutenberg block, `[catalog-explorer]` shortcode, `GET /mds/v1/catalog` public REST endpoint) with server-rendered initial load, live search (title, artist, UPC/EAN), faceted filters (Artist, Release Type, Year, Release Tags, Record Label, Media Format), sorting, active filter chips, bookmarkable URL query sync, configurable **Numbered Pagination** or **Load More**, inline 1-click JIT Audio Preview buttons, and an optional **Use Catalog Explorer on `/release/` Archive Page** toggle in **Default Templates**.
* Renamed `CsvHandler` → `ImportExportHandler` and `CsvFieldMapper` → `ImportFieldMapper` for format-agnostic CSV/JSON/XML import/export support.
* Moved direct Gemini/OpenAI LLM column mapping out of Free Core into companion `mds-metadata` via neutral `mds_rm_import_ai_status` / `mds_rm_import_ai_map_columns` filters for a 100% self-contained, Clean-Core WordPress.org experience.

= 2.0.4 =

* Added **Release Player** (`show_player` + `player` slot) to **Releases > Settings > Default Templates** and automatic Release fallback pages (`templates/release-fallback.php`, Live Release Preview), suppressed automatically when `mds-rm/release-player` or `[release-player]` is placed manually in post content.
* Replaced the **Component Order** dropdown in **Default Templates > Component Visibility & Order** with a visual stack-order list featuring **Up / Down arrow buttons**, inline Show/Hide toggles, `wp.a11y.speak()` announcements, and live Release Player preview.
* Added the `mds-rm/release-editor/upc-actions` SlotFill, live editor state accessor (`window.mdsRmGetReleaseEditorState`), and `mds-rm:apply-release-metadata` CustomEvent bridge for companion metadata plugins.

= 2.0.2 =

* Redesigned **Releases > Import/Export** to match **Releases > Settings** with a 3-step React Import Wizard (**Upload & Mode > Map Columns & Validate > Run Import**).
* Added **Purge & Reload** and standalone **Danger Zone: Purge Catalog Only** (`POST /mds/v1/csv/purge`) with mandatory `"PURGE"` confirmation, batched Hub + Multisite Spoke cleanup, and protection for WooCommerce `product` posts.
* Added **Smart Column Mapping** (header synonyms + sample-data sniffing for DistroKid, TuneCore, CD Baby, Symphonic, Bandcamp, and MDS Export) plus optional AI assistance via Google Gemini (`MDS_RM_GEMINI_API_KEY`), OpenAI (`MDS_RM_OPENAI_API_KEY`), or `mds_rm_csv_ai_map_columns`.
* Added **Duplicate & Identical-Record Rules** (skip identical records without DB writes or Spoke syncs, skip all existing UPCs, or force overwrite, plus within-CSV UPC deduplication).
* Added **Multi-Format Export & Restore (CSV / JSON / XML)** with Artist, Release Type, and Status filters, Excel-safe UTF-8 BOM, separate `{Provider} Link` columns, a Blank CSV Template download, and lossless JSON/XML backup restoration (including Artist profiles and multi-format `buy_now_links`) with XXE/DOCTYPE protection.

= 2.0.1 =

* Fixed Network Admin settings save (`NetworkAdmin::register_hooks()`) where the form action name did not match the hooked `network_admin_edit_mds_rm_save_network_settings` handler.
* Added centralized native WordPress `Update URI` GitHub Releases updater (`GitHubUpdater` + `ExtensionApi::register_github_updater()`) supporting private repos via `MDS_RM_GITHUB_TOKEN` and public repos with zero token.

= 2.0.0 =

* Introduced the versioned `MDS\ReleaseManager\Api\ExtensionApi` (`2.0.0`) facade, Unified Audio API (`AudioApi`), and mobile-first **Release Player** (`mds-rm/release-player` / `[release-player]`) with built-in HTML5 preview fallback.
* Added automatic theme color-scheme detection (`ThemeScheme`) via WordPress Global Styles (`theme.json`), sticky real-time **Live Preview** and starter presets (**Auto-Match Theme**, **Twenty Twenty-Five — Light**, **Twenty Twenty-Five — Evening**) across both **Block Defaults** and **Default Templates**, and a unified theme-swatch color picker across all four Gutenberg blocks.
* Upgraded Hub-and-Spoke Multisite synchronization with a transport-agnostic `SyncTransportInterface`, asynchronous `SyncQueue` (Action Scheduler with WP-Cron fallback), and lifecycle mirroring (`trash`/`untrash`/`delete`).
* Replaced legacy Release and Artist meta boxes with tabbed native React workspaces, added Live Preview modals, Cache Management (9 cache plugins), 2-tier Artist/Release routing, and Media Formats multi-format Buy Now modals.
* Retired the legacy `Audio Player Manager` tab and `MDS_RM_*` global class aliases; see `changelog.md` for full details.

= 1.0.0 =
Includes Release and Artist content types, Release Meta / Release Links / Release Player / Artist Discography blocks and shortcodes, theme-aware Default Templates and Block Defaults with Live Preview, Hub-and-Spoke Multisite sync with Virtual Media, CSV import/export, 9-plugin Cache Management, and WordPress Abilities API integration. See the bundled `changelog.md` for the full version history.
