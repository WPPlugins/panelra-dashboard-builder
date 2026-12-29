=== Panelra – Custom Admin Dashboard Builder ===
Contributors: davelabs
Tags: custom dashboard, custom admin, custom menu, admin menu editor, custom wordpress admin
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.2.7
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Transform the WordPress dashboard into a modern visual workspace with ready-to-use dashboard templates, admin customization, and onboarding layouts.

== Description ==

**Panelra transforms the default WordPress dashboard into a modern visual workspace.**

Instead of forcing users into the classic cluttered WordPress admin experience, Panelra lets you build — or instantly apply — beautiful custom dashboard templates designed for clients, teams, agencies, and businesses.

🎥 Watch the full Panelra tutorial:

https://www.youtube.com/watch?v=O-Xx98nyBu4

---

## New in Panelra 2.2 — Optional Folderra Content Analytics

Add **Top Pages** and **Top Posts** blocks to your custom Panelra dashboard to see the most viewed content on your site.

- Filter each block independently by today, the last 7 or 30 days, the last year, or all time.
- Open individual pages and posts directly from the dashboard.
- Data is collected by the separate, free Folderra plugin; no Google account is needed.
- Folderra is optional: Panelra works normally without it, and existing blocks remain saved if it is deactivated.
- When Folderra is unavailable, configured blocks are hidden on the dashboard without being deleted; the Dashboard Builder shows a contextual warning and an optional setup link for authorized administrators.

The figures represent Folderra's local view counts and may differ from Google Analytics statistics.

---

## New in Panelra 2.0 — Dashboard Templates

Panelra now includes ready-to-use dashboard templates with live previews and one-click activation.

Choose the experience you want:

### Tutorial Dashboard
Perfect for onboarding clients, courses, internal documentation, training videos, or guided experiences.

### Statistics Dashboard
Display analytics, quick stats, reports, business KPIs, progress blocks, and operational overviews.

### Welcome Dashboard
Create a modern branded WordPress welcome experience with quick actions, help sections, resources, and links.

### From Scratch
Start from a completely empty dashboard and build your own experience visually.

All templates are:
- Fully editable
- Drag & drop compatible
- Role-aware
- Designed to feel modern and clean
- Optimized for a professional admin experience

---

## Visual Dashboard Builder

Build fully custom dashboards visually.

- Sections and responsive grids
- Headings, buttons, text, images, videos
- Statistics cards
- Video tutorial blocks
- Quick action cards
- Internal/external links
- Role visibility controls
- Hero banners
- Custom support/help sections

Turn WordPress into a true operational workspace.

---

## First Activation Experience

Panelra automatically activates the Custom Dashboard Builder on first install and immediately shows template choices directly inside the dashboard.

Users can:
- Select a dashboard template instantly
- Preview layouts visually
- Return to the classic WordPress dashboard anytime

Even when using the classic dashboard, Panelra continues suggesting visual dashboard templates through a dedicated onboarding widget.

---

## Clean & Simplify WordPress

Remove distractions and create a cleaner admin experience:

- Hide admin notices
- Remove default dashboard widgets
- Hide Screen Options and Help tabs
- Reduce visual clutter
- Create focused workspaces for clients

---

## Customize the WordPress Admin

Make WordPress feel like your own platform:

- Modern dashboard layouts
- Admin color customization
- Typography controls
- Layout spacing controls
- Modern sidebar presets

---

## Perfect For

- Freelancers
- Agencies
- Client websites
- Membership platforms
- Internal company dashboards
- Online courses
- White label projects
- Teams and operators

---

## Free vs Pro

The free version gives you everything you need to:
- Build custom dashboards
- Use dashboard templates
- Customize the admin UI
- Simplify WordPress for clients

**Panelra Pro (coming soon)** will unlock:
- Advanced dashboard blocks
- White label mode
- Advanced role logic
- Export/import systems
- Team onboarding flows
- Advanced admin automation

---

## How it works

1. Install and activate Panelra
2. Choose one of the dashboard templates
3. Customize your layout visually
4. Save your dashboard
5. Transform your WordPress admin experience

---

## Developer Friendly

- Clean architecture
- Extendable block system
- WordPress native integration
- Lightweight and optimized

---

## Notes

- Works with most themes and plugins
- Designed to be lightweight and fast
- Does not permanently modify WordPress core behavior

---

## Feedback

We’re actively improving Panelra.

If you like it:
⭐ Leave a review
💬 Share feedback
🚀 Suggest features

== Installation ==

1. Upload the plugin to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' screen
3. Go to **Panelra** in the admin menu
4. Choose a dashboard template or start from scratch

== Frequently Asked Questions ==

= Can I use this for client websites? =
Yes. Panelra is perfect for simplifying the admin experience for clients.

= Does it affect frontend users? =
No. It only modifies the WordPress admin area.

= Can I hide dashboard widgets? =
Yes. You can completely replace the default WordPress dashboard.

= Can I create different dashboards for different roles? =
Yes. You can control visibility by user role.

= Is coding required? =
No. Everything is visual.

== Screenshots ==

1. Custom dashboard builder interface
2. Clean dashboard with custom layout
3. Admin UI customization panel
4. Menu and role management
5. Maintenance mode settings
6. Dashboard template selection screen
7. Tutorial Dashboard template
8. Statistics Dashboard template
9. Welcome Dashboard template
10. From Scratch dashboard builder


== Changelog ==

= 2.2.7 =
* Reduced unnecessary media library, color picker and tab-specific JavaScript loading on standard Free settings tabs.
* Deferred Dashboard Builder configuration and content choices to the builder tab, retaining existing asset loading for Pro and settings extensions.
* Preserved shared admin styles and existing dashboard behavior.

= 2.2.6 =
* Removed the unused Domain Path header to resolve a Plugin Check warning for a nonexistent translation directory.

= 2.2.5 =
* Redesigned the default maintenance page with a responsive, locally bundled SVG background and subtle optional CSS animation.
* Added a maintenance page preview without enabling maintenance mode, including unsaved Free design settings when JavaScript is available.
* Added optional Panelra branding, disabled by default, and support for reduced-motion preferences.
* Fixed a duplicate maintenance settings extension hook and included the new settings in Import / Export.
* Updated the WordPress compatibility target to 7.2.

= 2.2.4 =
* Replaced the empty Google Site Kit statistics area with a clear message when data is unavailable to non-admin users.
* Added first-access setup guidance for Site Kit viewers in the Dashboard Builder block settings.

= 2.2.3 =
* Restored clear navigation back to the content list in the WordPress block editor.
* Added a Panelra-styled return control for pages, posts, and custom post types, preserving native editor navigation when available.


= 2.2.2 =
* Fixed the collapsed admin menu retaining its expanded width and leaving unused sidebar space.
* Restored compact-menu submenus and kept Gutenberg aligned when the sidebar is folded.

= 2.2.1 =
* Fixed an overlap between the custom admin sidebar and the Gutenberg page/post editor when using a non-default menu width.
* Preserved the native fullscreen and mobile editor layouts.

= 2.2.0 =
* Added optional Top Pages and Top Posts blocks powered by Folderra content view analytics.
* Added independent time filters and direct links to viewed content.
* Added contextual Folderra setup guidance when the plugin is unavailable, without requiring it for Panelra.

= 2.1.2 =
* Improved security checks and input validation in Import / Export and review actions.
* Removed a remotely loaded image from the Site Kit dashboard widget.
* Improved translation comments, admin file protection, and WordPress coding standards compliance.

= 2.1.1 =
* Improved Menu customization with search, filtering, clearer guidance, and easier restoration of default labels.
* Refined Menu settings layout, responsive controls, and saving on long lists.
* Added optional review requests and feedback links with user-controlled reminders.


= 2.1.0 =
* Added JSON template export for the Dashboard Builder or complete Panelra configuration.
* Added Smart Template Import with preview, selective replacement, and one-step restore backup.
* Adapted safe internal links to the destination site and flagged external, media, and site-specific references for configuration.
* Improved imported action/link handling to prevent unconfigured buttons from navigating to invalid destinations.
* Excluded credentials, Google Site Kit authentication, logs, and per-user preferences from template exports.


= 2.0.6 =
* Separated Search Console performance and Analytics visitor data in the Site Kit dashboard block.
* Added Search Console CTR, average position, and daily clicks trend.
* Added Analytics sessions and a tracking limitations note.
* Preserved the 2.0.5 Search Console data request and totals processing.

= 2.0.5 =
* Added a native Google Site Kit dashboard block for All Visitors and Search Traffic statistics over the last 28 days.
* Uses Site Kit data access and permissions without modifying Google Site Kit.


= 2.0.4 =
* Updated WordPress compatibility: tested up to WordPress 7.1.
* No functional changes.


= 2.0.3 =
* Fixed: Admin bar hiding by user role now also works correctly inside the WordPress admin area.

= 2.0.2 =
* Fixed the Tutorials tab YouTube button so it always keeps the official red YouTube style with white text and icon.
* Protected the YouTube tutorial CTA from Panelra appearance/theme color overrides.

= 2.0.1 =
* Fixed an issue where "[object Object]" could appear next to the Save Layout button during dashboard save operations.
* Improved Dashboard Builder save feedback UI consistency.
* Tested up to WordPress 7.0.

= 2.0.0 =
* Added a completely redesigned Dashboard Templates system.
* Added four ready-to-use dashboard templates:
  * Tutorial Dashboard
  * Statistics Dashboard
  * Welcome Dashboard
  * From Scratch
* Added visual template previews inside Dashboard Builder and WordPress Dashboard onboarding.
* Added first-run onboarding experience with instant template selection.
* Automatically enables the Custom Dashboard Builder on first activation.
* Added classic WordPress dashboard fallback with persistent Panelra template CTA widget.
* Added editable hero banners, tutorial sections, statistics layouts, support blocks, and quick action grids.
* Added modern full-width dashboard shell with improved spacing and visual hierarchy.
* Added embedded video tutorial cards with popup playback support.
* Added configurable “View all videos” links and editable tutorial metadata.
* Improved dashboard responsiveness and premium template rendering.
* Improved visual consistency across all bundled templates.
* Improved onboarding flow for non-technical users and client websites.

= 1.0.9 =
* Improved default admin appearance on first activation with Roboto, 15px font size, 220px menu width, and a modern sidebar color.
* Improved WordPress default color handling so native admin colors, links, and buttons are no longer overwritten unexpectedly.
* Improved link and button contrast handling when using Panelra appearance presets.

= 1.0.8 =
* Improved the empty custom dashboard state with a clearer onboarding message and a direct button to the Dashboard Builder.

= 1.0.7 =
* Improved Dashboard Builder onboarding by enabling all dashboard cleanup options the first time the custom dashboard is activated.
* Ensures users see an immediate visual change after enabling the custom dashboard.

= 1.0.5 =
* Added a new Hide Dashboard Title option in Dashboard Builder.
* Improved custom dashboard personalization for cleaner admin experiences.

= 1.0.4 =
* Added a new Tutorials tab inside the plugin admin with the official Panelra video tutorial.
* Updated plugin documentation and tutorial references.

= 1.0.3 =
* Fixed video tutorial link

= 1.0.2 =
* Added video tutorial to documentation

= 1.0.1 =
* Fixed screenshot filenames and display issues

= 1.0.0 =
* Initial release