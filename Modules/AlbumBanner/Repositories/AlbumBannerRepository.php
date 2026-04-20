<?php

namespace Modules\AlbumBanner\Repositories;

use Modules\AlbumBanner\Entities\AlbumBanner;
use Modules\AlbumBanner\Interfaces\AlbumBannerInterface;

class AlbumBannerRepository implements AlbumBannerInterface
{
    public function __construct(private readonly AlbumBanner $model) {}

    public function getPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return $this->model->getModel($limit, $start, $search, $column, $order);
    }

    public function findById(int $id)
    {
        return AlbumBanner::findOrFail($id);
    }

    public function create(array $data): void
    {
        AlbumBanner::create($data);
    }

    public function update(int $id, array $data): void
    {
        $banner = AlbumBanner::findOrFail($id);
        foreach ($data as $key => $value) {
            $banner->{$key} = $value;
        }
        $banner->save();
    }

    public function updateStatus(int $id, int $status): void
    {
        $banner = AlbumBanner::findOrFail($id);
        $banner->status = $status;
        $banner->save();
    }

    public function delete(int $id): void
    {
        AlbumBanner::findOrFail($id)->delete();
    }

    public function getActiveBanners(?int $tenantId)
    {
        $query = AlbumBanner::where('status', 1);
        if ($tenantId) {
            $query->where('tenant_id', $tenantId);
        }
        return $query->orderBy('id', 'desc')->get();
    }
}
