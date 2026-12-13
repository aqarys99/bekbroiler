<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\Flash;
use App\Models\NewsRubric;

/** Справочник рубрик новостей: добавить, переименовать, удалить (если не используется). */
final class NewsRubricsController extends BaseController
{
    public function index(array $params = []): string
    {
        return $this->render(200, ['name' => '', 'name_kk' => ''], [], null);
    }

    public function store(array $params = []): string
    {
        $user = $this->currentUser();
        $prep = NewsRubric::prepare($_POST);
        if ($prep['errors']) {
            return $this->render(422, ['name' => self::post('name'), 'name_kk' => self::post('name_kk')], $prep['errors'], null);
        }
        $id = NewsRubric::create($prep['data']);
        Audit::log((int)$user['id'], 'news.rubric_create', 'news_rubrics', $id);
        Flash::set('success', 'rubric.flash.created');
        redirect(admin_url('/news/rubrics'));
    }

    public function update(array $params): string
    {
        $user = $this->currentUser();
        $id = (int)($params['id'] ?? 0);
        if (NewsRubric::find($id) === null) {
            abort(404);
        }
        $prep = NewsRubric::prepare($_POST, $id);
        if ($prep['errors']) {
            return $this->render(422, ['name' => '', 'name_kk' => ''], $prep['errors'], ['id' => $id, 'name' => self::post('name'), 'name_kk' => self::post('name_kk')]);
        }
        NewsRubric::update($id, $prep['data']);
        Audit::log((int)$user['id'], 'news.rubric_update', 'news_rubrics', $id);
        Flash::set('success', 'rubric.flash.saved');
        redirect(admin_url('/news/rubrics'));
    }

    public function delete(array $params): string
    {
        $user = $this->currentUser();
        $id = (int)($params['id'] ?? 0);
        if (NewsRubric::find($id) === null) {
            abort(404);
        }
        if (!NewsRubric::delete($id)) {
            Flash::set('error', 'rubric.flash.in_use', ['n' => NewsRubric::usageCount($id)]);
        } else {
            Audit::log((int)$user['id'], 'news.rubric_delete', 'news_rubrics', $id);
            Flash::set('success', 'rubric.flash.deleted');
        }
        redirect(admin_url('/news/rubrics'));
    }

    private function render(int $status, array $new, array $errors, ?array $editing): string
    {
        return $this->page('news/rubrics', t('rubric.title'), [
            $this->home(),
            ['label' => t('news.title'), 'url' => admin_url('/news')],
            ['label' => t('rubric.title'), 'url' => null],
        ], ['rubrics' => NewsRubric::all(), 'new' => $new, 'errors' => $errors, 'editing' => $editing], $status);
    }
}
