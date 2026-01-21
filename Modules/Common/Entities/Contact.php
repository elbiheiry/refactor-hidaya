<?php

namespace Modules\Common\Entities;

use Illuminate\Database\Eloquent\Model;

class Contact extends Model
{

    public function getModel($limit = null, $offset = null, $search = null, $orderby = null, $order = null)
    {
        $q = Contact::select('contacts.*');
        $orderby = $orderby ? $orderby : 'contacts.created_at';
        $order = $order ? $order : 'desc';

        if ($search && !empty($search)) {
            $q->where(function ($query) use ($search) {
                $query->whereRaw('LOWER(name) ' . 'LIKE ' . '"%' . strtolower($search) . '%"')
                    ->orWhereRaw('LOWER(email) ' . 'LIKE ' . '"%' . strtolower($search) . '%"')
                    ->orWhereRaw('LOWER(subject) ' . 'LIKE ' . '"%' . strtolower($search) . '%"')
                    ->orWhereRaw('LOWER(message) ' . 'LIKE ' . '"%' . strtolower($search) . '%"');
            });
        }

        $response = $q->orderBy($orderby, $order);
        return $response;
    }
}
