<?php

namespace App\Queries\Users;

use App\Queries\QueryInterface;
use App\DTOs\DTOInterface;
use App\DTOs\Users\Queries\ShowDashboardDetailsDTO;
use App\Models;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Illuminate\Support\Facades\DB;

class ShowDashboardDetailsQuery implements QueryInterface {
    public static function execute(DTOInterface $dto): Builder
    {
        if (! ($dto instanceof ShowDashboardDetailsDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', ShowDashboardDetailsDTO::class, get_class($dto)));
        }
        $user = Auth::user();

         // get all subscribers
         $digiverses = $user->digiversesCreated()->withCount('subscriptions')->get();
         $total_subscribers_count = 0;
         foreach ($digiverses as $digiverse) {
             $total_subscribers_count = $total_subscribers_count + $digiverse->subscriptions_count;
         }
 
         // month subscribers
         $digiverses = $user->digiversesCreated()->withCount([
             'subscriptions' => function ($query) {
                 $query->whereDate('created_at', '>=', now()->startOfMonth());
             },
         ])->get();
         $month_subscribers_count = 0;
         foreach ($digiverses as $digiverse) {
             $month_subscribers_count = $month_subscribers_count + $digiverse->subscriptions_count;
         }
 
         // subscription graph
         $digiverse_ids = $user->digiversesCreated()->pluck('id');
         $subscriptions = Models\Subscription::select(DB::raw('count(id) as subscribers_count, date(created_at) as created_date'))
                                         ->whereDate('created_at', '>=', $dto->subcribers_graph_start_date)
                                         ->whereDate('created_at', '<=', $dto->subcribers_graph_end_date)
                                         ->where('subscriptionable_type', 'collection')
                                         ->whereIn('subscriptionable_id', $digiverse_ids)
                                         ->groupBy('created_date')
                                         ->get()->toArray();
 
         $subscription_graph = null;
         foreach ($subscriptions as $instance) {
             $subscription_graph[$instance['created_date']] = $instance['subscribers_count'];
         }

        return [
            'total_subscribers' => $total_subscribers_count,
            'month_subscribers' => $month_subscribers_count,
            'subscription_graph' => $subscription_graph,
        ];
    }
}