<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('asset_assignments')) {
            return;
        }

        DB::table('assets')
            ->whereNotNull('employee_id')
            ->orderBy('id')
            ->each(function ($asset) {
                $exists = DB::table('asset_assignments')
                    ->where('asset_id', $asset->id)
                    ->whereNull('returned_at')
                    ->exists();

                if (! $exists) {
                    DB::table('asset_assignments')->insert([
                        'asset_id' => $asset->id,
                        'employee_id' => $asset->employee_id,
                        'assigned_at' => $asset->created_at ?? now(),
                        'returned_at' => null,
                        'return_reason' => null,
                        'notes' => 'Imported from existing current assignment during system update.',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            });
    }

    public function down(): void
    {
        DB::table('asset_assignments')
            ->where('notes', 'Imported from existing current assignment during system update.')
            ->delete();
    }
};
