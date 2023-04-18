<?php

namespace App\Models;

use App\Traits\Uuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MessageChannel extends Model
{
    use HasFactory;
    use SoftDeletes;
    use Uuid;

    /**
     * The attributes that are not mass assignable.
     *
     * @var array
     */
    protected $guarded = [
        'id',
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [];

    protected $guard_name = 'api';

    public function owner()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function subscribers()
    {
        return $this->belongsToMany(User::class, 'message_channel_member_subscriptions', 'message_channel_id', 'flok_user_id');
    }

    public function members()
    {
        return $this->hasMany(MessageChannelMember::class, 'message_channel_id');
    }

    public function prices()
    {
        return $this->morphMany(Price::class, 'priceable');
    }

    public function benefactors()
    {
        return $this->morphMany(Benefactor::class, 'benefactable');
    }

    public function subscriptions()
    {
        return $this->hasMany(MessageChannelMemberSubscription::class, 'message_channel_id');
    }

    public function scopeSubscriberRelations($mainQuery, int $expires_in = 1)
    {
        return $mainQuery->withCount('subscribers')
            ->with([
                'subscriptions' => function ($query) use ($expires_in) {
                    $query->where('ends', '<=', now()->addDays($expires_in));
                },
            ]);
    }


    public function scopeEagerLoadBaseRelations($mainQuery, string $message_channel_id = '')
    {
        return $mainQuery->with('owner')
            ->with('subscribers')
            ->with('members')
            ->with('benefactors')
            ->with('subscriptions')
            ->with('prices');
    }
}
