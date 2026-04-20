<?php

namespace Modules\Faq\Interfaces;

interface FaqInterface
{
    public function getPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order);
    public function findById(int $id);
    public function create(array $data): void;
    public function update(int $id, array $data): void;
    public function updateStatus(int $id, int $status): void;
    public function delete(int $id): void;
}
