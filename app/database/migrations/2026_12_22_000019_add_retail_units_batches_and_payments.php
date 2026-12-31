<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
ALTER TABLE products ADD COLUMN measure_unit varchar(12) NOT NULL DEFAULT 'un' CHECK(measure_unit IN ('un','kg','l','m','caja','paquete','docena'));
ALTER TABLE products ADD COLUMN measure_scale integer NOT NULL DEFAULT 1 CHECK((measure_unit IN ('kg','l','m') AND measure_scale=1000) OR (measure_unit NOT IN ('kg','l','m') AND measure_scale=1));
ALTER TABLE products ADD COLUMN presentation varchar(120) NOT NULL DEFAULT '';
ALTER TABLE order_lines ADD COLUMN measure_unit varchar(12) NOT NULL DEFAULT 'un';
ALTER TABLE order_lines ADD COLUMN measure_scale integer NOT NULL DEFAULT 1 CHECK(measure_scale IN (1,1000));
ALTER TABLE receipts ADD COLUMN measure_unit varchar(12) NOT NULL DEFAULT 'un';
ALTER TABLE receipts ADD COLUMN measure_scale integer NOT NULL DEFAULT 1 CHECK(measure_scale IN (1,1000));
ALTER TABLE receipts ADD COLUMN cost_value_minor bigint CHECK(cost_value_minor >= 0);
ALTER TABLE receipts ADD COLUMN batch_code varchar(80) NOT NULL DEFAULT '';
ALTER TABLE receipts ADD COLUMN expires_on date;
ALTER TABLE purchases ADD COLUMN measure_unit varchar(12) NOT NULL DEFAULT 'un';
ALTER TABLE purchases ADD COLUMN measure_scale integer NOT NULL DEFAULT 1 CHECK(measure_scale IN (1,1000));
ALTER TABLE purchases ADD COLUMN total_cost_minor bigint CHECK(total_cost_minor >= 0);
ALTER TABLE transfers ADD COLUMN batch_allocations jsonb NOT NULL DEFAULT '[]';
ALTER TABLE payments DROP CONSTRAINT payments_method_check;
ALTER TABLE payments ADD CONSTRAINT payments_method_check CHECK(method IN ('cash','yape','bcp','plin','card','transfer','voucher'));
ALTER TABLE refunds DROP CONSTRAINT refunds_method_check;
ALTER TABLE refunds ADD CONSTRAINT refunds_method_check CHECK(method IN ('cash','yape','bcp','plin','card','transfer','voucher'));
CREATE TABLE stock_batches (
 id bigserial PRIMARY KEY, tenant_id bigint NOT NULL, warehouse_id bigint NOT NULL, product_id bigint NOT NULL,
 batch_code varchar(80) NOT NULL DEFAULT '', expires_on date,
 quantity bigint NOT NULL CHECK(quantity >= 0), blocked bigint NOT NULL DEFAULT 0 CHECK(blocked >= 0 AND blocked <= quantity),
 created_at timestamptz NOT NULL DEFAULT now(), UNIQUE(tenant_id,id),
 FOREIGN KEY(tenant_id,warehouse_id) REFERENCES warehouses(tenant_id,id),
 FOREIGN KEY(tenant_id,product_id) REFERENCES products(tenant_id,id)
);
CREATE INDEX stock_batches_fefo ON stock_batches(tenant_id,warehouse_id,product_id,expires_on,id);
CREATE TABLE stock_batch_movements (
 id bigserial PRIMARY KEY, tenant_id bigint NOT NULL, batch_id bigint NOT NULL,
 quantity bigint NOT NULL, blocked_delta bigint NOT NULL DEFAULT 0, kind varchar(30) NOT NULL, reference varchar(100) NOT NULL DEFAULT '',
 actor_id bigint REFERENCES users(id), created_at timestamptz NOT NULL DEFAULT now(),
 FOREIGN KEY(tenant_id,batch_id) REFERENCES stock_batches(tenant_id,id)
);
SQL);
        foreach (['stock_batches', 'stock_batch_movements'] as $table) {
            DB::statement("ALTER TABLE $table ENABLE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE $table FORCE ROW LEVEL SECURITY");
            DB::statement("CREATE POLICY tenant_access ON $table USING (tenant_id = nullif(current_setting('app.tenant_id',true),'')::bigint) WITH CHECK (tenant_id = nullif(current_setting('app.tenant_id',true),'')::bigint)");
            DB::statement("GRANT SELECT, INSERT, UPDATE, DELETE ON $table TO sas_runtime");
            DB::statement("GRANT USAGE, SELECT ON SEQUENCE {$table}_id_seq TO sas_runtime");
        }
        DB::statement('CREATE TRIGGER immutable_ledger BEFORE UPDATE OR DELETE ON stock_batch_movements FOR EACH ROW EXECUTE FUNCTION deny_ledger_change()');
    }

    public function down(): void
    {
        throw new RuntimeException('Conservar las cantidades, pagos y movimientos históricos de lotes.');
    }
};
