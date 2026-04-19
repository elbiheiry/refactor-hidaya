<?php

namespace Modules\Faq\Services;

use Modules\Faq\Interfaces\FaqInterface;

class FaqService
{
    public function __construct(private FaqInterface $repository) {}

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
        $this->repository->create($data);
    }

    public function update(int $id, array $data): void
    {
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
}
