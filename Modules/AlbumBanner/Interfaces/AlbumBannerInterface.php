<?php

namespace Modules\AlbumBanner\Interfaces;

interface AlbumBannerInterface
{
    public function getPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order);
    public function findById(int $id);
    public function create(array $data): void;
    public function update(int $id, array $data): void;
    public function updateStatus(int $id, int $status): void;
    public function delete(int $id): void;

    // API
    public function getActiveBanners(?int $tenantId);
}
