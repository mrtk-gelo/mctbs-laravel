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
        Schema::create('booking_stays', function (Blueprint $table) {
            $table->increments('booking_stay_id');
            $table->unsignedInteger('booking_id');
            $table->unsignedSmallInteger('position');
            $table->dateTime('check_in');
            $table->dateTime('check_out');
            $table->dateTime('checked_in_at')->nullable();
            $table->dateTime('checked_out_at')->nullable();
            $table->text('early_checkout_reason')->nullable();
            $table->timestamps();

            $table->foreign('booking_id')
                ->references('booking_id')
                ->on('bookings')
                ->cascadeOnDelete();
            $table->unique(['booking_id', 'position']);
            $table->index(['check_in', 'check_out']);
        });

        DB::table('bookings')
            ->select([
                'booking_id',
                'check_in',
                'check_out',
                'checked_in_at',
                'checked_out_at',
                'early_checkout_reason',
                'status',
                'created_at',
                'updated_at',
            ])
            ->orderBy('booking_id')
            ->chunkById(500, function ($bookings): void {
                $now = now();
                $rows = $bookings->map(function (object $booking) use ($now): array {
                    $checkedInAt = $booking->checked_in_at;
                    if ($checkedInAt === null && $booking->status === 'Checked-in') {
                        $checkedInAt = $booking->updated_at ?? $now;
                    }

                    return [
                        'booking_id' => $booking->booking_id,
                        'position' => 1,
                        'check_in' => $booking->check_in,
                        'check_out' => $booking->check_out,
                        'checked_in_at' => $checkedInAt,
                        'checked_out_at' => $booking->checked_out_at,
                        'early_checkout_reason' => $booking->early_checkout_reason,
                        'created_at' => $booking->created_at ?? $now,
                        'updated_at' => $booking->updated_at ?? $now,
                    ];
                })->all();

                if ($rows !== []) {
                    DB::table('booking_stays')->insert($rows);
                }
            }, 'booking_id');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('booking_stays');
    }
};
