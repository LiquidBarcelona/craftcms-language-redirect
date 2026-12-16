<?php
namespace liquidbcn\languageredirect;

use Craft;
use craft\base\Model;
use craft\base\Plugin;
use craft\events\TemplateEvent;
use craft\helpers\Json;
use craft\web\View;
use liquidbcn\languageredirect\models\Settings;
use yii\base\Event;

class LanguageRedirector extends Plugin
{
    private const NO_MATCH = '__no-match__';
    private const COOKIE_NAME = 'site_language';
    private const COOKIE_DURATION = 60 * 60 * 24 * 182; // 6 months

    public bool $hasCpSettings = true;

    public function init(): void
    {
        parent::init();

        if (!Craft::$app->getRequest()->getIsConsoleRequest()) {
            $this->redirect();
            $this->registerSwitcherScript();
        }
    }

    protected function redirect(): void
    {
        $request = Craft::$app->getRequest();
        $method = $request->getMethod();

        if ($method !== 'GET' && $method !== 'HEAD') {
            return;
        }

        $requestUrl = $request->getUrl();
        $url = parse_url($requestUrl);

        if (!empty($url['path']) && $url['path'] !== '/') {
            return;
        }

        $settings = $this->getSettings();
        $urls = $settings->getUrlsAsAssociativeArray();

        if (empty($urls)) {
            return;
        }

        $language = $this->chosenLanguage($urls);

        if ($language === null) {
            // Yii walks the Accept-Language preferences in order of quality and
            // matches each against the configured locales, "en" and "en-US" both
            // ways. When nothing matches it returns the first locale it was given,
            // so a value that never matches goes first to tell that case apart.
            $language = $request->getPreferredLanguage(array_merge([self::NO_MATCH], array_keys($urls)));

            if ($language === self::NO_MATCH) {
                $language = $settings->defaultLanguage;
            }
        }

        if (!isset($urls[$language])) {
            return;
        }

        $target = $urls[$language];

        // Keep the query string, or campaign parameters (utm_*, gclid…) on a
        // link to the root are lost before analytics can read them.
        $query = $request->getQueryStringWithoutPath();
        if ($query !== '') {
            $target .= (str_contains($target, '?') ? '&' : '?') . $query;
        }

        // 302, not 301: the target depends on each visitor. Browsers keep a
        // 301 indefinitely, which pins a visitor to the first language they
        // were sent to, and a shared cache would hand that language to others.
        $response = Craft::$app->getResponse();
        $response->redirect($target, 302);
        $response->getHeaders()
            ->add('Vary', 'Accept-Language, Cookie')
            ->set('Cache-Control', 'private, no-store');
        $response->send();
        Craft::$app->end();
    }

    /**
     * Language the visitor picked in the language switcher. The cookie is read
     * even when the plugin does not add its script, so a site can write it from
     * its own JavaScript.
     */
    private function chosenLanguage(array $urls): ?string
    {
        // Not $request->getCookies(): Yii drops cookies it did not sign itself
        $language = $_COOKIE[self::COOKIE_NAME] ?? null;

        return is_string($language) && isset($urls[$language]) ? $language : null;
    }

    /**
     * Saves the language in the cookie when the visitor clicks the switcher.
     * Only on a click: a cookie set without the visitor choosing anything
     * would need their consent.
     */
    private function registerSwitcherScript(): void
    {
        $settings = $this->getSettings();

        if (!$settings->addSwitcherScript || !Craft::$app->getRequest()->getIsSiteRequest()) {
            return;
        }

        $selector = Json::htmlEncode($settings->switcherSelector);
        $locales = Json::htmlEncode(array_map('strval', array_keys($settings->getUrlsAsAssociativeArray())));
        $name = self::COOKIE_NAME;
        $duration = self::COOKIE_DURATION;

        // Capture phase, so a switcher that stops the click does not hide it
        $js = <<<JS
document.addEventListener('click', (event) => {
    const link = event.target.closest($selector);
    const locale = link && link.getAttribute('hreflang');
    if ($locales.includes(locale)) {
        document.cookie = '$name=' + locale + '; max-age=$duration; path=/; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
    }
}, true);
JS;

        Event::on(View::class, View::EVENT_BEFORE_RENDER_PAGE_TEMPLATE, function(TemplateEvent $event) use ($js) {
            if ($event->templateMode === View::TEMPLATE_MODE_SITE) {
                $event->sender->registerJs($js, View::POS_END);
            }
        });
    }

    protected function createSettingsModel(): ?Model
    {
        return new Settings();
    }

    protected function settingsHtml(): ?string
    {
        return Craft::$app->getView()->renderTemplate(
            'language-redirect/settings',
            [
                'settings' => $this->getSettings(),
                'overrides' => array_keys((array)Craft::$app->getConfig()->getConfigFromFile($this->handle)),
                'cookieName' => self::COOKIE_NAME,
            ]
        );
    }
}