# MDS Release Studio

Rudimentary WordPress catalog core for Artists, Releases, basic discography, streaming links, and standard audio previews. The visible workspace and backend identity are both **Release Studio** (`mds-release-studio`).

- **Product class:** Standalone WordPress.org-pristine host.
- **Required hosts:** None.
- **Package tier:** Free.
- **Ownership:** Release/Artist CPTs, baseline catalog/editor behavior, native presentation, core settings, and neutral client extension contracts. Release Studio remains the WordPress.org-pristine host for the shared SDK; the SDK owns the three core Release blocks and shortcodes.

- **Version:** `3.2.1` (Extension API `3.0.0`)
- **Requirements:** WordPress `7.0+` (Tested up to `7.x`) · PHP `8.0+`
- **Author:** Musty Dungeon Studios (a wholly owned subsidiary of Walton International Business Group LLC)
- **License:** GPL-3.0-or-later

> End-user instructions: [USER-MANUAL.md](USER-MANUAL.md)
> Version history: [changelog.md](changelog.md)

## Features

- **Release Studio dashboard:** A shared dashboard shell with **Artist** and **Label** modes. Artist mode provides first-run runway onboarding, next actions, active work, upcoming releases, roster filtering, attention items, recent work, and catalog completeness. Label mode adds a private, filterable Release pipeline with search, status, stage, Artist, sorting, pagination, readiness scoring, and per-user saved views.
- **Artist onboarding:** Create a draft Artist, then start a Release manually, start it with a UPC/EAN, or hand off to the existing catalog importer. Import is available only to administrators on the Hub site. The wizard can be paused and resumed without publishing drafts.
- **Releases and Artists:** Dedicated `release` and `artist` post types with `release_type`, `release_media_format`, and `release_tag` taxonomies, UPC/EAN normalization, copyright notices, registry IDs, artwork, streaming links, multi-format purchase links, routing, and audio previews.
- **Canonical SDK surfaces:** Release Meta, Release Links, and Release Player blocks and matching shortcodes are registered and rendered atomically by the shared Suite SDK. Release Studio provides its local context and editor metadata; Artist Discography remains a core host block.
- **WordPress-native public displays:** Basic Release, Artist, and Release Archive templates, standard audio preview playback, the SDK-owned core Release components, Artist Discography, and theme-aware baseline presentation.
- **Optional enhancements:** Frontstage can enrich provider, design, audio, Elementor, and Bricks behavior but does not own the core three blocks or shortcodes; Backstage supplies separate commercial-domain enhancements.
- **Hub-and-Spoke Multisite:** Auto-detected Hub ownership, read-only Spoke copies, asynchronous synchronization, lifecycle mirroring, VirtualMedia, and cache purging.
- **Catalog operations:** CSV, JSON, and XML import/export, duplicate handling, Hub-only catalog purge, content-protection settings, WordPress Abilities, REST access, and structured data.

## Release State and Readiness

Canonical Release state is distinct from WordPress editorial visibility:

- A normalized UPC/EAN identifies catalog state.
- `ReleaseState` resolves the lifecycle as **In preparation**, **Upcoming**, or **Released**.
- Draft, pending, future, private, publish, and trash remain independent WordPress post statuses.
- Label pipeline readiness is the presence of artwork, UPC/EAN, Artist, and streaming links; it is displayed as `0–4` checks and a percentage, not as a global release decision.

## WordPress.org-Pristine Boundary

Release Studio is the standalone catalog core:

- It owns catalog content, rudimentary public displays, core settings, onboarding, Studio reporting, and neutral extension contracts, and hosts the shared Release Presentation SDK adapter. The SDK owns Release Meta, Release Links, and Release Player registration/rendering under a v1 snapshot and policy.
- Technical credentials belong to System Manager; enhanced presentation belongs to client plugins.
- It does not require Catalog Studio, Platform Manager, Backstage, Commerce, Frontstage, or Promote for core catalog workflows.
- It does not poll third-party catalog providers, own provider snapshots, or make a provider-backed release decision.
- Companion-only UI and services are contributed at runtime through extension hooks, registries, and the versioned Extension API. When a companion is absent, standalone Release Studio shows no dead controls or companion-specific dependency.
- Backend slugs such as `mds-release-studio`, `release`, `artist`, `mds-rs`, `mds/v1`, and existing `mds_rs_*` hooks remain unchanged even though the visible admin title is **Release Studio**.

## Installation

1. Copy this repository into `wp-content/plugins/mds-release-studio/`.
2. Install PHP dependencies:
 ```bash
   composer install
   ```
3. Activate **Release Studio** in WordPress.
4. Open **Release Studio**. Artist mode appears first for new users; administrators can switch to **Label** mode.
5. Review **Release Studio → Settings** before publishing.

## Local Development (Windows 11 / LocalWP)

```bash
# PHP tools
composer install
composer phpcs
composer phpcbf

# Standalone PHP tests
php tests/artist-onboarding.php
php tests/release-pipeline-api.php
php tests/theme-scheme.php
php tests/block-defaults.php
php tests/block-styles-parity.php
php tests/cache.php
php tests/release-search.php
php tests/settings-save.php
php tests/settings-tabs.php
php tests/sync.php
php tests/uninstall.php

# JavaScript, CSS, and Playwright E2E (Node 22+)
npm install
npm run lint:js
npm run lint:css
npm run test:e2e
```

Release Studio tests also live under `tests/e2e/`, including `label-pipeline.spec.js`, the onboarding checks in `core-dashboards.spec.js`, Studio modal coverage, dashboard parity, permissions, WCAG checks, and suite regression tests.

## REST and Companion Integration

Core dashboards and onboarding use authenticated `mds/v1` REST routes. The Label pipeline and private saved views are administrator-only; onboarding progress is limited to users who can edit posts. Companion plugins integrate through `MDS\ReleaseStudio\Api\ExtensionApi` (`MDS_RS_API_VERSION = '3.0.0'`), `mds_rs_*` hooks, and `window.MdsExtensionRegistry`.

Key extension surfaces include:

- Release context: `mds_rs_release_context_post` and `mds_rs_release_meta_context_upc`
- Settings and UI: `mds_rs_dashboard_enqueue`, `mds_rs_settings_enqueue`, `mds_rs_cpt_enqueue`, `mds_rs_site_settings_tabs`, and `mds_rs_dynamic_block_context_attrs`
- Synchronization: `mds_rs_sync_target_sites`, `mds_rs_spoke_protected_meta_keys`, `mds_rs_after_shadow_sync`, and `mds_rs_purge_cache`

See the user manual for workflows that do not require internal extension details.
