# Changelog

## 1.0.0 — 2026-11-07
First public release (generalised from the Perepat Slaid 1.0.1 site build).
- Slide manager: three layouts (text + side poster, background photo, full banner with phone image), badge, text, two buttons, link sanitising
- Scheduling (start/stop), draft to hide, staff-only front-page preview, drag-to-reorder list, live order overview
- Stand-alone `[slaid_masjid]` slider for any theme: vanilla JS fade carousel with autoplay, dots, arrows, swipe, pause, keyboard, reduced-motion and screen-reader handling; colour settings
- Picks up registration slides from Borang Program Masjid via `masjid_hero_slides`; theme integration via `perepat_hero_*` filters / `masjid-hero-slides` theme support
- Font Awesome auto/CDN/off, uninstall data removal option, built-in GitHub Releases updater; refuses to activate alongside the old site-specific build
