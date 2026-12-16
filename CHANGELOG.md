# Release Notes for Simple Language Redirector

## 2.2.0 - Unreleased

### Added
- The redirect can remember the language a visitor picks in the site's language switcher, and use it before their browser language. The choice goes in a `site_language` cookie. Turn on "Add the script to the site" in the settings and the plugin saves it, or leave it off and save it from your own JavaScript. Add the cookie to your cookie policy. Without that cookie, visitors are sent to the same URLs as before.
- The settings page explains how to set this up, and warns about the settings that `config/language-redirect.php` overrides.

## 2.1.0 - 2026-12-11

### Changed
- The redirect from the root is now a 302, not a 301. The target depends on the visitor's browser language, and browsers keep a 301 forever, so a visitor stayed on the first language they were sent to, even after changing their browser language.
- The redirect now sends `Vary: Accept-Language` and `Cache-Control: private, no-store`, so no browser or shared cache sends one visitor's language to another.
- The plugin now detects the browser language with Craft's own `Request::getPreferredLanguage()`. It no longer needs `koenster/php-language-detection`, which is abandoned and has had no release since 2016. Most visitors are sent to the same URLs as before. One case changes: a browser that only sends a regional locale, such as `en-US`, now matches a configured `en`. Before, it fell back to the default language.
- Release notes. Craft now shows what changed in each version on the Updates screen, before you update.

### Fixed
- The redirect kept the visitor on the right language but dropped the query string, so campaign parameters such as `utm_source` or `gclid` on a link to the root never reached analytics. They now go along with the redirect.

## 2.0.0 - 2025-12-29

### Fixed
- Console commands no longer try to redirect.

## 1.0.4 - 2025-12-18

### Fixed
- Console commands no longer try to redirect (Craft 4).

## 1.1.0 - 2025-12-11

### Added
- Settings in the control panel: the default language and the list of locale URLs.

### Changed
- Requires Craft CMS 5.

### Fixed
- Craft no longer crashes when `REQUEST_URI` is not set.

## 1.0.3 - 2022-11-24

### Added
- Redirects visitors on the root URL to the URL for their browser language.
