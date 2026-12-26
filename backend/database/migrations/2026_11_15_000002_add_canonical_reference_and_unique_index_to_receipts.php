<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use App\Models\Receipt;

class AddCanonicalReferenceAndUniqueIndexToReceipts extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // 1. Add canonical_reference column if not exists
        if (!Schema::hasColumn('receipts', 'canonical_reference')) {
            Schema::table('receipts', function (Blueprint $table) {
                $table->string('canonical_reference', 150)->nullable()->after('transaction_reference');
            });
        }

        // 2. Safely backfill existing canonical references
        $receipts = DB::table('receipts')
            ->whereNotNull('transaction_reference')
            ->where('transaction_reference', '!=', '')
            ->get();

        foreach ($receipts as $receipt) {
            $raw = trim($receipt->transaction_reference);
            if (class_exists(\Normalizer::class)) {
                $raw = \Normalizer::normalize($raw, \Normalizer::FORM_C) ?: $raw;
            }
            $canonical = mb_strtoupper(preg_replace('/\s+/', '', $raw));
            DB::table('receipts')->where('id', $receipt->id)->update([
                'canonical_reference' => $canonical,
            ]);
        }

        // 3. Collision Precondition Check: ensure no existing duplicates before applying unique constraint
        $collisions = DB::table('receipts')
            ->select('school_id', 'canonical_reference', DB::raw('count(*) as count'))
            ->whereNotNull('canonical_reference')
            ->groupBy('school_id', 'canonical_reference')
            ->havingRaw('count(*) > 1')
            ->get();

        if ($collisions->count() > 0) {
            throw new \RuntimeException(
                "MIGRATION PRECONDITION FAILED: Duplicate canonical references detected in receipts table. Collisions count: " . $collisions->count()
            );
        }

        // 4. Establish database-enforced unique constraint
        Schema::table('receipts', function (Blueprint $table) {
            $table->unique(['school_id', 'canonical_reference'], 'receipts_school_canonical_ref_unique');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasColumn('receipts', 'canonical_reference')) {
            Schema::table('receipts', function (Blueprint $table) {
                $table->dropUnique('receipts_school_canonical_ref_unique');
                $table->dropColumn('canonical_reference');
            });
        }
    }
}
