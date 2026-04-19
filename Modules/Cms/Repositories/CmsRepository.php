<?php

namespace Modules\Cms\Repositories;

use Modules\Cms\Entities\Cms;
use Modules\Cms\Interfaces\CmsInterface;
use Illuminate\Support\Str;

class CmsRepository implements CmsInterface
{
    public function __construct(private readonly Cms $model) {}

    public function getPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return $this->model->getModel($limit, $start, $search, $column, $order);
    }

    public function findById(int $id)
    {
        return Cms::findOrFail($id);
    }

    public function findBySlug(string $slug)
    {
        return Cms::where('slug', $slug)->first();
    }

    public function create(array $data): void
    {
        $data['slug'] = Str::slug($data['en']['title'] ?? '', '-');
        Cms::create($data);
    }

    public function update(int $id, array $data): void
    {
        $cms = Cms::findOrFail($id);
        $currentEnTitle = $cms->translate('en')?->title ?? '';
        $newEnTitle = $data['en']['title'] ?? '';
        if ($currentEnTitle !== $newEnTitle) {
            $data['slug'] = Str::slug($newEnTitle, '-');
        }
        $cms->update($data);
    }

    public function updateStatus(int $id, int $status): void
    {
        $cms = Cms::findOrFail($id);
        $cms->status = $status;
        $cms->save();
    }

    public function delete(int $id): void
    {
        Cms::findOrFail($id)->delete();
    }
}
