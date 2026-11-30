<?php

use App\Enums\BookingStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const MAP = [
        'pending' => 'pending',
        'accepted' => 'confirmed',
        'approved' => 'confirmed',
        'awaiting_payment' => 'confirmed',
        'awaiting_deposit' => 'confirmed',
        'paid' => 'confirmed',
        'confirmed' => 'confirmed',
        'on_the_way' => 'on_the_way',
        'arrived' => 'in_progress',
        'in_progress' => 'in_progress',
        'completed' => 'completed',
        'ended' => 'completed',
        'closed' => 'completed',
        'cancelled' => 'cancelled',
        'expired' => 'cancelled',
        'rejected' => 'rejected',
        'refunded' => 'refunded',
        'objection_pending' => 'disputed',
        'dispute_under_review' => 'disputed',
        'disputed' => 'disputed',
    ];

    private const LEGACY_VALUES = [
        'pending',
        'accepted',
        'approved',
        'awaiting_payment',
        'awaiting_deposit',
        'paid',
        'confirmed',
        'on_the_way',
        'arrived',
        'in_progress',
        'completed',
        'ended',
        'closed',
        'cancelled',
        'expired',
        'rejected',
        'refunded',
        'objection_pending',
        'dispute_under_review',
        'disputed',
    ];

    public function up(): void
    {
        $unknown = DB::table('bookings')->distinct()->pluck('status')
            ->reject(fn ($status) => array_key_exists($status, self::MAP))
            ->values()
            ->all();

        if ($unknown !== []) {
            throw new \RuntimeException('Unknown booking statuses: '.implode(', ', $unknown));
        }

        Schema::table('bookings', function (Blueprint $table) {
            $table->string('legacy_status')->nullable()->after('status');
        });

        DB::table('bookings')->update(['legacy_status' => DB::raw('status')]);

        Schema::table('bookings', function (Blueprint $table) {
            $table->string('status')->default('pending')->change();
        });

        DB::table('bookings')->update(['status' => DB::raw($this->caseExpression(self::MAP))]);

        Schema::table('bookings', function (Blueprint $table) {
            $table->enum('status', BookingStatus::values())->default(BookingStatus::Pending->value)->change();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('status')->default('pending')->change();
        });

        $fallback = [
            'pending' => 'pending',
            'confirmed' => 'confirmed',
            'on_the_way' => 'on_the_way',
            'in_progress' => 'in_progress',
            'completed' => 'completed',
            'cancelled' => 'cancelled',
            'rejected' => 'rejected',
            'refunded' => 'refunded',
            'disputed' => 'objection_pending',
        ];

        DB::table('bookings')->update([
            'status' => DB::raw('COALESCE(legacy_status, '.$this->caseExpression($fallback).')'),
        ]);

        Schema::table('bookings', function (Blueprint $table) {
            $table->enum('status', self::LEGACY_VALUES)->default('pending')->change();
            $table->dropColumn('legacy_status');
        });
    }

    private function caseExpression(array $map): string
    {
        $cases = collect($map)->map(
            fn (string $target, string $source) => "WHEN '".addslashes($source)."' THEN '".addslashes($target)."'"
        )->implode(' ');

        return "CASE status $cases ELSE status END";
    }
};
