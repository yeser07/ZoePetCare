<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->boolean('activo')->default(true);
            $table->softDeletes();
        });

        Schema::table('veterinarios', function (Blueprint $table) {
            $table->boolean('activo')->default(true);
            $table->softDeletes();
        });

        Schema::table('mascotas', function (Blueprint $table) {
            $table->boolean('activo')->default(true);
            $table->softDeletes();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('activo')->default(true);
            $table->softDeletes();
        });

        if (Schema::hasColumn('users', 'estado')) {
            $rows = DB::table('users')->select('id', 'estado')->get();
            foreach ($rows as $row) {
                DB::table('users')->where('id', $row->id)->update([
                    'activo' => (bool) $row->estado,
                ]);
            }
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('estado');
            });
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('estado')->default(true);
        });

        $rows = DB::table('users')->select('id', 'activo')->get();
        foreach ($rows as $row) {
            DB::table('users')->where('id', $row->id)->update([
                'estado' => (bool) $row->activo,
            ]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn('activo');
        });

        Schema::table('mascotas', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn('activo');
        });

        Schema::table('veterinarios', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn('activo');
        });

        Schema::table('clientes', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn('activo');
        });
    }
};
