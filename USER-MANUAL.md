# MDS Release Manager — User Manual

**Version:** `3.2.0`  
**Requirements:** WordPress `7.0+` · PHP `8.0+` *(100% standalone; no companion plugins or page builders required)*

## Overview & Getting Started

### What MDS Release Manager Does

**MDS Release Manager** turns your WordPress site into a complete music catalog and discography hub. You can manage **Artists**, publish **Releases** with cover art, UPC/EAN barcodes, streaming links, multi-format **Buy Now** options, audio previews, copyright notices, and platform IDs, and showcase your catalog anywhere using five native WordPress blocks.

Out of the box, the plugin provides clean, theme-aware layouts for individual Release pages, Artist profiles, and your main Releases archive, adds search-engine music structured data automatically, and lets you declare AI training crawler preferences for your catalog.

### Installation & Activation

1. In WordPress Admin, go to **Plugins → Add New → Upload Plugin**.
2. Choose the `mds-release-manager` ZIP file and click **Install Now**.
3. Click **Activate Plugin**.
4. A new **Release Manager** menu appears in your WordPress Admin sidebar.

### First-Time Setup

1. Open **Release Manager → Dashboard** to see the next recommended action, your active work, upcoming dates, and anything that needs attention.
2. Open **Release Manager → Settings** and review the three core configuration tabs:
   - **General & Catalog** — Choose your default catalog sort order and icon source.
   - **Fallback Templates & Routing** — Confirm that built-in templates and artist permalinks are enabled, and optionally assign a custom WordPress page as your main discography archive.
   - **AI & Content Protection** — Review your default AI crawler protection policy.
3. Click **Save** on any tab where you make changes.

### WordPress Multisite Setup

If you run a WordPress Multisite network, **MDS Release Manager** automatically detects every site in the network where the plugin is active:

- **Hub Site:** Your primary catalog site where you create, edit, and organize Releases and Artists.
- **Spoke Sites:** Secondary sites on the network that automatically receive synchronized, read-only copies of your Releases, Artists, and artwork whenever you save changes on the Hub.

No manual site-by-site copying is needed—simply activate the plugin on your Hub and any Spoke sites that should display your catalog.

## Core Workflows

```mermaid
flowchart LR
    artist["1. Create Artist Profile"] --> release["2. Add Release & Links"]
    release --> preview["3. Live Preview & Publish"]
    preview --> display["4. Display with Blocks or Archive"]
```

### Creating an Artist Profile

1. Go to **Release Manager → Artists** and click **Add Artist**.
2. Enter the artist's name as the title, add their biography in the main content area, and set their portrait using **Artist Photo** in the sidebar.
3. In the **Artist Manager** workspace below the editor, open the **Profile & Contact** tab:
   - **Official Homepage URL:** Enter the artist's external website (for example, `https://mydomain.com`).
   - **Redirect visitors to official homepage (302 Found):** Turn this on if you want visitors who open this artist's WordPress page to be forwarded straight to their official website.
   - **Default Store / Buy Now URL:** Optionally enter a fallback store link used automatically for any release by this artist that does not specify its own Buy Now link.
   - **Contact & Booking Information:** Add management, booking, or press contact details using the rich-text editor.
4. Click **Live Artist Preview** near the top of the screen to check how the page looks on **Desktop**, **Tablet**, and **Mobile** viewports.
5. Click **Publish** (or **Update**).

### Publishing a Release

1. Go to **Release Manager → Releases** and click **Add Release**.
2. Enter the release title, add optional liner notes or description in the editor, and upload your artwork under **Cover Art** in the sidebar.
3. Complete the tabs inside the **Release Manager** workspace:
   - **Identity & Catalog:**
     - **Barcode (UPC / EAN):** Enter the 12-digit UPC or 13-digit EAN barcode (leading zeroes are preserved automatically).
     - **Release Type:** Select the primary type (**Single**, **EP**, **Album**, **Compilation**, **Live**, **Soundtrack**, or **Remix**).
     - **Primary Artist:** Type at least two characters to search and link a published Artist profile.
     - **Record Label**, **Distributor**, and **Release Tags:** Fill in optional catalog metadata and tags.
   - **Streaming & Audio:**
     - Click **+ Add Streaming Link**, select a streaming platform, and paste the release URL. Repeat for each service.
     - Under **Local Audio Preview (.mp3 / .m4a)**, click **Select Audio** to pick a preview file from your Media Library or paste a direct audio URL. Setting a local preview overrides automatic provider previews in the Release Player.
   - **Buy Now & Routing:**
     - Click **+ Add Media Format** to add purchase links for each format (such as **Digital Download**, **CD**, or **Vinyl LP**), add an optional **Store / Edition** label, paste the **Buy Now URL**, and select **Primary** for your main purchase link.
     - Choose the **Buy Now Button Behavior**: use the site/block default, link directly to the Primary URL, or open a **Show Modal Popup (choose format)** picker when multiple formats exist.
     - Optionally expand **Advanced: Page Routing Override** if this release should redirect differently from its artist's default routing policy.
   - **Copyright:** Enter your **℗ Master Recording Notice**, **© Composition & Artwork Notice**, **Territory of First Publication (ISO 2-letter)**, and **Metadata Language (ISO 639-2)**.
   - **Registry IDs:** Optionally record verified platform and encyclopedia IDs (such as MusicBrainz, Spotify, Apple Music, Discogs, Bandcamp, Deezer, Wikidata, Amazon Music, YouTube Music, and TIDAL) to strengthen cross-platform attribution.
4. Click **Live Release Preview** to inspect the rendered page across **Desktop**, **Tablet**, and **Mobile** views.
5. Click **Publish** when the record should be visible publicly. A catalog item is considered **released** by the MDS Artist Suite when it has a UPC/EAN; WordPress Publish status only controls page visibility.

### Managing Artist & Release Routing

You can control whether visitors see a release's on-site landing page or are redirected to an artist website, store link, or custom URL:

1. Open an artist under **Release Manager → Artists** and select the **Release Routing** tab inside **Artist Manager**.
2. Choose a **Default Routing Policy for All Releases**:
   - **Fallback Page (Default):** Show the release page on your site.
   - **Forward All Releases to Artist Website:** Redirect release links to the artist's official homepage.
   - **Primary Buy Now URL (fallback to Artist Website):** Redirect to each release's Primary Buy Now URL, or fall back to the artist's website if none is set.
   - **Primary Buy Now URL (fallback to Release Page):** Redirect to each release's Primary Buy Now URL, or show the release page if none is set.
3. To override specific releases, change the **Routing Mode** directly in the release table (or select multiple releases and use **Bulk Actions**). Click **Reset All to Inherit** to clear individual overrides.
4. Click **Save Routing Changes**.

### Organizing Types, Formats & Tags

- **Release Manager → Types:** Manage the canonical Release Types and customize the icon shown for each type.
- **Release Manager → Formats:** Add or edit physical and digital Media Formats (such as **Vinyl LP**, **CD**, **Cassette**, or **Digital Download**) and their icons.
- **Release Manager → Tags:** Organize releases by genre, mood, series, or campaign.
- On **Release Manager → Releases**, use the top filter dropdowns and sortable columns to quickly filter your catalog by Release Type, Media Format, or Release Tag.

### Monitoring Catalog Health from the Dashboard

Open **Release Manager → Dashboard** anytime to review:

- **Released Catalog:** Records with a UPC/EAN, including releases that remain a WordPress draft for editorial reasons.
- **In Preparation:** Catalog records that do not yet have a UPC/EAN.
- **Next Best Action:** One prioritized task with a direct **Open Release** or setup action.
- **Active Work, Upcoming, and Needs Attention:** Continue the release or artist you were working on, see dated work, and resolve missing artwork or links.
- **Artist or Roster:** Managers can switch between all artists and one artist workspace.
- **Recent Work:** Return to recently edited releases without searching the full catalog.
- **Healthy / Completed:** Successful checks are collapsed by default so they do not compete with unfinished work.

### Using the MDS Toolkit

On a Release or Artist editor, click **MDS Toolkit** beside the page title. Catalog, Commerce, Frontstage, and Promotion tools open in one grouped workspace. Select a group in the left navigation, complete the task, and close the Toolkit to return to the same Release or Artist editor.

### Adding Blocks & Displays to Your Pages

In the WordPress Block Editor, click the **+** block inserter and look under the **MDS Release Manager** category to add any of the five catalog blocks to pages, posts, or templates:

1. **Release Meta:** Displays release details such as release year, type, record label, distributor, UPC/EAN, media formats, and tags.
2. **Release Links:** Displays streaming service buttons and a **Buy Now** button (direct link or multi-format modal picker).
3. **Release Player:** Adds a mobile-first audio preview player with optional cover art, release info, progress bar, tracklist, and compact display options.
4. **Artist Discography:** Renders a responsive table of an artist's releases.
5. **Catalog / Discography Explorer:** Displays a full searchable, filterable catalog grid with live search, filters (Artist, Release Type, Year, Tags, Record Label, Media Format), sorting, pagination or **Load More**, and inline audio preview buttons.

When placed on a Release or Artist page, blocks automatically detect the current release or artist. When placed on any other page (such as a homepage or press kit), open the block's right-hand **Settings** panel to pick a specific Release or Artist. If you use the Classic Editor or a widget area, matching shortcodes are also available for every block.

## Settings & Customization

Open **Release Manager → Settings** to configure core behavior. If you install optional companion extensions, their settings tabs appear automatically in this same screen.

### General & Catalog

| Setting | Default | What It Does |
| :--- | :--- | :--- |
| **Redirect Single Release to Primary Buy/Stream Link** | Off | When enabled, visitors opening a release URL can be redirected directly to its Primary Buy Now or streaming link instead of viewing the on-site release page. |
| **Default Catalog Sort Order** | Newest Releases First | Sets the default ordering for release archives and catalog queries (**Newest Releases First**, **Oldest Releases First**, **Alphabetical A → Z**, or **Reverse Alphabetical Z → A**). |
| **Font Awesome Icon Source** | Auto | Controls how streaming and format icons load: **Auto** (uses an active Font Awesome plugin if detected without loading an external CDN), **Load Font Awesome Free via Public CDN (Opt-In)**, **Use Existing Font Awesome Plugin**, **Use Theme-Provided Font Awesome**, or **Do Not Load Font Awesome**. |
| **Wipe All Catalog Data on Plugin Uninstall** | Off | When enabled, permanently deletes all Release and Artist posts and plugin settings when **MDS Release Manager** is deleted. Keep disabled to protect your catalog data. |

Click **Save General Settings** after making changes.

### Fallback Templates & Routing

| Setting | Default | What It Does |
| :--- | :--- | :--- |
| **Enable Core Fallback Single Release Template** | On | Renders a clean cover art, metadata, and player layout on individual Release pages when your theme does not provide a custom release template. |
| **Enable Core Fallback Release Archive Template** | On | Renders a clean catalog grid on your main Releases archive page (`/release/`). |
| **Custom Discography / Archive Page** | Default Release Archive (`/release/`) | Lets you assign any published WordPress page as your primary Releases archive so it inherits that page's URL slug, title, and menu highlighting. |
| **Enable Artist Pretty Permalink Routing** | On | Routes `/artist/{name}/` URLs cleanly to your Artist profile pages and applies artist redirect rules. |

Click **Save Template Settings** after making changes.

### AI & Content Protection

| Setting | Default | What It Does |
| :--- | :--- | :--- |
| **Protect Catalog from AI Training Crawlers** | On | Signals your text-and-data-mining reservation preferences to compliant AI crawlers across your site. |
| **AI Crawler Policy** | Opt Out of AI Training (Recommended) | Declares how AI indexing and training bots should treat your lyrics, liner notes, and artwork (**Opt Out of AI Training**, **Restricted — Commercial Licensing Required**, or **Allow AI Crawlers**). |
| **Machine-Readable Licensing Policy URL (Optional)** | Empty | Optional link to your licensing terms page or policy file (for example, `https://mydomain.com/tdm-policy.json`). |

Click **Save Protection Settings** after making changes.

### Installed Plugins

The **Installed Plugins** tab lists **MDS Release Manager** alongside any active companion extensions, showing each plugin's name, role, version, and active status.

### Appearance & Theme Matching

- **Automatic Theme Color Matching:** **MDS Release Manager** automatically reads your active site colors from WordPress Global Styles (Site Editor), Elementor, Bricks Builder, and popular theme customizers (such as Kadence, Astra, and GeneratePress). If you switch themes or update your site's color palette, baseline colors refresh automatically so catalog pages and blocks stay legible and on-brand.
- **Block Theme Templates:** On WordPress block themes, three ready-to-edit templates (**Release Archive**, **Single Release**, and **Single Artist**) appear under **Appearance → Editor → Templates**, allowing you to customize headers, spacing, and block placement visually.
- **Per-Block Styling:** Each catalog block includes built-in WordPress color, spacing, border, and layout controls in the Block Editor sidebar.

## Troubleshooting & FAQ

### Common Issues & Fixes

**Release or Artist pages return a "404 Not Found" error**  
WordPress permalinks may need to be refreshed—especially right after activation or after selecting a new **Custom Discography / Archive Page**. Go to **Settings → Permalinks** in WordPress Admin and click **Save Changes** without changing anything.

**Streaming or Media Format icons are missing or appear as blank squares**  
Open **Release Manager → Settings → General & Catalog** and check **Font Awesome Icon Source**. In **Auto** mode, the plugin avoids loading external CDN assets if no Font Awesome plugin is installed. Either install/activate a Font Awesome plugin or switch **Font Awesome Icon Source** to **Load Font Awesome Free via Public CDN (Opt-In)** and save.

**Updates to a Release or Artist are not showing on the live site**  
**MDS Release Manager** automatically clears caches for major WordPress caching plugins whenever you save a Release or Artist. If your hosting provider uses an external CDN or server-level full-page cache, purge that cache manually from your host dashboard.

**An Artist homepage redirect is not redirecting visitors**  
Open the artist under **Release Manager → Artists** and check **Official Homepage URL** on the **Profile & Contact** tab. Make sure the URL begins with `https://` and does not point back to the artist's own WordPress page—self-redirects are ignored automatically to prevent infinite redirect loops.

**I cannot create or edit Releases or Artists on a Multisite sub-site**  
On a WordPress Multisite network, catalog entries are managed exclusively on the **Hub** site and synced automatically to **Spoke** sites as read-only copies. Switch to your Hub site to add or edit Releases and Artists.

### Frequently Asked Questions

**Do I need a page builder or paid add-ons to use MDS Release Manager?**  
No. **MDS Release Manager** is completely free and standalone. It works with modern Block Themes, Classic Themes, and popular page builders out of the box. Optional companion extensions integrate seamlessly into the same Dashboard, Settings screen, and editors when active.

**Can I use a custom URL like `/music/` or `/discography/` instead of `/release/`?**  
Yes. Create and publish a normal WordPress page with your preferred title and URL slug, then select it under **Release Manager → Settings → Fallback Templates & Routing → Custom Discography / Archive Page** and click **Save Template Settings**.

**Does MDS Release Manager work with SEO plugins like Yoast SEO or Rank Math?**  
Yes. The plugin automatically publishes music structured data for Releases and Artists and detects Yoast SEO and Rank Math to avoid duplicate schema output.

**How does the Release Player handle audio previews?**  
The **Release Player** loads audio previews on demand so your pages stay fast. If you upload or link a **Local Audio Preview (.mp3 / .m4a)** on a release, the player uses it directly; otherwise it falls back to available streaming preview sources.

### Deactivating & Uninstalling

- **Deactivating the plugin:** Temporarily hides the **Release Manager** admin menu and public Release/Artist pages, while keeping all of your Releases, Artists, artwork, and settings safely stored in WordPress. Reactivating restores everything immediately.
- **Deleting (Uninstalling) the plugin:**
  - **Default behavior (Wipe disabled):** Removes plugin settings and temporary cached data, while **keeping** all of your Release and Artist posts in the database so you never lose your catalog accidentally.
  - **Full wipe behavior:** If you enable **Wipe All Catalog Data on Plugin Uninstall** under **Release Manager → Settings → General & Catalog** before deleting the plugin, WordPress permanently removes all plugin settings as well as every Release and Artist post (including trashed items). On WordPress Multisite, this full wipe applies across all sites in the network when enabled by a Network Administrator.
