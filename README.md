# Language Redirect for Craft CMS

Redirects users to localized URLs based on browser language preferences. When a user visits your site's root path (`/`), the plugin detects their browser language and redirects them to the appropriate localized URL.

## Requirements

- Craft CMS 5.0.0 or later
- PHP 8.2 or later

## Installation

```bash
composer require liquidbcn/craftcms-language-redirect
```

Then go to Settings → Plugins and click "Install".

## Configuration

### Option 1: Control Panel (recommended)

Go to Settings → Plugins → Language Redirect and configure:

- **Default Language**: Fallback locale if browser language isn't in your URL list (e.g., `en-GB`)
- **Language URLs**: Map locale codes to your site URLs

### Option 2: Config file

Create `config/language-redirect.php`:

```php
<?php

return [
    'defaultLanguage' => 'en-GB',
    'urls' => [
        'ca'    => '/ca/',
        'ca-ES' => '/ca/',
        'es'    => '/es/',
        'es-ES' => '/es/',
        'en-GB' => '/en/',
        'en-US' => '/en/',
        'en'    => '/en/',
    ],
];
```

Config file settings take precedence over Control Panel settings.

## Remember the visitor's choice

By default the redirect only looks at the browser language. A visitor with a Spanish browser who switches to Catalan goes back to Spanish the next time they open the root.

To avoid that, the choice can be saved in a `site_language` cookie. When the cookie is there, the plugin uses its language before the browser's.

1. Save the cookie when the visitor clicks your language switcher. Choose one:

   **With the plugin.** Turn on **Add the script to the site** in the plugin settings. If your switcher is not made of `a[hreflang]` links, change **Switcher links** too. In the config file:

   ```php
   'addSwitcherScript' => true,
   'switcherSelector' => '.language-switcher a', // 'a[hreflang]' by default
   ```

   **With your own JavaScript.** Leave the script off. The plugin adds nothing to your pages, and still reads the cookie. Use this if your switcher is a `<select>`, or if your Content Security Policy blocks inline scripts:

   ```js
   document.querySelectorAll('.language-switcher a[hreflang]').forEach(link => {
       link.addEventListener('click', () => {
           const secure = location.protocol === 'https:' ? '; Secure' : '';
           document.cookie = `site_language=${link.hreflang}; max-age=${60 * 60 * 24 * 182}; path=/; SameSite=Lax${secure}`;
       });
   });
   ```

   Both need an `hreflang` attribute on the links (`<a href="/es/" hreflang="es">`), and its value must be one of the locales in your URL list. Any other value is ignored.

2. Add the cookie to your cookie policy: `site_language`, first party, 6 months, remembers the language the visitor chose. If the site uses a consent manager (Cookiebot, Complianz…), classify it there too.

The cookie is written only when the visitor clicks the switcher, not when a page loads. Keep it that way in your own code: a cookie that stores an explicit choice is generally exempt from consent in the EU, and one that stores a detected language may not be. Check it with whoever handles privacy for the site.

The cookie belongs to one domain, so this does not work when each language has its own domain.

## How it works

1. User visits your site root (`/`)
2. If there is a `site_language` cookie, the plugin uses its language (see above). Otherwise it reads the `Accept-Language` header from the browser
3. Matches it against your configured locales, in the browser's order of preference. `en` matches `en-US` and the other way round. If nothing matches, it uses the default language.
4. Performs a 302 redirect to the corresponding URL, keeping the query string (`/?utm_source=newsletter` goes to `/en/?utm_source=newsletter`)

The plugin only triggers on GET and HEAD requests to the root path.

The redirect is a 302 with `Vary: Accept-Language, Cookie` and `Cache-Control: private, no-store`, because its target depends on each visitor. Browsers keep a 301 forever, and a cached redirect would send one visitor's language to the next.

If your site strips trailing slashes (or adds them), write the URLs the way your server serves them, to save visitors an extra redirect.

## License

MIT

---

Developed by [Liquid Studio](https://liquidbcn.com)