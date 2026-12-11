<?php
namespace liquidbcn\languageredirect;

use Craft;
use craft\base\Model;
use craft\base\Plugin;
use liquidbcn\languageredirect\models\Settings;

class LanguageRedirector extends Plugin
{
    private const NO_MATCH = '__no-match__';

    public bool $hasCpSettings = true;

    public function init(): void
    {
        parent::init();

        if (!Craft::$app->getRequest()->getIsConsoleRequest()) {
            $this->redirect();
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

        // Yii walks the Accept-Language preferences in order of quality and
        // matches each against the configured locales, "en" and "en-US" both
        // ways. When nothing matches it returns the first locale it was given,
        // so a value that never matches goes first to tell that case apart.
        $language = $request->getPreferredLanguage(array_merge([self::NO_MATCH], array_keys($urls)));

        if ($language === self::NO_MATCH) {
            $language = $settings->defaultLanguage;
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

        // 302, not 301: the target depends on Accept-Language. Browsers keep a
        // 301 indefinitely, which pins a visitor to the first language they
        // were sent to, and a shared cache would hand that language to others.
        $response = Craft::$app->getResponse();
        $response->redirect($target, 302);
        $response->getHeaders()
            ->add('Vary', 'Accept-Language')
            ->set('Cache-Control', 'private, no-store');
        $response->send();
        Craft::$app->end();
    }

    protected function createSettingsModel(): ?Model
    {
        return new Settings();
    }

    protected function settingsHtml(): ?string
    {
        return Craft::$app->getView()->renderTemplate(
            'language-redirect/settings',
            ['settings' => $this->getSettings()]
        );
    }
}