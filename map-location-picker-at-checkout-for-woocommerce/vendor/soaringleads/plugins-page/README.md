# SoaringLeads plugins page

The shared "SoaringLeads" admin menu (`sl-plugins-menu`) and its landing page, used by the SoaringLeads WordPress plugins: Kikote, Chwazi, Printus and Noukontan. The page shows a card per plugin with its banner, whether it's installed and active, its free and PRO features or add-ons, and the next step: install it (WordPress's own installer), activate it, upgrade to PRO (Freemius) or open its settings.

Plugin details, banners and the page design live here only. Change them here, push to `main`, then update the package in each plugin.

## Using it in a plugin

The repository is on GitHub, so add it as a VCS repository and require it:

```json
{
  "repositories": [
    { "type": "vcs", "url": "https://github.com/SoaringLeads/soaringleads-plugins-page.git" }
  ],
  "require": {
    "soaringleads/plugins-page": "dev-main"
  }
}
```

Composer's autoloader loads `bootstrap.php`, which is all the plugin needs: the menu and page set themselves up. The plugin keeps only its own submenu page, added under the slug `sl-plugins-menu` (`SoaringLeads\PluginsPage\Menu::SLUG`) on `admin_menu` at priority 10 or later.

- Remove the plugin's own top-level "SoaringLeads" menu code and its old page and banners.
- Don't prefix this package with Strauss or similar (it's not in any plugin's Strauss `packages` list today; keep it that way). The version check below needs the real class names.
- The banners are in `assets/banners/`, so `vendor/soaringleads/plugins-page/assets/` must stay in the plugin's release zip. Check `.distignore` doesn't drop it.
- To show the plugin cards on another screen: `( new \SoaringLeads\PluginsPage\Page() )->renderCards( array( 'kikote' ) )` (the keys to leave out; the styles come with it).
- To show a banner on another screen: `\SoaringLeads\PluginsPage\Banners::url( 'printus' )` (empty string when there's none; RTL sites get the `-rtl` file). The classes are only loaded in wp-admin, after `plugins_loaded`.

## Several plugins, several copies

Every plugin ships its own copy, so a site can have several at different versions. Each copy's `bootstrap.php` only registers its version and folder. On `plugins_loaded` (priority 0) the newest copy's classes are loaded and the rest are ignored, the same approach as WooCommerce's Action Scheduler. The page therefore always comes from the newest copy on the site, whichever plugin brought it.

The menu is added on `admin_menu` at priority 9. Plugin releases from before this package add the same menu themselves at priority 10 when it doesn't exist, so once any plugin on a site ships the package, the menu and page come from here.

The two functions in `bootstrap.php` are defined by whichever copy loads first, so they must not change between releases.

## Releasing

The plugins install the `main` branch (`dev-main`); there are no release tags.

1. Bump the version on the last line of `bootstrap.php` with every change and add a `CHANGELOG.md` entry. Tags aren't used, but this number is how a site picks the newest copy among its plugins, so a change without a bump may lose to an older copy.
2. Commit and push to `main`.
3. In each plugin, run `composer update soaringleads/plugins-page` (it pins the newest `main` commit in `composer.lock`) and test the page.

## Adding or changing a plugin

- Details (tagline, features, links, settings page, Freemius function) are in `src/Plugins.php`.
- Banners are `assets/banners/<key>.png` and `<key>-rtl.png`, 772x250, copied from the plugin's `.wordpress-org/banner-772x250.png` and `banner-772x250-rtl.png`.

## Translations

The strings use the text domain `soaringleads-plugins-page`, which translate.wordpress.org doesn't handle, so translations ship in `languages/` as `soaringleads-plugins-page-<locale>.mo`. Regenerate the template after changing strings:

```bash
wp i18n make-pot . languages/soaringleads-plugins-page.pot --domain=soaringleads-plugins-page --exclude=vendor
```

## Licence

GPL-2.0-or-later, like the plugins that use it.
