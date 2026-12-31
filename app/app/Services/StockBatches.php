<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class StockBatches
{
    /** @param array<string,int> $after
     * @param  array<string,mixed>  $metadata
     * @return list<array{quantity:int,batch_code:string,expires_on:?string}>
     */
    public function apply(int $tenant, int $warehouse, int $product, \stdClass $before, array $after, int $physical, int $blocked, string $kind, string $reference, array $metadata = []): array
    {
        if (! config('business.retail_only')) {
            return [];
        }
        $query = fn () => DB::table('stock_batches')->where('tenant_id', $tenant)->where('warehouse_id', $warehouse)->where('product_id', $product);
        $tracked = (int) $query()->sum('quantity');
        if ($tracked < $before->physical) {
            $legacyBlocked = max(0, (int) $before->blocked - (int) $query()->sum('blocked'));
            $this->create($tenant, $warehouse, $product, (int) $before->physical - $tracked, $legacyBlocked, 'Saldo anterior', null, 'opening_balance', '');
        } elseif ($tracked > $before->physical) {
            app(Commerce::class)->fail('El saldo de lotes requiere revisión; no se modificó la operación.');
        }
        $allocations = [];
        if ($physical > 0) {
            $newBlocked = min(max(0, $blocked), $physical);
            $this->create($tenant, $warehouse, $product, $physical, $newBlocked, (string) ($metadata['batch_code'] ?? ''), $metadata['expires_on'] ?? null, $kind, $reference);
            $blocked -= $newBlocked;
        } elseif ($physical < 0) {
            $remaining = -$physical;
            $batches = $query()->whereRaw('quantity > blocked')
                ->when(! str_contains($kind, 'count'), fn ($q) => $q->where(fn ($q) => $q->whereNull('expires_on')->orWhere('expires_on', '>=', now('America/Lima')->toDateString())))
                ->orderByRaw('expires_on ASC NULLS LAST')->orderBy('id')->lockForUpdate()->get();
            foreach ($batches as $batch) {
                $take = min($remaining, (int) $batch->quantity - (int) $batch->blocked);
                if ($take <= 0) {
                    continue;
                }
                $query()->where('id', $batch->id)->decrement('quantity', $take);
                $this->record($tenant, (int) $batch->id, -$take, 0, $kind, $reference);
                $allocations[] = ['quantity' => $take, 'batch_code' => $batch->batch_code, 'expires_on' => $batch->expires_on];
                $remaining -= $take;
                if ($remaining === 0) {
                    break;
                }
            }
            if ($remaining > 0) {
                app(Commerce::class)->fail('No hay stock apto suficiente: revisa lotes vencidos o bloqueados.');
            }
        }
        if ($blocked !== 0) {
            $remaining = abs($blocked);
            foreach ($query()->orderByRaw('expires_on ASC NULLS LAST')->orderBy('id')->lockForUpdate()->get() as $batch) {
                $take = min($remaining, $blocked > 0 ? (int) $batch->quantity - (int) $batch->blocked : (int) $batch->blocked);
                if ($take <= 0) {
                    continue;
                }
                $delta = $blocked > 0 ? $take : -$take;
                $query()->where('id', $batch->id)->increment('blocked', $delta);
                $this->record($tenant, (int) $batch->id, 0, $delta, $kind, $reference);
                $remaining -= $take;
                if ($remaining === 0) {
                    break;
                }
            }
            if ($remaining > 0) {
                app(Commerce::class)->fail('El bloqueo solicitado no coincide con el saldo de lotes.');
            }
        }
        if ($after['reserved'] > $before->reserved || $after['offline'] > $before->offline) {
            $valid = (int) $query()->where(fn ($q) => $q->whereNull('expires_on')->orWhere('expires_on', '>=', now('America/Lima')->toDateString()))->selectRaw('coalesce(sum(quantity-blocked),0) AS total')->value('total');
            if ($valid < $after['reserved'] + $after['offline']) {
                app(Commerce::class)->fail('No hay stock apto suficiente: revisa lotes vencidos o bloqueados.');
            }
        }

        return $allocations;
    }

    private function create(int $tenant, int $warehouse, int $product, int $quantity, int $blocked, string $code, ?string $expiry, string $kind, string $reference): void
    {
        $id = DB::table('stock_batches')->insertGetId(['tenant_id' => $tenant, 'warehouse_id' => $warehouse, 'product_id' => $product, 'batch_code' => $code, 'expires_on' => $expiry, 'quantity' => $quantity, 'blocked' => $blocked]);
        $this->record($tenant, $id, $quantity, $blocked, $kind, $reference);
    }

    private function record(int $tenant, int $batch, int $quantity, int $blocked, string $kind, string $reference): void
    {
        DB::table('stock_batch_movements')->insert(['tenant_id' => $tenant, 'batch_id' => $batch, 'quantity' => $quantity, 'blocked_delta' => $blocked, 'kind' => $kind, 'reference' => $reference, 'actor_id' => auth()->id()]);
    }

    /** @return array{batch_code:string,expires_on:?string} */
    public function returnMetadata(int $tenant, int $product, string $order): array
    {
        $expiry = DB::table('stock_batch_movements as movements')->join('stock_batches as batches', fn ($join) => $join->on('batches.tenant_id', '=', 'movements.tenant_id')->on('batches.id', '=', 'movements.batch_id'))
            ->where('movements.tenant_id', $tenant)->where('batches.product_id', $product)->where('movements.reference', $order)->where('movements.quantity', '<', 0)->min('batches.expires_on');

        return ['batch_code' => 'Devolución '.substr($order, 0, 8), 'expires_on' => $expiry];
    }

    /** @param list<array{quantity:int,batch_code:string,expires_on:?string}> $allocations
     * @return list<array{quantity:int,batch_code:string,expires_on:?string}>
     */
    public function transferPortions(array $allocations, int $skip, int $quantity): array
    {
        $result = [];
        foreach ($allocations as $allocation) {
            $size = (int) $allocation['quantity'];
            if ($skip >= $size) {
                $skip -= $size;

                continue;
            }
            $take = min($quantity, $size - $skip);
            $skip = 0;
            $result[] = [...$allocation, 'quantity' => $take];
            $quantity -= $take;
            if ($quantity === 0) {
                break;
            }
        }
        if ($quantity > 0) {
            $result[] = ['quantity' => $quantity, 'batch_code' => '', 'expires_on' => null];
        }

        return $result;
    }
}
