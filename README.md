# MDS Release Manager

Comprehensive WordPress music catalog, artist discography, streaming links, and unified audio preview manager — built for single-site installs and Hub-and-Spoke WordPress Multisite networks.

- **Version:** `3.0.0` (Extension API `3.0.0`)
- **Requirements:** WordPress `7.0+` (Tested up to `7.x`) · PHP `8.0+`
- **Author:** Musty Dungeon Studios (a wholly owned subsidiary of Walton International Business Group LLC)
- **License:** GPL-3.0-or-later

> Looking for end-user and site-admin instructions? See [USER-MANUAL.md](USER-MANUAL.md).  
> Looking for version history? See [changelog.md](changelog.md).  
> Looking for deep suite architectural contracts? See [technical-blueprint.md](../mds-cloud-gateway/.agents/technical-blueprint.md).

---

## Features

- **Releases & Artists CPTs:** Dedicated `release` and `artist` post types with **Release Types** (`release_type`), **Media Formats** (`release_media_format`), and **Release Tags** (`release_tag`), plus React-powered **Dashboard**, **Settings**, and **CPT Studio Modal Host** (`js/rm-cpt-host.js`).
- **5 Core Gutenberg Blocks & Matching Shortcodes:**
  - `mds-rm/release-meta` / `[release-meta]` — Structured release metadata and Font Awesome / Dashicons support.
  - `mds-rm/release-links` / `[release-links]` — Streaming links and multi-format **Buy Now** modal (`picker` or `direct`).
  - `mds-rm/release-player` / `[release-player]` — Mobile-first, zero-bandwidth JIT audio preview player.
  - `mds-rm/artist-discography` / `[artist-discography]` — Paginated, styleable artist discography table.
  - `mds-rm/catalog-explorer` / `[catalog-explorer]` — Searchable catalog archive & filter grid.
- **Theme-Adaptive Styling:** Automatic WCAG-aware theme color-scheme detection (`ThemeScheme`) for light and dark themes, centralized **Default Templates**, and **Block Defaults** with sticky Live Preview.
- **2-Tier Artist & Release Routing:** Artist-level default release policies with per-release overrides and extension routing hooks.
- **Hub-and-Spoke Multisite Sync:** Diff-based broadcast with automatic Multisite detection, asynchronous `SyncQueue`, and zero-duplication `VirtualMedia`.
- **Import/Export (CSV, JSON & XML), Cache Management, TDM Compliance & Abilities API:** 3-step React Import Wizard, Hub+Spoke Purge & Reload, CSV/JSON/XML export, TDMRep AI & TDM Compliance settings, `SecretVault`, 9-plugin coalesced cache purging, and WordPress 7.0 MCP Abilities (`mds/v1`).

---

## Installation

1. Clone or copy this repository into `wp-content/plugins/mds-release-manager/`.
2. Install PHP dependencies and generate the Composer autoloader:
   ```bash
   composer install
   ```
3. Activate **MDS Release Manager** in WordPress.
4. Configure settings under **Release Manager → Settings**.

---

## Local Development (Windows 11 / LocalWP)

```bash
# Install PHP dev tools (WPCS 3 + PHPCompatibilityWP)
composer install

# Run WordPress Coding Standards & PHP 8.0 compatibility checks
composer phpcs
composer phpcbf

# Run standalone PHP unit tests
php tests/theme-scheme.php
php tests/audio-api.php
php tests/block-defaults.php
php tests/block-styles-parity.php
php tests/cache.php
php tests/release-search.php
php tests/settings-save.php
php tests/settings-tabs.php
php tests/sync.php
php tests/uninstall.php

# JS/CSS linting & Playwright E2E (requires Node 22+)
npm install
npm run lint:js
npm run lint:css
npm run test:e2e
```

---

## Companion Plugin Integration

Add-on plugins (`mds-backstage`, `mds-frontstage`, `mds-commerce`, `mds-promote`) integrate via `MDS\ReleaseManager\Api\ExtensionApi` (`MDS_RM_API_VERSION = '3.0.0'`), `mds_rm_*` hooks, and `window.MdsExtensionRegistry`:
- Direct context resolution: `mds_rm_release_context_post` and `mds_rm_release_meta_context_upc`.
- Settings & UI extensibility: `mds_rm_dashboard_enqueue`, `mds_rm_settings_enqueue`, `mds_rm_cpt_enqueue`, `mds_rm_site_settings_tabs`, `mds_rm_dynamic_block_context_attrs`.
- Audio & Sync extensibility: `mds_rm_audio_providers`, `mds_rm_audio_manifest`, `mds_rm_sync_target_sites`, `mds_rm_spoke_protected_meta_keys`, `mds_rm_after_shadow_sync`, `mds_rm_purge_cache`.

See [technical-blueprint.md](../mds-cloud-gateway/.agents/technical-blueprint.md) for the complete suite hook, REST, and option contract.
