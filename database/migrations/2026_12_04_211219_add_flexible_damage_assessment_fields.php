<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('damage_reports', function (Blueprint $table): void {
            $table->string('item_name', 191)->nullable()->after('unit_damage_item_id');
            $table->string('item_key', 191)->nullable()->after('item_name');
            $table->string('severity', 30)->nullable()->after('description');
            $table->text('assessment_explanation')->nullable()->after('severity');
            $table->decimal('proposed_amount', 10, 2)->nullable()->after('amount');
            $table->decimal('agreed_amount', 10, 2)->nullable()->after('proposed_amount');
            $table->string('settlement_status', 30)->default('Proposed')->after('agreed_amount');
            $table->unsignedInteger('settlement_recorded_by')->nullable()->after('resolved_by');
            $table->dateTime('settlement_recorded_at')->nullable()->after('settlement_recorded_by');

            $table->foreign('settlement_recorded_by')
                ->references('user_id')
                ->on('users')
                ->nullOnDelete();
            $table->unique(['booking_id', 'item_key']);
        });

        DB::table('damage_reports')
            ->orderBy('damage_id')
            ->chunkById(500, function ($reports): void {
                foreach ($reports as $report) {
                    DB::table('damage_reports')
                        ->where('damage_id', $report->damage_id)
                        ->update([
                            'item_name' => $report->description,
                            'item_key' => 'legacy:'.$report->damage_id,
                            'severity' => null,
                            'assessment_explanation' => null,
                            'proposed_amount' => null,
                            'agreed_amount' => null,
                            'settlement_status' => 'Proposed',
                        ]);
                }
            }, 'damage_id');

        Schema::create('damage_report_events', function (Blueprint $table): void {
            $table->increments('damage_report_event_id');
            $table->unsignedInteger('damage_id');
            $table->unsignedInteger('actor_id')->nullable();
            $table->string('event_type', 40);
            $table->json('before_state')->nullable();
            $table->json('after_state')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('damage_id')
                ->references('damage_id')
                ->on('damage_reports')
                ->cascadeOnDelete();
            $table->foreign('actor_id')
                ->references('user_id')
                ->on('users')
                ->nullOnDelete();
            $table->index(['damage_id', 'created_at']);
        });

        Schema::create('damage_report_evidence', function (Blueprint $table): void {
            $table->increments('evidence_id');
            $table->unsignedInteger('damage_id');
            $table->unsignedInteger('uploaded_by');
            $table->string('disk', 50)->default('local');
            $table->string('path', 500);
            $table->string('original_name', 255);
            $table->string('mime_type', 100);
            $table->unsignedInteger('size');
            $table->timestamps();

            $table->foreign('damage_id')
                ->references('damage_id')
                ->on('damage_reports')
                ->cascadeOnDelete();
            $table->foreign('uploaded_by')
                ->references('user_id')
                ->on('users')
                ->restrictOnDelete();
            $table->index('damage_id');
        });

        DB::table('damage_reports')
            ->orderBy('damage_id')
            ->chunkById(500, function ($reports): void {
                foreach ($reports as $report) {
                    DB::table('damage_report_events')->insert([
                        'damage_id' => $report->damage_id,
                        'actor_id' => $report->reported_by,
                        'event_type' => 'LegacyRecordImported',
                        'before_state' => null,
                        'after_state' => json_encode([
                            'item_name' => $report->item_name,
                            'description' => $report->description,
                            'severity' => null,
                            'proposed_amount' => null,
                            'agreed_amount' => null,
                            'settlement_status' => 'Proposed',
                        ], JSON_THROW_ON_ERROR),
                        'notes' => 'Historical damage record retained for reference. Its prior amount is not a new proposal or agreed settlement.',
                        'created_at' => now(),
                    ]);
                }
            }, 'damage_id');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('damage_report_evidence');
        Schema::dropIfExists('damage_report_events');

        Schema::table('damage_reports', function (Blueprint $table): void {
            $table->dropForeign(['settlement_recorded_by']);
            $table->dropUnique(['booking_id', 'item_key']);
            $table->dropColumn([
                'item_name',
                'item_key',
                'severity',
                'assessment_explanation',
                'proposed_amount',
                'agreed_amount',
                'settlement_status',
                'settlement_recorded_by',
                'settlement_recorded_at',
            ]);
        });
    }
};
