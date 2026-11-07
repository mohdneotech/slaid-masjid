# Changelog

## 1.1.0 — 2026-11-07
- **Slaid Aluan**: editable welcome slide (Jawi line, two badges with icons, heading, text, up to 4 buttons with icon and style, photo with site-logo badge and caption), staff preview, reset to default. Opt-in: shown only after it has been saved, so updating never changes an existing site. In theme mode (Perepat theme) the theme's own welcome slide is used until then.
- **Full sequence**: Susunan & Tetapan is now one drag-and-drop list of every slide — Aluan, own slides (including draft / scheduled / expired) and Borang Program Masjid registration slides. Hidden slides keep their place. Reordering in *Semua Slaid* keeps the full sequence in step.
- Slides are keyed (`aluan`, `slaid:ID`, `borang:ID`) in `masjid_hero_slides` / `perepat_hero_slides`; unkeyed slides from other plugins are kept after ours. Needs Borang Program Masjid 1.2.1+ to place form slides individually.
- Button links: only http(s), `tel:`, `mailto:`, site paths and `#anchors` (`javascript:` / `data:` dropped).
- Full-width slider on block themes no longer overflows sideways (WordPress forces `margin: auto !important` on constrained-layout children).
- Uninstall also removes the Aluan content.

## 1.0.0 — 2026-11-07
First public release (generalised from the Perepat Slaid 1.0.1 site build).
- Slide manager: three layouts (text + side poster, background photo, full banner with phone image), badge, text, two buttons, link sanitising
- Scheduling (start/stop), draft to hide, staff-only front-page preview, drag-to-reorder list, live order overview
- Stand-alone `[slaid_masjid]` slider for any theme: vanilla JS fade carousel with autoplay, dots, arrows, swipe, pause, keyboard, reduced-motion and screen-reader handling; colour settings
- Picks up registration slides from Borang Program Masjid via `masjid_hero_slides`; theme integration via `perepat_hero_*` filters / `masjid-hero-slides` theme support
- Font Awesome auto/CDN/off, uninstall data removal option, built-in GitHub Releases updater; refuses to activate alongside the old site-specific build
