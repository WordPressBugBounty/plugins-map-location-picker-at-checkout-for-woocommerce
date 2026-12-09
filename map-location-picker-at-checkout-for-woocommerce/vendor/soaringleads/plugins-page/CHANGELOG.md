# Changelog

## 1.1.1 (2026-12-08)

- "Install free" opens the plugin in WordPress's "Add Plugins" search instead of installing it right away.
- Kikote's WordPress.org slug was wrong in the plugin list, so its "Install free" button pointed at a plugin that doesn't exist.

## 1.1.0 (2026-12-08)

- `Page::renderCards()` outputs only the plugin cards, so a plugin can show them on its own screens. It can leave out plugins by key (e.g. the plugin itself).

## 1.0.0 (2026-12-08)

- The "SoaringLeads" menu and plugins page, moved out of the plugins into one package: a card per plugin (Kikote, Chwazi, Printus, Noukontan) with its banner, whether it's on the site, its free and PRO features or add-ons, and buttons to install, activate, upgrade or open its settings.
- Banners for each plugin, with right-to-left versions used on RTL sites.
