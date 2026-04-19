<?php

namespace Modules\Banner\Services;

use Modules\Banner\Interfaces\BannerInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BannerService
{
    public function __construct(private BannerInterface $repository) {}

    public function getPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return $this->repository->getPaginated($limit, $start, $search, $column, $order);
    }

    public function findById(int $id)
    {
        return $this->repository->findById($id);
    }

    public function create(array $data, ?UploadedFile $image, array $tenantIds): void
    {
        $imagePath = $image ? $this->uploadImage($image) : null;
        foreach ($tenantIds as $tenantId) {
            $this->repository->create([
                'tenant_id'        => $tenantId,
                'status'           => 1,
                'mobile_screen_id' => $data['mobile_screen_id'] ?? null,
                'image'            => $imagePath,
            ]);
        }
    }

    public function update(int $id, array $data, ?UploadedFile $image): void
    {
        $updateData = ['mobile_screen_id' => $data['mobile_screen_id'] ?? null];
        if ($image) {
            $updateData['image'] = $this->uploadImage($image);
        }
        $this->repository->update($id, $updateData);
    }

    public function updateStatus(int $id, int $status): void
    {
        $this->repository->updateStatus($id, $status);
    }

    public function delete(int $id): void
    {
        $this->repository->delete($id);
    }

    private function uploadImage(UploadedFile $image): string
    {
        $ext = Str::lower($image->getClientOriginalExtension());
        if (in_array($ext, ['jpeg', 'jpg', 'png', 'gif', 'webp'])) {
            return Storage::put('banner', $image);
        }
        return '';
    }
}
