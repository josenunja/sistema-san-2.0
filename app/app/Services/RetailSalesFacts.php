<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** One creator per sale, independent of mixed payments and later credit collections. */
class RetailSalesFacts
{
    public function decorate(Builder $query, int $tenant): Builder
    {
        $creators = DB::table('order_events')->where('tenant_id', $tenant)->where('kind', 'order_created')
            ->selectRaw('DISTINCT ON (tenant_id,order_id) tenant_id,order_id,actor_id')
            ->orderBy('tenant_id')->orderBy('order_id')->orderBy('id');

        return $query->leftJoinSub($creators, 'analysis_creator', fn ($join) => $join->on('analysis_creator.tenant_id', '=', 'orders.tenant_id')->on('analysis_creator.order_id', '=', 'orders.id'))
            ->leftJoin('users as analysis_user', 'analysis_user.id', '=', 'analysis_creator.actor_id')
            ->join('warehouses as analysis_location', fn ($join) => $join->on('analysis_location.tenant_id', '=', 'orders.tenant_id')->on('analysis_location.id', '=', 'orders.warehouse_id'))
            ->addSelect(['analysis_creator.actor_id as analysis_cashier_id', 'analysis_user.name as analysis_cashier_name', 'analysis_location.name as analysis_warehouse']);
    }

    /** @return array{string,string,string} */
    public function dimensions(\stdClass $row): array
    {
        $cashier = $row->analysis_cashier_id === null ? 'Sin identificación histórica' : ($row->analysis_cashier_name ?? 'Usuario').' (#'.$row->analysis_cashier_id.')';

        return [Carbon::parse($row->created_at)->timezone('America/Lima')->toDateString(), $cashier, $row->analysis_warehouse];
    }
}
