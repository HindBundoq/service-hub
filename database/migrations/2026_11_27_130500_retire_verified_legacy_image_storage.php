<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $sqlite = DB::getDriverName() === 'sqlite';
        // Preserve case-sensitive path comparison and NULL-safe timestamp equality.
        $portfolioPath = $sqlite ? 'i.path COLLATE BINARY = p.image COLLATE BINARY' : 'BINARY i.path = BINARY p.image';
        $reviewPath = $sqlite ? 'i.path COLLATE BINARY = r.image COLLATE BINARY' : 'BINARY i.path = BINARY r.image';
        $portfolioCreatedAt = $sqlite ? 'i.created_at IS p.created_at' : 'i.created_at <=> p.created_at';
        $reviewCreatedAt = $sqlite ? 'i.created_at IS r.created_at' : 'i.created_at <=> r.created_at';

        if (Schema::hasTable('portfolio_images')) {
            $missingPortfolio = DB::scalar("SELECT COUNT(*) FROM portfolio_images p WHERE NOT EXISTS (
                SELECT 1 FROM images i WHERE i.kind = 'portfolio' AND i.legacy_portfolio_id = p.id
                AND i.project_id = p.project_id AND {$portfolioPath}
                AND i.is_active = p.is_active AND {$portfolioCreatedAt})");
            if ($missingPortfolio) throw new RuntimeException('Portfolio image migration differs from its source.');
        }
        if (Schema::hasColumn('reviews', 'image')) {
            $missingReviews = DB::scalar("SELECT COUNT(*) FROM reviews r WHERE r.image IS NOT NULL AND r.image <> '' AND NOT EXISTS (
                SELECT 1 FROM images i WHERE i.kind = 'review' AND i.review_id = r.id
                AND {$reviewPath} AND i.is_active = r.is_active AND {$reviewCreatedAt})");
            if ($missingReviews) throw new RuntimeException('Review image migration differs from its source.');
            Schema::table('reviews', fn (Blueprint $table) => $table->dropColumn('image'));
        }
        Schema::dropIfExists('portfolio_images');
    }
};
