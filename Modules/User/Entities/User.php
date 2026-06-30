<?php

namespace Modules\User\Entities;

use App\Traits\BelongsToTenant;
use Modules\Common\Entities\OauthAccessToken;
use Illuminate\Notifications\Notifiable;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Passport\HasApiTokens;
use Modules\Subscription\Entities\DcbT3Callback;
use Modules\Subscription\Entities\PaymentCallback;
use Modules\Subscription\Entities\SyriatelCallback;
use Modules\Subscription\Entities\UserTransaction;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Auth\Passwords\CanResetPassword;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable, CanResetPassword, HasRoles, BelongsToTenant;
    protected $primaryKey = 'id';
    protected $hidden = [
        'password',
        'remember_token',
        'remember_token',
    ];
    protected $fillable = [
        'tenant_id',
        'name',
        'username',
        'email',
        'password',
        'phone_code',
        'phone_number',
        'gender',
        'zip_code',
        'street_address',
        'city',
        'state',
        'profile_picture',
        'thumb_image',
        'dob',
        'lat',
        'long',
        'description',
        'social_id',
        'social_type',
        'default_lang',
        'notification_permissions',
        'profile_seen',
        'user_last_login',
        'is_default_password',
        'is_password',
        'is_online',
        'email_verified',
        'is_deleted',
        'station_id',
        'station_url',
        'sftp_created',
        'current_chapter_id',
        'current_group',
        'status',
        'device_unique_id'
    ];

    public function getModel($limit = null, $offset = null, $search = null, $orderby = null, $order = null, $type = null)
    {

        $q = User::where('id', '>', 2);

        $orderby = $orderby ? $orderby : 'users.created_at';
        $order = $order ? $order : 'desc';

        if ($search && !empty($search)) {
            $q->where(function ($query) use ($search) {
                $query->where('users.name', 'LIKE', '%' . $search . '%')
                    ->orWhere('users.email', 'LIKE', '%' . $search . '%')
                    ->orWhere('users.phone_number', 'LIKE', '%' . $search . '%');
            });
        }

        $response = $q->orderBy($orderby, $order);
        return $response;
    }


    public static function getProfile($user_id)
    {
        return User::where('id', $user_id)->first();
    }

    public function getProfilePictureAttribute($value)
    {
        return file_checker($value, 'avatar');
    }

    public function getThumbImageAttribute($value)
    {
        return file_checker($value, 'avatar');
    }

    public function AauthAcessToken()
    {
        return $this->hasMany('\App\Models\OauthAccessToken', 'user_id');
    }

    public function AauthAcessToken1($tokenId)
    {
        if ($tokenId == '') {
            return $this->hasMany('\App\Models\OauthAccessToken', 'user_id');
        } else {
            return OauthAccessToken::find($tokenId);
        }
    }

    public static function getBasicInfo($user_id)
    {
        return User::select('*')
            ->selectRaw('IFNULL(username,"") as username')->find($user_id);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(UserTransaction::class, 'user_id');
    }

    public function paymentCallbacks(): HasMany
    {
        return $this->hasMany(PaymentCallback::class, 'user_id');
    }

    public function dcbT3Callbacks(): HasMany
    {
        return $this->hasMany(DcbT3Callback::class, 'user_id');
    }

    public function syriatelCallbacks(): HasMany
    {
        return $this->hasMany(SyriatelCallback::class, 'user_id');
    }
}
