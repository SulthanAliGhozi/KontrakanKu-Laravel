<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. houses
        Schema::create('houses', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->string('name', 255);
            $table->text('address')->nullable();
            $table->string('invite_code', 32)->unique();
            $table->string('currency', 8)->default('IDR');
            $table->string('rules', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();
        });

        // 2. house_members
        Schema::create('house_members', function (Blueprint $table) {
            $table->id();
            $table->string('house_id', 255)->index();
            $table->string('user_id', 255)->index();
            $table->string('role', 255)->default('member');
            $table->string('status', 255)->default('active');
            $table->timestamp('joined_at')->useCurrent();
        });

        // 3. needs
        Schema::create('needs', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->string('house_id', 64)->index();
            $table->string('name', 128);
            $table->string('icon', 64)->default('package')->nullable();
            $table->string('category', 64)->default('Umum')->nullable();
            $table->string('color', 32)->default('#0284c7');
            $table->string('rotation_type', 32)->default('individual');
            $table->text('rotation_participants')->nullable();
            $table->text('current_duty_member_ids')->nullable();
            $table->string('status', 32)->default('AVAILABLE');
            $table->integer('average_consumption_days')->default(14);
            $table->string('unit', 32)->default('pcs');
            $table->text('notes')->nullable();
            $table->string('last_purchaser_id', 64)->nullable();
            $table->integer('last_amount')->default(0);
            $table->dateTime('last_purchased_at')->nullable();
            $table->dateTime('expected_depleted_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();
        });

        // 4. duty_logs
        Schema::create('duty_logs', function (Blueprint $table) {
            $table->id();
            $table->string('need_id', 64)->index();
            $table->string('house_id', 64)->index();
            $table->string('member_id', 64)->index();
            $table->string('action', 32)->default('EXECUTE');
            $table->text('notes')->nullable();
            $table->string('receipt_image', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();
        });

        // 5. purchases
        Schema::create('purchases', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->string('house_id', 64)->index();
            $table->string('need_id', 64)->index();
            $table->string('purchaser_id', 64)->index();
            $table->integer('amount');
            $table->integer('quantity')->default(1);
            $table->string('unit', 32)->default('pcs');
            $table->date('date');
            $table->text('notes')->nullable();
            $table->string('receipt_image', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();
        });

        // 6. expenses
        Schema::create('expenses', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->string('house_id', 64)->index();
            $table->string('title', 255);
            $table->integer('amount');
            $table->string('payer_id', 64)->index();
            $table->string('category', 64);
            $table->date('date');
            $table->string('split_type', 32)->default('EQUAL');
            $table->text('participants')->nullable();
            $table->string('status', 32)->default('OPEN')->index();
            $table->text('notes')->nullable();
            $table->string('receipt_image', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();
        });

        // 7. settlements
        Schema::create('settlements', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->string('house_id', 64)->index();
            $table->string('debtor_id', 64)->index();
            $table->string('creditor_id', 64)->index();
            $table->integer('amount');
            $table->string('status', 32)->default('PENDING')->index();
            $table->text('notes')->nullable();
            $table->string('receipt_image', 255)->nullable();
            $table->dateTime('confirmed_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();
        });

        // 8. wallet_transactions
        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('house_id', 64)->index();
            $table->string('actor_id', 64)->nullable()->index();
            $table->string('type', 32); // INCOME, EXPENSE
            $table->integer('amount');
            $table->string('description', 255);
            $table->string('category', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();
        });

        // 9. calendar_events
        Schema::create('calendar_events', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->string('house_id', 64)->index();
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->date('date')->index();
            $table->string('type', 32)->default('AGENDA'); // PURCHASE, AGENDA
            $table->string('color', 32)->default('#3b82f6');
            $table->string('creator_id', 64)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();
        });

        // 10. maintenance_tasks
        Schema::create('maintenance_tasks', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->string('house_id', 64)->index();
            $table->string('title', 255);
            $table->string('category', 64);
            $table->text('description')->nullable();
            $table->integer('cost_estimate')->default(0);
            $table->integer('actual_cost')->default(0);
            $table->string('status', 32)->default('OPEN')->index();
            $table->string('reporter_id', 64)->index();
            $table->string('assignee_id', 64)->nullable()->index();
            $table->date('date')->index();
            $table->dateTime('resolved_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();
        });

        // 11. electricity_meters
        Schema::create('electricity_meters', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->string('house_id', 64)->index();
            $table->string('name', 100);
            $table->string('meter_number', 32);
            $table->string('location', 100)->nullable();
            $table->integer('power_va')->default(1300);
            $table->decimal('tariff_per_kwh', 10, 2)->default(1444.70);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();
        });

        // 12. electricity_tokens
        Schema::create('electricity_tokens', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->string('house_id', 64)->index();
            $table->string('meter_id', 64)->nullable()->index();
            $table->string('purchaser_id', 64)->index();
            $table->string('meter_number', 32)->nullable();
            $table->string('token_code', 32);
            $table->integer('amount')->default(0);
            $table->decimal('kwh', 8, 2)->default(0.00);
            $table->date('date')->index();
            $table->string('notes', 255)->nullable();
            $table->string('receipt_image', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();
        });

        // 13. notifications
        Schema::create('notifications', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->string('house_id', 64)->index();
            $table->string('user_id', 64)->index();
            $table->string('type', 32)->default('SYSTEM');
            $table->string('title', 255);
            $table->text('message');
            $table->string('action_url', 255)->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();
        });

        // 14. announcements
        Schema::create('announcements', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->string('house_id', 64)->index();
            $table->string('creator_id', 64)->index();
            $table->string('title', 160);
            $table->text('content');
            $table->string('category', 32)->default('INFO'); // INFO, URGENT, RULE
            $table->boolean('is_pinned')->default(false);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();
        });

        // 15. house_contacts
        Schema::create('house_contacts', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->string('house_id', 64)->index();
            $table->string('name', 128);
            $table->string('role', 64);
            $table->string('phone', 32);
            $table->string('notes', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();
        });

        // 16. polls
        Schema::create('polls', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->string('house_id', 64)->index();
            $table->string('creator_id', 64)->index();
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->text('options');
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();
        });

        // 17. poll_votes
        Schema::create('poll_votes', function (Blueprint $table) {
            $table->id();
            $table->string('poll_id', 64)->index();
            $table->string('user_id', 64)->index();
            $table->integer('option_index');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['poll_id', 'user_id']);
        });

        // 18. personal_transactions
        Schema::create('personal_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 64)->unique();
            $table->string('user_id', 64)->index();
            $table->string('type', 32); // INCOME, EXPENSE
            $table->string('category', 64);
            $table->integer('amount');
            $table->string('wallet', 64)->default('Tunai / Cash')->nullable();
            $table->string('description', 255)->nullable();
            $table->text('notes')->nullable();
            $table->string('receipt_image', 255)->nullable();
            $table->date('transaction_date')->index();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();
        });

        // 19. realtime_events
        Schema::create('realtime_events', function (Blueprint $table) {
            $table->id();
            $table->string('house_id', 64)->index();
            $table->string('event_type', 64);
            $table->text('payload')->nullable();
            $table->string('created_by', 64)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        // 20. chores
        Schema::create('chores', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->string('house_id', 64)->index();
            $table->string('title', 128);
            $table->string('area', 64)->default('Umum');
            $table->integer('day_of_week')->default(1);
            $table->string('frequency', 32)->default('weekly'); // daily, weekly
            $table->string('assignee_id', 64)->nullable()->index();
            $table->string('status', 32)->default('PENDING'); // PENDING, COMPLETED, SKIPPED
            $table->integer('fine_amount')->default(5000);
            $table->string('photo_proof', 255)->nullable();
            $table->string('last_completed_by', 64)->nullable()->index();
            $table->dateTime('last_completed_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();
        });

        // 21. chore_logs
        Schema::create('chore_logs', function (Blueprint $table) {
            $table->id();
            $table->string('house_id', 64)->index();
            $table->string('chore_id', 64)->index();
            $table->string('user_id', 64)->index();
            $table->string('action', 32)->default('COMPLETED');
            $table->string('photo_proof', 255)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();
        });

        // 22. activities
        Schema::create('activities', function (Blueprint $table) {
            $table->string('id', 255)->primary();
            $table->string('house_id', 255)->index();
            $table->string('actor_id', 255);
            $table->string('action', 255);
            $table->string('entity_type', 255)->nullable();
            $table->string('entity_id', 255)->nullable();
            $table->string('metadata', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activities');
        Schema::dropIfExists('chore_logs');
        Schema::dropIfExists('chores');
        Schema::dropIfExists('realtime_events');
        Schema::dropIfExists('personal_transactions');
        Schema::dropIfExists('poll_votes');
        Schema::dropIfExists('polls');
        Schema::dropIfExists('house_contacts');
        Schema::dropIfExists('announcements');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('electricity_tokens');
        Schema::dropIfExists('electricity_meters');
        Schema::dropIfExists('maintenance_tasks');
        Schema::dropIfExists('calendar_events');
        Schema::dropIfExists('wallet_transactions');
        Schema::dropIfExists('settlements');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('purchases');
        Schema::dropIfExists('duty_logs');
        Schema::dropIfExists('needs');
        Schema::dropIfExists('house_members');
        Schema::dropIfExists('houses');
    }
};
