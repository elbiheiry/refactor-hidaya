<?php

namespace Modules\Banner\Repositories;

use Modules\Banner\Entities\Banner;
use Modules\Banner\Interfaces\BannerInterface;

class BannerRepository implements BannerInterface
{
    public function __construct(private readonly Banner $model) {}

    public function getPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return $this->model->getModel($limit, $start, $search, $column, $order);
    }

    public function findById(int $id)
    {
        return Banner::findOrFail($id);
    }

    public function create(array $data): void
    {
        $banner = new Banner();
        foreach ($data as $key => $value) {
            $banner->{$key} = $value;
        }
        $banner->save();
    }

    public function update(int $id, array $data): void
    {
        $banner = Banner::findOrFail($id);
        foreach ($data as $key => $value) {
            $banner->{$key} = $value;
        }
        $banner->save();
    }

    public function updateStatus(int $id, int $status): void
    {
        $banner = Banner::findOrFail($id);
        $banner->status = $status;
        $banner->save();
    }

    public function delete(int $id): void
    {
        Banner::findOrFail($id)->delete();
    }
}
