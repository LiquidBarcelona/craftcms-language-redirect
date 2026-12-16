# Release Notes for Simple Language Redirector

## 2.2.0 - Unreleased

### Added
- The redirect can remember the language a visitor picks in the site's language switcher, and use it before their browser language. It is off by default, so nothing changes when you update. To use it, turn on the new "Remember the chosen language" setting (`rememberChoice` in the config file), make your switcher save the `site_language` cookie and add that cookie to your cookie policy. The README explains each step.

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
