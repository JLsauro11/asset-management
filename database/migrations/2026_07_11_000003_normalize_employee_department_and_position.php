<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->foreignId('department_id')->nullable()->after('fullname')->constrained('departments')->nullOnDelete();
            $table->foreignId('position_id')->nullable()->after('department_id')->constrained('positions')->nullOnDelete();
        });

        if (Schema::hasColumn('employees', 'department')) {
            DB::table('employees')->whereNotNull('department')->where('department', '<>', '')->orderBy('id')->each(function ($employee) {
                $id = DB::table('departments')->whereRaw('LOWER(department_name) = ?', [mb_strtolower(trim($employee->department))])->value('id');
                if (!$id) $id = DB::table('departments')->insertGetId(['department_name'=>trim($employee->department),'created_at'=>now(),'updated_at'=>now()]);
                DB::table('employees')->where('id',$employee->id)->update(['department_id'=>$id]);
            });
        }

        if (Schema::hasColumn('employees', 'position')) {
            DB::table('employees')->whereNotNull('position')->where('position', '<>', '')->orderBy('id')->each(function ($employee) {
                $id = DB::table('positions')->whereRaw('LOWER(position_name) = ?', [mb_strtolower(trim($employee->position))])->value('id');
                if (!$id) $id = DB::table('positions')->insertGetId(['position_name'=>trim($employee->position),'created_at'=>now(),'updated_at'=>now()]);
                DB::table('employees')->where('id',$employee->id)->update(['position_id'=>$id]);
            });
        }

        Schema::table('employees', function (Blueprint $table) {
            if (Schema::hasColumn('employees', 'department')) $table->dropColumn('department');
            if (Schema::hasColumn('employees', 'position')) $table->dropColumn('position');
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('department')->nullable()->after('fullname');
            $table->string('position')->nullable()->after('department');
        });
        DB::table('employees')->orderBy('id')->each(function ($employee) {
            DB::table('employees')->where('id',$employee->id)->update([
                'department' => $employee->department_id ? DB::table('departments')->where('id',$employee->department_id)->value('department_name') : null,
                'position' => $employee->position_id ? DB::table('positions')->where('id',$employee->position_id)->value('position_name') : null,
            ]);
        });
        Schema::table('employees', function (Blueprint $table) {
            $table->dropConstrainedForeignId('position_id');
            $table->dropConstrainedForeignId('department_id');
        });
    }
};
