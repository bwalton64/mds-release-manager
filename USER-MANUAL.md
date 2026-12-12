# MDS Release Studio — User Manual

**Version:** `3.2.1`
**Requirements:** WordPress `7.0+` · PHP `8.0+` *(standalone; companion plugins are optional)*

## Overview & Getting Started

### What Release Studio Does

MDS Release Studio is the standalone WordPress.org-pristine host. It owns Release and Artist records, baseline metadata/editor/catalog behavior, native presentation, core settings, and neutral extension contracts. The shared Suite SDK atomically owns Release Meta, Release Links, and Release Player blocks and shortcodes, using the v1 Release snapshot and policy.

**Release Studio** turns WordPress into a music catalog for Artists and Releases. The plugin calls its visible workspace **Release Studio**. From Release Studio you can create Artist profiles, prepare and publish Releases, track catalog readiness, and display discographies, streaming links, and audio previews.

Release Studio remains usable by itself. Optional companion plugins may contribute extra tools inside the same workspace, but catalog creation, public displays, Release management, and core reporting do not require them.

### Installation & Activation

1. Go to **Plugins → Add New → Upload Plugin**.
2. Choose the `mds-release-studio` ZIP file and select **Install Now**.
3. Select **Activate Plugin**.
4. Open **Release Studio** from the WordPress Admin menu.

### First-Time Artist Onboarding

Release Studio opens in **Artist** mode for users with a standard editing role. Administrators may switch between **Artist** and **Label** using the two mode controls at the top of the dashboard.

For a new catalog, the Artist runway guides you through the minimum starting point:

```mermaid
flowchart LR
    artist["Create Artist draft"] --> method["Choose Release method"]
    method --> draft["Create or import Release draft"]
    draft --> editor["Continue editing and publish"]
```

1. Under **Set up your Artist runway**, enter an **Artist name** and optional **Short bio**.
2. Select **Create Artist draft**. This creates a draft; it does not publish the profile.
3. Choose one release method:
 - **Create manually:** Start an empty Release draft.
 - **Start with a UPC / EAN:** Enter the Release title and barcode to create an identified draft.
 - **Import a catalog:** Continue to **Release Studio → Import / Export**. This choice is available only to administrators on the Hub site.
4. Open the created draft from the completion card to add artwork, dates, links, and other details.

You may select **Pause setup** at any point. Your progress is saved for your WordPress user account, and the card offers **Resume setup** later.

### WordPress Multisite Setup

- Manage Releases and Artists on the Hub site.
- Activate Release Studio on every Spoke site that should receive the catalog.
- Spoke copies are read-only and update when Hub content is saved.
- On a Spoke, create and edit actions direct you back to the Hub workflow.

## Core Workflows

### Working in Artist Mode

Open **Release Studio → Dashboard** and stay in **Artist** mode for an action-led view:

- **Released Catalog**, **In Preparation**, and **Upcoming** summarize the catalog lifecycle.
- **Next Action** opens the highest-priority incomplete item.
- **Active Work** returns you to the most recently edited Release.
- **Upcoming** groups Releases with future release dates.
- **Needs Attention** highlights missing artwork, UPC/EAN, Artist links, or contributions supplied by active companion plugins.
- **Recent Work** provides quick links back to recent Releases.
- **Healthy / Completed** stays collapsed unless you expand it.
- The Artist selector limits the action-led cards to one roster member when needed.

### Working in Label Mode

Administrators can switch to **Label** at the top of **Release Studio → Dashboard**. Label mode is a catalog-wide reporting and triage workspace:

1. Review the **Release pipeline**.
2. Search by Release title, Artist, or UPC/EAN.
3. Filter by **Status**, **Stage**, or **Artist**.
4. Select a column heading to sort, and page through large catalogs.
5. Review **Readiness**, shown from four checks: Artwork, UPC, Artist, and Links.
6. Enter a **New view name** and select **Save private view** to preserve the current filters for your WordPress account.
7. Choose the view later from **Private view**. Saved views are private to your account, not shared catalog-wide.

Label mode also shows Published Releases, Published Artists, Catalog Readiness, Releases In Progress, readiness goals, recent Releases, and reporting cards contributed by active companion plugins.

### Creating an Artist Profile

1. Go to **Release Studio → Artists** and select **Add Artist**.
2. Add the Artist name and **Artist Photo**.
3. Complete the **Artist Manager** tabs:
 - **About Me:** Biography first, followed by official homepage, optional homepage redirect, default Buy Now URL, and contact details.
 - **Discography:** Choose the default destination for all Releases by this Artist and manage individual Release routing.
4. Use **Live Artist Preview** to check the page at desktop, tablet, and mobile sizes.
5. Select **Publish** or **Update**.

Public Artist pages show the portrait and a prominent Share action. Official Website, Store / Buy, and Booking / Press actions appear when those fields are configured. Long biographies show a **Read more** control. Discography supports Cards and List views, 10 Releases per page by default, and pagination.

The baseline **Artist Discography** block controls the Cards/List presentation and Releases-per-page value. Frontstage provides matching enhanced shortcode and builder integrations when installed.

### Publishing a Release

1. Go to **Release Studio → Releases** and select **Add Release**.
2. Add the Release title and cover art.
3. Complete the **Release Studio** editor tabs:
 - **About Release:** Movable sections for Description, UPC/EAN, Release Type, Primary Artist, Record Label, Distributor, tags, copyright notices, and verified industry codes.
 - **Streaming & Audio:** Streaming service URLs and an optional local MP3 or M4A preview.
 - **Store & Buy Links:** Media formats, store or edition labels, purchase URLs, button behavior, and optional per-Release routing override.
4. Select **Live Release Preview** to inspect the page.
5. Select **Publish** when the Release should be visible publicly.

A Release can be marked as released in the catalog by its UPC/EAN even while its WordPress status remains a draft. WordPress status controls editorial visibility; it is not the catalog release-state decision.

Public Release pages prioritize linked Artist and Release identity, visible Listen-provider buttons, and a primary Buy action. Tracklists are shown when available. If a preview cannot be resolved, Release Studio hides playback controls and displays an unavailable message instead of a zero-duration player.

The shared SDK owns Release Meta, Release Links, and Release Player output and their matching shortcodes. Frontstage may enhance provider, styling, and builder behavior, but it no longer owns those core surfaces.

### Managing Artist Release Routing

1. Open the Artist from **Release Studio → Artists**.
2. Select **Discography** in **Artist Manager**.
3. Choose one default:
 - **Fallback Page (Default)**
 - **Forward All Releases to Artist Website**
 - **Primary Buy Now URL** with Artist Website fallback
 - **Primary Buy Now URL** with Release Page fallback
4. Change individual routing in the Release table or from the Release editor when an exception is needed.
5. Select **Save Routing Changes**.

### Organizing Types, Formats, and Tags

- **Release Studio → Types:** Manage Release Types and their icons.
- **Release Studio → Formats:** Manage physical and digital media formats.
- **Release Studio → Tags:** Group Releases by genre, mood, series, or campaign.
- Use list-screen filters and sortable columns in **Release Studio → Releases**.

### Importing and Exporting a Catalog

Administrators on the Hub can open **Release Studio → Import / Export**:

1. Upload CSV, JSON, or XML.
2. Map fields and review validation.
3. Run the import and review the final report.

Catalog exports can use Artist, Release Type, and status filters. The catalog purge operation is destructive, requires explicit confirmation, and is available only on the Hub.

### Adding Catalog Displays to Pages

Open the Block Editor and search for the **Release Studio** block category:

1. Add **Release Meta** for catalog details.
2. Add **Release Links** for streaming and Buy Now options.
3. Add **Release Player** for the canonical audio component; Release Studio supplies the standard WordPress playback baseline and Frontstage can add optional provider enhancements.
4. Add **Artist Discography** for a Release table.
5. Add **Catalog / Discography Explorer** for search, filters, sorting, and pagination.

Baseline blocks detect the current Release or Artist automatically. On another page, select a specific record in the block settings. Matching `[release-meta]`, `[release-links]`, and `[release-player]` shortcodes are supplied by the shared SDK. Frontstage remains optional for advanced provider and page-builder behavior.

## Settings & Customization

Open **Release Studio → Settings**. The screen title remains **Release Studio** even though the installed plugin slug remains `mds-release-studio`.

### General

| Setting | Default | What It Does |
| :--- | :--- | :--- |
| **Redirect Single Release to Primary Buy/Stream Link** | Off | Sends visitors directly to the Primary Buy Now or streaming link instead of the Release page. |
| **Default Catalog Sort Order** | Newest Releases First | Controls archive and catalog ordering. |

Suite-wide icon loading and Release Studio uninstall retention are managed under **Settings → MDS System Manager → General**.

| Setting | Default | What It Does |
| :--- | :--- | :--- |
| **Custom Discography / Archive Page** | Default Release Archive | Assigns a published WordPress page as the main catalog landing page. |
| **Enable Artist Pretty Permalink Routing** | On | Enables clean Artist URLs and routing behavior. |

Release and archive fallback templates are always available. They yield when a custom theme, builder layout, or configured routing destination takes precedence.

| Setting | Default | What It Does |
| :--- | :--- | :--- |
| **Protect Catalog from AI Training Crawlers** | On | Publishes the site's text-and-data-mining preference. |
| **AI Crawler Policy** | Opt Out of AI Training (Recommended) | Chooses the declared treatment for catalog text and artwork. |
| **Machine-Readable Licensing Policy URL (Optional)** | Empty | Points to an optional public licensing-policy page or JSON file. |

### Appearance & Theme Matching

- Release pages and blocks adapt to WordPress Global Styles and supported theme or page-builder color systems.
- WordPress block themes expose Release Archive, Single Release, and Single Artist templates in **Appearance → Editor → Templates**.
- Blocks include native color, spacing, border, and layout controls.

## Troubleshooting & FAQ

### Common Issues & Fixes

**I only see Artist mode, not Label mode.**
Label mode requires the WordPress Administrator capability used to manage site options. Sign in with an administrator account.

**Import is unavailable in the onboarding card.**
Catalog import is intentionally limited to administrators on the Hub site. Switch to the Hub and use an administrator account.

**A Release or Artist page returns 404.**
Go to **Settings → Permalinks** and select **Save Changes** without changing the settings.

**A saved private pipeline view is not visible to another user.**
This is expected. Private views belong to the WordPress user who saved them.

**A companion action mentioned in documentation is not visible.**
Release Studio only shows companion-owned controls when that companion is active and registered. The core catalog workflow still works without it.

**Updates do not appear on the public site.**
Release Studio clears supported WordPress caches after catalog saves. Also purge any host CDN or server-level full-page cache.

**The Spoke cannot edit catalog records.**
Spokes are intentionally read-only. Open the Hub site, make the change, and let synchronization update the Spoke.

### Frequently Asked Questions

**Does the visible Release Studio name replace the plugin or its slugs?**
No. **Release Studio** is the visible workspace name. The installation folder, content types, URLs, integration hooks, and backend compatibility names remain unchanged.

**Does the standalone plugin contact providers or create catalog evidence snapshots?**
No. The standalone core manages WordPress catalog data and neutral extension points. Provider polling, external evidence collection, and provider-backed snapshots belong to separately installed companions.

**Does onboarding publish the Artist or Release?**
No. The onboarding workflow creates drafts so you can complete and review them before publishing.

**How is Release state different from WordPress status?**
Release state is calculated from catalog information such as UPC/EAN and release date. Draft, pending, published, and scheduled are WordPress visibility or editorial states.

### Deactivating & Uninstalling

- **Deactivate:** Hides Release Studio and public catalog integration while retaining catalog data and settings.
- **Delete with Wipe disabled:** Removes plugin settings and temporary caches while retaining Release and Artist posts.
- **Delete with Wipe enabled:** Permanently removes all Release and Artist posts and plugin settings. On Multisite, verify the setting only when a complete network catalog wipe is intended.
