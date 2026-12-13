<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\Flash;
use App\Models\ThemeString;
use App\Site\Theme;

/** Внешний вид -> Переводы (просмотр всем, правка — admin и superadmin): строки интерфейса активной темы сайта на казахском и русском. */
final class TranslationsController extends BaseController
{
    public function index(array $params = []): string
    {
        $q = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '';
        return $this->render($q, 200, [], null, []);
    }

    public function save(array $params = []): string
    {
        $user = $this->currentUser();
        $key = self::post('key');
        $q = self::post('q');
        $values = [];
        foreach (ThemeString::LANGS as $l) {
            $values[$l] = self::post('v_' . $l);
        }
        $errors = ThemeString::save($key, $values);
        if ($errors) {
            return $this->render($q, 422, $errors, $key, $values);
        }
        Audit::log((int)$user['id'], 'translations.save', 'theme_strings', null);
        Flash::set('success', 'translations.flash.saved');
        redirect($this->back($q, $key));
    }

    public function reset(array $params = []): string
    {
        $user = $this->currentUser();
        $key = self::post('key');
        ThemeString::reset($key);
        Audit::log((int)$user['id'], 'translations.reset', 'theme_strings', null);
        Flash::set('success', 'translations.flash.reset');
        redirect($this->back(self::post('q'), $key));
    }

    private function back(string $q, string $key): string
    {
        return admin_url('/translations') . ($q !== '' ? '?q=' . rawurlencode(mb_substr($q, 0, 100)) : '') . '#k-' . preg_replace('/[^A-Za-z0-9_.-]/', '', $key);
    }

    private function render(string $q, int $status, array $errors, ?string $errKey, array $old): string
    {
        $theme = Theme::name();
        return $this->page('translations/index', t('translations.title'), [
            $this->home(), ['label' => t('menus.group'), 'url' => null], ['label' => t('translations.title'), 'url' => null],
        ], [
            'rows' => ThemeString::rows($theme, $q), 'q' => $q, 'langs' => ThemeString::LANGS, 'themeName' => (string)(Theme::meta($theme)['name'] ?? $theme),
            'errors' => $errors, 'errKey' => $errKey, 'old' => $old,
        ], $status);
    }
}
