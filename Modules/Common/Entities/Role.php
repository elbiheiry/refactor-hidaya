<?php

namespace Modules\Common\Entities;

use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
{

    public function getModel($limit = null, $offset = null, $search = null, $orderby = null, $order = null)
    {
        $q = Role::whereNotIn('id', [1]);

        $orderby = $orderby ? $orderby : 'created_at';
        $order = $order ? $order : 'desc';

        if ($search && !empty($search)) {
            $q->where(function ($query) use ($search) {
                $query->whereRaw('LOWER(name) ' . 'LIKE ' . '"%' . strtolower($search) . '%"');
            });
        }

        $response = $q->orderBy($orderby, $order);
        return $response;
    }
}
