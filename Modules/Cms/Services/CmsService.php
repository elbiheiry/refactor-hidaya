<?php

namespace Modules\Cms\Services;

use Modules\Cms\Interfaces\CmsInterface;
use Illuminate\Support\Str;

class CmsService
{
    public function __construct(private CmsInterface $repository) {}

    public function getPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return $this->repository->getPaginated($limit, $start, $search, $column, $order);
    }

    public function findById(int $id)
    {
        return $this->repository->findById($id);
    }

    public function create(array $data): void
    {
        $data['slug'] = Str::slug($data['en_title'] ?? $data['title'] ?? '');
        $this->repository->create($data);
    }

    public function update(int $id, array $data): void
    {
        $data['slug'] = Str::slug($data['en_title'] ?? $data['title'] ?? '');
        $this->repository->update($id, $data);
    }

    public function updateStatus(int $id, int $status): void
    {
        $this->repository->updateStatus($id, $status);
    }

    public function delete(int $id): void
    {
        $this->repository->delete($id);
    }

    public function findBySlug(string $slug)
    {
        return $this->repository->findBySlug($slug);
    }
}
