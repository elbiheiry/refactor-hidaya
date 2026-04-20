<?php

namespace Modules\Cms\Interfaces;

interface CmsInterface
{
    public function getPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order);
    public function findById(int $id);
    public function findBySlug(string $slug);
    public function create(array $data): void;
    public function update(int $id, array $data): void;
    public function updateStatus(int $id, int $status): void;
    public function delete(int $id): void;
}
