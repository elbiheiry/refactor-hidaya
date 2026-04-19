<?php

namespace Modules\Faq\Repositories;

use Modules\Faq\Entities\Faq;
use Modules\Faq\Interfaces\FaqInterface;

class FaqRepository implements FaqInterface
{
    public function __construct(private readonly Faq $model) {}

    public function getPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return $this->model->getModel($limit, $start, $search, $column, $order);
    }

    public function findById(int $id)
    {
        return Faq::findOrFail($id);
    }

    public function create(array $data): void
    {
        Faq::create($data);
    }

    public function update(int $id, array $data): void
    {
        Faq::findOrFail($id)->update($data);
    }

    public function updateStatus(int $id, int $status): void
    {
        $faq = Faq::findOrFail($id);
        $faq->status = $status;
        $faq->save();
    }

    public function delete(int $id): void
    {
        Faq::findOrFail($id)->delete();
    }
}
