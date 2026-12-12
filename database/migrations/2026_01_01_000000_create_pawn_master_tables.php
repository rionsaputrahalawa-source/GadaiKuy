<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('tariffs', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('days')->unique();
            $table->unsignedInteger('interest_bps');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 64)->primary();
            $table->string('value');
            $table->timestamps();
        });
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 48)->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('type', 12);
            $table->string('item_name');
            $table->string('brand')->nullable();
            $table->string('model')->nullable();
            $table->unsignedSmallInteger('purchase_year')->nullable();
            $table->text('condition');
            $table->text('accessories')->nullable();
            $table->text('notes')->nullable();
            $table->json('photos')->nullable();
            $table->string('status', 24)->index();
            $table->unsignedBigInteger('estimate')->nullable();
            $table->unsignedBigInteger('appraisal')->nullable();
            $table->text('inspection_notes')->nullable();
            $table->unsignedBigInteger('requested_amount')->nullable();
            $table->unsignedSmallInteger('tenor')->nullable();
            $table->json('terms_snapshot')->nullable();
            $table->foreignId('inspected_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('inspected_at')->nullable();
            $table->timestamp('agreed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->string('event_key', 128)->nullable()->unique();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('action', 120);
            $table->string('entity_type', 100);
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->json('details')->nullable();
            $table->timestamps();
            $table->index(['entity_type', 'entity_id']);
        });

        $timestamps = ['created_at' => now(), 'updated_at' => now()];
        foreach (['Emas & Perhiasan', 'Elektronik', 'Kendaraan', 'Jam Tangan', 'Lainnya'] as $name) {
            DB::table('categories')->insert(['name' => $name] + $timestamps);
        }
        foreach ([14 => 100, 30 => 200, 60 => 400] as $days => $interest) {
            DB::table('tariffs')->insert(['days' => $days, 'interest_bps' => $interest] + $timestamps);
        }
        foreach (['max_loan_bps' => 8000, 'admin_fee' => 25000, 'fine_daily_bps' => 100, 'fine_max_days' => 7] as $key => $value) {
            DB::table('settings')->insert(['key' => $key, 'value' => (string) $value] + $timestamps);
        }
    }

    public function down(): void
    {
        foreach (['audit_logs', 'notifications', 'applications', 'settings', 'tariffs', 'categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
