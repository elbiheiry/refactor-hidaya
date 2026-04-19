<?php

namespace Modules\AlbumBanner\Services;

use Modules\AlbumBanner\Interfaces\AlbumBannerInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class AlbumBannerService
{
    public function __construct(private AlbumBannerInterface $repository) {}

    public function getPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return $this->repository->getPaginated($limit, $start, $search, $column, $order);
    }

    public function findById(int $id)
    {
        return $this->repository->findById($id);
    }

    public function create(array $data, ?UploadedFile $image): void
    {
        if ($image) {
            $data['image'] = Storage::put('album_banner', $image);
        }
        $this->repository->create($data);
    }

    public function update(int $id, array $data, ?UploadedFile $image): void
    {
        if ($image) {
            $data['image'] = Storage::put('album_banner', $image);
        }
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

    public function getActiveBanners(?int $tenantId = null)
    {
        return $this->repository->getActiveBanners($tenantId);
    }
}
