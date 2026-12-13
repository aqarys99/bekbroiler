<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\Flash;
use App\Models\HomePage;
use App\Models\Media;

/** Главная страница сайта: блоки (порядок, показ) и настройка блоков. Только владелец. */
final class HomeController extends BaseController
{
    private function base(): string
    {
        return admin_url('/home');
    }

    private function crumbs(?string $last = null): array
    {
        $c = [$this->home(), ['label' => t('home.title'), 'url' => $last === null ? null : $this->base()]];
        if ($last !== null) {
            $c[] = ['label' => $last, 'url' => null];
        }
        return $c;
    }

    private function audit(string $action): void
    {
        Audit::log((int)$this->currentUser()['id'], $action, 'home', null);
    }

    // ------------------------------------------------------------------ список блоков

    public function index(array $params = []): string
    {
        return $this->page('home/index', t('home.title'), $this->crumbs(), ['blocks' => HomePage::blocks(), 'base' => $this->base()]);
    }

    public function toggle(array $params): string
    {
        $key = (string)($params['key'] ?? '');
        $on = !empty($_POST['is_enabled']);
        if (!HomePage::setEnabled($key, $on)) {
            abort(404);
        }
        $this->audit($on ? 'home.show' : 'home.hide');
        Flash::set('success', $on ? 'home.flash.shown' : 'home.flash.hidden');
        redirect($this->base());
    }

    public function move(array $params): string
    {
        $key = (string)($params['key'] ?? '');
        if (!isset(HomePage::BLOCKS[$key])) {
            abort(404);
        }
        if (HomePage::move($key, self::post('dir') === 'up' ? -1 : 1)) {
            $this->audit('home.move');
            Flash::set('success', 'home.flash.moved');
        }
        redirect($this->base());
    }

    /** Порядок после перетаскивания: order = ключи через запятую. */
    public function order(array $params = []): string
    {
        $keys = explode(',', self::post('order'));
        if (HomePage::setOrder($keys)) {
            $this->audit('home.move');
            Flash::set('success', 'home.flash.moved');
        }
        redirect($this->base());
    }

    // ------------------------------------------------------------------ приветствие

    public function greeting(array $params = []): string
    {
        return $this->greetingView(HomePage::greeting(), [], 200);
    }

    public function saveGreeting(array $params = []): string
    {
        $prep = HomePage::prepareGreeting($_POST);
        if ($prep['errors']) {
            return $this->greetingView($this->posted(['name', 'name_kk', 'role', 'role_kk', 'body', 'body_kk', 'more_url', 'photo_media_id']), $prep['errors'], 422);
        }
        HomePage::saveGreeting($prep['data']);
        $this->audit('home.greeting');
        Flash::set('success', 'sections.flash.saved');
        redirect($this->base());
    }

    private function greetingView(array $old, array $errors, int $status): string
    {
        $sel = Media::parseIds($old['photo_media_id'] ?? null)[0] ?? null;
        return $this->page('home/greeting', t('home.greeting.title'), $this->crumbs(t('home.greeting.title')), [
            'old' => $old, 'errors' => $errors, 'base' => $this->base(), 'mf' => $this->photoField('photo_media_id', t('home.greeting.field.photo'), $sel),
        ], $status);
    }

    // ------------------------------------------------------------------ коротко о садике

    public function about(array $params = []): string
    {
        $a = HomePage::about();
        return $this->aboutView($a['text'], $a['text_kk'], HomePage::numbers(), [], [], 200);
    }

    public function saveAbout(array $params = []): string
    {
        $prep = HomePage::prepareAbout($_POST);
        if ($prep['errors']) {
            return $this->aboutView($prep['text'], $prep['text_kk'], $prep['rows'], $prep['errors'], $prep['row_errors'], 422);
        }
        HomePage::saveAbout($prep['text'], $prep['text_kk'], $prep['rows']);
        $this->audit('home.about');
        Flash::set('success', 'sections.flash.saved');
        redirect($this->base());
    }

    private function aboutView(string $text, string $textKk, array $rows, array $errors, array $rowErrors, int $status): string
    {
        return $this->page('home/about', t('home.about.title'), $this->crumbs(t('home.about.title')), [
            'text' => $text, 'textKk' => $textKk, 'rows' => $rows, 'errors' => $errors, 'rowErrors' => $rowErrors, 'base' => $this->base(),
        ], $status);
    }

    // ------------------------------------------------------------------ последние новости

    public function news(array $params = []): string
    {
        return $this->newsView((string)HomePage::newsCount(), [], 200);
    }

    public function saveNews(array $params = []): string
    {
        $prep = HomePage::prepareNews($_POST);
        if ($prep['errors']) {
            return $this->newsView(self::post('count'), $prep['errors'], 422);
        }
        HomePage::saveNewsCount($prep['count']);
        $this->audit('home.news');
        Flash::set('success', 'sections.flash.saved');
        redirect($this->base());
    }

    private function newsView(string $count, array $errors, int $status): string
    {
        return $this->page('home/news', t('home.news.title'), $this->crumbs(t('home.news.title')), [
            'count' => $count, 'errors' => $errors, 'base' => $this->base(),
        ], $status);
    }

    // ------------------------------------------------------------------ быстрые ссылки

    public function links(array $params = []): string
    {
        return $this->linksView(HomePage::links(), [], [], 200);
    }

    public function saveLinks(array $params = []): string
    {
        $prep = HomePage::prepareLinks($_POST);
        if ($prep['errors']) {
            return $this->linksView($prep['rows'], $prep['errors'], $prep['row_errors'], 422);
        }
        HomePage::saveLinks($prep['rows']);
        $this->audit('home.links');
        Flash::set('success', 'sections.flash.saved');
        redirect($this->base());
    }

    private function linksView(array $rows, array $errors, array $rowErrors, int $status): string
    {
        return $this->page('home/links', t('home.links.title'), $this->crumbs(t('home.links.title')), [
            'rows' => $rows, 'errors' => $errors, 'rowErrors' => $rowErrors, 'base' => $this->base(),
        ], $status);
    }

    // ------------------------------------------------------------------ служебное

    /** Введённые значения формы для повторного показа. */
    private function posted(array $keys): array
    {
        $v = [];
        foreach ($keys as $k) {
            $v[$k] = is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
        }
        return $v;
    }

    private function photoField(string $name, string $label, ?int $selected): array
    {
        $max = Media::maxUploadBytes();
        return [
            'name' => $name, 'label' => $label, 'multiple' => false,
            'values' => Media::pickerValues($selected !== null ? [$selected] : []),
            'upload' => [
                'url' => admin_url('/media/upload'), 'maxBytes' => $max,
                'maxSide' => (int)config('media.client_max_side', 2560),
                'quality' => (float)config('media.client_quality', 0.85), 'csrf' => csrf_token(),
            ],
            'pickerUrl' => admin_url('/media/picker'), 'maxLabel' => format_bytes($max),
        ];
    }
}
