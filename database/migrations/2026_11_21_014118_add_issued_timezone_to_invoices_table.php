<?php

declare(strict_types=1);

use App\Models\Tenant;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Issued invoices are backfilled with each tenant's current timezone.
        // Pilot data is local; the original timezone cannot be reconstructed if
        // a tenant setting changed in the past. Drafts stay null until issuance.
        Schema::table('invoices', function (Blueprint $table): void {
            $table->string('issued_timezone', 64)->nullable();
        });

        DB::table('tenants')
            ->select(['id', 'settings'])
            ->orderBy('id')
            ->chunkById(250, function ($tenants): void {
                foreach ($tenants as $tenant) {
                    $timezone = $this->timezoneFromSettings($tenant->settings);

                    DB::transaction(function () use ($tenant, $timezone): void {
                        DB::select(
                            "SELECT set_config('app.current_tenant_id', ?, true)",
                            [(string) $tenant->id],
                        );

                        DB::table('invoices')
                            ->where('tenant_id', $tenant->id)
                            ->whereNotNull('issued_at')
                            ->whereIn('status', ['issued', 'paid', 'confirmed'])
                            ->update(['issued_timezone' => $timezone]);
                    });
                }
            });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table): void {
            $table->dropColumn('issued_timezone');
        });
    }

    private function timezoneFromSettings(mixed $settings): string
    {
        if (is_string($settings)) {
            $settings = json_decode($settings, true);
        }

        $timezone = is_array($settings) ? ($settings['timezone'] ?? null) : null;

        return Tenant::resolveTimezone($timezone);
    }
};
