<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('books')) {
            Schema::table('books', function (Blueprint $table) {
                if (!Schema::hasColumn('books', 'isbn')) {
                    $table->string('isbn', 40)->nullable()->after('author');
                }
                if (!Schema::hasColumn('books', 'accession_no')) {
                    $table->string('accession_no', 40)->nullable()->after('isbn');
                }
            });
        }

        if (Schema::hasTable('book_requests')) {
            Schema::table('book_requests', function (Blueprint $table) {
                if (!Schema::hasColumn('book_requests', 'fine_amount')) {
                    $table->decimal('fine_amount', 10, 2)->default(0)->after('status');
                }
                if (!Schema::hasColumn('book_requests', 'fine_paid')) {
                    $table->boolean('fine_paid')->default(false)->after('fine_amount');
                }
                if (!Schema::hasColumn('book_requests', 'returned_at')) {
                    $table->timestamp('returned_at')->nullable()->after('fine_paid');
                }
            });
        }

        if (!Schema::hasTable('school_expenses')) {
            Schema::create('school_expenses', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id')->index();
                $table->string('category', 80);
                $table->string('title', 190);
                $table->string('vendor_name', 150)->nullable();
                $table->decimal('amount', 12, 2);
                $table->date('expense_date');
                $table->string('payment_method', 40)->default('bank_transfer');
                $table->string('reference_no', 100)->nullable();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('recorded_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('school_expenses');
        if (Schema::hasTable('book_requests')) {
            Schema::table('book_requests', function (Blueprint $table) {
                $cols = array_filter(['fine_amount', 'fine_paid', 'returned_at'], fn($c) => Schema::hasColumn('book_requests', $c));
                if ($cols) $table->dropColumn(array_values($cols));
            });
        }
        if (Schema::hasTable('books')) {
            Schema::table('books', function (Blueprint $table) {
                $cols = array_filter(['isbn', 'accession_no'], fn($c) => Schema::hasColumn('books', $c));
                if ($cols) $table->dropColumn(array_values($cols));
            });
        }
    }
};
