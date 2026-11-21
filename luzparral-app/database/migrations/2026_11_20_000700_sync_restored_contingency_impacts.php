<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('contingencies')
            ->whereNotNull('restored_at')
            ->select(['id', 'restored_at'])
            ->orderBy('id')
            ->chunkById(100, function ($contingencies): void {
                foreach ($contingencies as $contingency) {
                    $contingencyRestoredAt = CarbonImmutable::parse($contingency->restored_at);
                    $impacts = DB::table('contingency_impacts')
                        ->where('contingency_id', $contingency->id)
                        ->where(function ($query): void {
                            $query->whereNull('restored_at')
                                ->orWhereNull('outage_minutes')
                                ->orWhere('status', '<>', 'restored');
                        })
                        ->get(['id', 'affected_at', 'restored_at']);

                    foreach ($impacts as $impact) {
                        $impactRestoredAt = $impact->restored_at
                            ? CarbonImmutable::parse($impact->restored_at)
                            : $contingencyRestoredAt;
                        $affectedAt = CarbonImmutable::parse($impact->affected_at);

                        DB::table('contingency_impacts')
                            ->where('id', $impact->id)
                            ->update([
                                'status' => 'restored',
                                'restored_at' => $impactRestoredAt,
                                'outage_minutes' => max(0, (int) round($affectedAt->diffInMinutes($impactRestoredAt, false))),
                                'updated_at' => now(),
                            ]);
                    }
                }
            });
    }

    public function down(): void
    {
        // La reposición es un hecho operacional y no debe revertirse.
    }
};
