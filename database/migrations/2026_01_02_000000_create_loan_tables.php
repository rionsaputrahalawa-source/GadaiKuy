<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('loans', function (Blueprint $t) {
            $t->id();
            $t->string('number')->unique();
            $t->foreignId('application_id')->unique()->constrained('applications')->restrictOnDelete();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->foreignId('officer_id')->constrained('users')->restrictOnDelete();
            $t->unsignedBigInteger('appraisal');
            $t->unsignedBigInteger('principal');
            $t->unsignedSmallInteger('tenor_days');
            $t->unsignedInteger('interest_rate_bp');
            $t->unsignedBigInteger('interest_amount');
            $t->unsignedBigInteger('admin_fee');
            $t->unsignedBigInteger('net_disbursed');
            $t->unsignedInteger('max_ltv_bp');
            $t->unsignedInteger('daily_fine_bp');
            $t->unsignedSmallInteger('fine_cap_days');
            $t->unsignedBigInteger('carried_fine')->default(0);
            $t->date('originated_on');
            $t->date('original_due_on');
            $t->date('due_on');
            $t->string('status', 32)->default('active');
            $t->dateTime('settled_at')->nullable();
            $t->string('qr_token', 64)->unique();
            $t->timestamps();
            $t->index(['status', 'due_on']);
        });
        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('loan_id')->constrained()->restrictOnDelete();
            $t->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $t->foreignId('confirmed_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->string('type', 16);
            $t->string('status', 16)->default('pending');
            $t->unsignedBigInteger('principal_amount')->default(0);
            $t->unsignedBigInteger('interest_amount')->default(0);
            $t->unsignedBigInteger('fine_amount')->default(0);
            $t->unsignedBigInteger('total');
            $t->unsignedSmallInteger('tenor_days')->nullable();
            $t->unsignedInteger('rate_bp')->nullable();
            $t->date('due_before');
            $t->date('due_after')->nullable();
            $t->string('reference')->nullable()->unique();
            $t->dateTime('confirmed_at')->nullable();
            $t->timestamps();
            $t->index(['loan_id','status']);
        });
        Schema::create('inventory_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('loan_id')->unique()->constrained()->restrictOnDelete();
            $t->string('location');
            $t->string('shelf');
            $t->dateTime('stored_at');
            $t->string('status', 16)->default('stored');
            $t->dateTime('released_at')->nullable();
            $t->foreignId('released_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->timestamps();
        });
        Schema::create('auctions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('loan_id')->unique()->constrained()->restrictOnDelete();
            $t->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->string('status', 24);
            foreach (['sale_amount','principal_amount','interest_amount','fine_amount','surplus','shortfall'] as $column) {
                $t->unsignedBigInteger($column)->nullable();
            }
            $t->text('notes');
            $t->string('sale_reference')->nullable()->unique();
            $t->dateTime('sold_at')->nullable();
            $t->dateTime('completed_at')->nullable();
            $t->timestamps();
        });
        Schema::create('auction_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('auction_id')->constrained()->restrictOnDelete();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->string('status',24);
            $t->text('notes');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['auction_events','auctions','inventory_items','payments','loans'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
