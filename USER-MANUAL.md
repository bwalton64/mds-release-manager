# MDS Release Manager — User Manual

**Version:** `3.0.0` (Extension API `3.0.0`)  
**Requirements:** WordPress `7.0+` (Tested up to `7.x`) · PHP `8.0+`

## Table of Contents
1. [Overview](#overview)
2. [Installation & Setup](#installation--setup)
3. [Getting Started & Core Workflows](#getting-started--core-workflows)
4. [Settings Reference](#settings-reference)
5. [Frontend Display & Styling](#frontend-display--styling)
6. [Appendix: Blocks & Shortcodes Reference](#appendix-blocks--shortcodes-reference)
7. [Troubleshooting, Caching & FAQ](#troubleshooting-caching--faq)
8. [Uninstalling & Data Cleanup](#uninstalling--data-cleanup)

---

## 1. Overview

**MDS Release Manager** is the 100% WordPress.org-compliant free catalog engine for artists, bands, labels, and music networks. Manage **Releases** and **Artists** (UPC/EAN barcodes, Release Types, Media Formats, Release Tags, streaming links, multi-format Buy Now links, audio preview URLs, Schema.org metadata, and W3C TDM AI crawler reservations) and display your catalog using automatic fallback templates, 5 core Gutenberg blocks, or shortcodes.

```mermaid
flowchart LR
    Core["Release Manager Core (Free Catalog Engine)"] -->|"Fallback Templates & 5 Blocks"| Site["Public Release & Artist Pages"]
    Core -->|"window.MdsExtensionRegistry & mds_rm_* Hooks"| Studios["Optional AddOn Studios (Frontstage · Commerce · Promote · Backstage)"]
```

---

## 2. Installation & Setup

1. Upload and activate **MDS Release Manager** via **Plugins → Add New → Upload Plugin** (or **Plugins**).
2. Open **Release Manager** in the WordPress admin sidebar to review your **Dashboard** KPIs, catalog completeness goals, and any connected AddOn summaries.
3. Open **Release Manager → Settings** to configure **General**, **Fallback Templates & Routing**, and **AI & TDM Compliance** (plus any installed AddOn sub-tabs).

### Optional Suite AddOns (Unified Suite v3.x)
When installed alongside **MDS Release Manager**, optional companion plugins integrate cleanly into the unified **Release Manager → Dashboard**, **Release Manager → Settings**, and CPT Studio Modal bars:
- **MDS Backstage:** Network OS, centralized Suite License Broker, Multisite/Spoke Topology & Sync, Import/Export, Catalog Metadata/Rights/DDEX (**Catalog Studio**), and White-Label Studio.
- **MDS Frontstage:** Presentation, 12+ DSP audio previews, Visual Designers, 86+ music platform directory, and Live EPK / Press Kits (**Frontstage Studio**).
- **MDS Commerce:** WooCommerce, Shopify, Wix, Print-on-Demand fulfillment, and **Store Chooser** (**Commerce Studio**).
- **MDS Promote:** Launch timelines, smart links (`/listen`, `/presave`, `/gate`), Audiogram Studio, social scheduling, ad blueprints, and S2S attribution (**Promotion Studio**).

---

## 3. Getting Started & Core Workflows

### Creating an Artist
1. Navigate to **Release Manager → All Artists → Add New Artist**.
2. Enter the Artist Name, Biography, and Portrait (Featured Image).
3. In the **Artist Manager** workspace, configure optional Contact Details, Homepage URL, and Default Routing Policy.
4. Click **Update** / **Publish**, then use any active CPT Studio buttons inline beside **Add New Artist** (**Catalog Studio**, **Frontstage Studio**, **Commerce Studio**) when companion AddOns are active.

> **Screenshot:** *Artist edit screen showing the inline Studio Modal launcher buttons beside Add New Artist.*

### Creating a Release
1. Navigate to **Release Manager → All Releases → Add New Release**.
2. Enter Title, Liner Notes / Excerpt, and Cover Art (Featured Image).
3. In the **Release Manager** workspace:
   - **Identity & Catalog:** Enter **Barcode (UPC / EAN)** (leading zeroes preserved automatically), **Release Type**, **Primary Artist**, **Record Label**, **Distributor**, and **Release Tags**.
   - **Streaming & Audio:** Add streaming URLs (Spotify, Apple Music, Bandcamp, etc.) and an optional local **Audio Preview URL (`.mp3`)**.
   - **Buy Now & Routing:** Configure **Media Formats** (`Digital Download`, `CD`, `Vinyl`, etc.) and Buy Now routing behavior (`Choose Format Modal` or `Primary Direct Link`).
4. Click **Publish** / **Update**.

---

## 4. Settings Reference

Open **Release Manager → Settings** to manage core settings across unified sub-tabs:

### Sub-Tab 1: General
| Setting | Default | What It Does |
| :--- | :--- | :--- |
| **Redirect Single Release to Primary Buy/Stream Link** | Off | Optionally redirects single Release visitors directly to the configured Buy Now or streaming link. |
| **Default Catalog Sort Order** | `date_desc` | Orders Release archive listings by Release Date or Title. |
| **Font Awesome Icon Source** | `auto` | Uses an active Font Awesome plugin if detected, loads CDN, defers to theme, or disables icon CSS. |
| **Wipe All Catalog Data on Plugin Uninstall** | Off | When enabled, deleting the plugin permanently removes all plugin options and Release/Artist posts. |

### Sub-Tab 2: Fallback Templates & Routing
- **Enable Core Fallback Single Release Template:** Renders clean cover art, metadata, links, and player when your theme doesn't define a custom template.
- **Enable Core Fallback Release Archive Template:** Renders a grid archive for `/release/`.
- **Custom Discography / Archive Page:** Designate any published WordPress Page as your canonical Releases archive landing page.
- **Enable Artist Pretty Permalink Routing:** Routes `/artist/{slug}/` pages cleanly.

### Sub-Tab 3: AI & TDM Compliance
- **Send W3C TDM Reservation Header (EU DSM Art. 4):** Emits standardized `tdm-reservation` HTTP headers and meta tags.
- **AI Crawler Policy:** Choose `opt_out`, `restricted`, or `allow` for AI training/indexing crawlers.
- **Machine-Readable Licensing Policy URL:** Optional URL pointing automated crawlers to your licensing terms (e.g., `https://mydomain.com/tdm-policy.json`).

*(When AddOns are active, additional unified sub-tabs such as **Frontstage**, **Commerce**, **Promote**, and **Backstage** appear inside the same Settings bar.)*

---

## 5. Frontend Display & Styling

- **Automatic Fallback & Theme Scheme Detection (`ThemeScheme`):** Unset colors inherit active theme Global Styles (`theme.json`) across light and dark variations.
- **Zero-Bandwidth Audio Previews (`AudioApi`):** Core plays local `audio_preview_url` `.mp3` clips Just-in-Time on click; when **MDS Frontstage** is active, external DSP providers resolve automatically by priority.

---

## 6. Appendix: Blocks & Shortcodes Reference

### Core Gutenberg Blocks (`mds-rm/*`)

| Block Title | Block Name | Matching Shortcode | Key Attributes |
| :--- | :--- | :--- | :--- |
| **Release Meta** | `mds-rm/release-meta` | `[release-meta]` | `release_id`, `upc`, `fields`, `gap`, `background`, `color` |
| **Release Links** | `mds-rm/release-links` | `[release-links]` | `release_id`, `upc`, `order`, `hide`, `new_tab`, `buy_now_mode` |
| **Release Player** | `mds-rm/release-player` | `[release-player]` | `release_id`, `upc`, `provider`, `show_artwork`, `show_tracklist`, `sampler_mode` |
| **Artist Discography** | `mds-rm/artist-discography` | `[artist-discography]` | `artist_id`, `striped` |
| **Catalog / Discography Explorer** | `mds-rm/catalog-explorer` | `[catalog-explorer]` | `artist_id`, `type`, `per_page`, `columns`, `sort` |

Example shortcodes:
```text
[release-meta release_id="92" fields="release_year,record_label,release_type,upc_ean"]
[release-links release_id="92" new_tab="1"]
[release-player release_id="92" show_tracklist="1"]
[artist-discography artist_id="70" striped="1"]
[catalog-explorer per_page="12"]
```

---

## 7. Troubleshooting, Caching & FAQ

- **Release or Artist pages return 404 after activation:** Go to **Settings → Permalinks** and click **Save Changes** to flush WordPress rewrite rules.
- **Cache not refreshing after catalog edits:** Core coalesces purges across 9 major caching plugins automatically (`Purge Cache Now` tools are managed cleanly via **MDS Backstage** when active).
- **Audio Player doesn't appear:** Confirm either a local `audio_preview_url` `.mp3` is set on the Release or **MDS Frontstage** external audio providers are configured.

---

## 8. Uninstalling & Data Cleanup

- **Deactivating** preserves all Releases, Artists, taxonomies, and settings.
- **Deleting** via **Plugins → Delete** removes core `mds_rm_*` options while **preserving Release and Artist posts by default**, unless **Wipe All Catalog Data on Plugin Uninstall** was explicitly enabled in **Release Manager → Settings → General**.
