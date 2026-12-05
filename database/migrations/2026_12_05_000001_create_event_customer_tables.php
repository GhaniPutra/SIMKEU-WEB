<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->enum('status', ['active', 'inactive'])->default('inactive');
            $table->timestamps();
            $table->index(['store_id', 'status']);
            $table->index(['status', 'end_date']);
        });

        Schema::create('event_promotions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->enum('discount_type', ['percentage', 'fixed']);
            $table->decimal('discount_value', 15, 2);
            $table->timestamps();
            $table->unique(['event_id', 'product_id']);
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('event_id')->constrained()->restrictOnDelete();
            $table->string('name', 100);
            $table->string('phone', 20)->nullable();
            $table->timestamps();
            $table->index(['event_id', 'name']);
        });

        if (Schema::hasTable('roles')) {
            foreach (DB::table('roles')->where('is_system', true)->where('name', 'Pegawai')->get(['id', 'permissions']) as $role) {
                $permissions = json_decode($role->permissions, true, flags: JSON_THROW_ON_ERROR);
                $permissions = array_values(array_unique([...$permissions, 'customers.view', 'customers.create']));
                DB::table('roles')->where('id', $role->id)->update([
                    'permissions' => json_encode($permissions, JSON_THROW_ON_ERROR),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('roles')) {
            foreach (DB::table('roles')->where('is_system', true)->where('name', 'Pegawai')->get(['id', 'permissions']) as $role) {
                $permissions = json_decode($role->permissions, true, flags: JSON_THROW_ON_ERROR);
                $permissions = array_values(array_diff($permissions, ['customers.view', 'customers.create']));
                DB::table('roles')->where('id', $role->id)->update([
                    'permissions' => json_encode($permissions, JSON_THROW_ON_ERROR),
                    'updated_at' => now(),
                ]);
            }
        }

        Schema::dropIfExists('customers');
        Schema::dropIfExists('event_promotions');
        Schema::dropIfExists('events');
    }
};
