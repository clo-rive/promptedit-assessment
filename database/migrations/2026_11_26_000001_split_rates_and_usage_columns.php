<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Run the migrations. */
    public function up(): void
    {
        if (Schema::hasColumn('generations', 'rates_and_usage')) {
            Schema::table('generations', function (Blueprint $table): void {
                $table->json('rates')->nullable();
                $table->json('usage')->nullable();
            });

            DB::table('generations')
                ->select(['id', 'rates_and_usage'])
                ->whereNotNull('rates_and_usage')
                ->orderBy('id')
                ->each(function (object $generation): void {
                    $ratesAndUsage = json_decode((string) $generation->rates_and_usage, true);

                    if (! is_array($ratesAndUsage)) {
                        return;
                    }

                    DB::table('generations')
                        ->where('id', $generation->id)
                        ->update([
                            'rates' => isset($ratesAndUsage['rates'])
                                ? json_encode($ratesAndUsage['rates'])
                                : null,
                            'usage' => isset($ratesAndUsage['usage'])
                                ? json_encode($ratesAndUsage['usage'])
                                : null,
                        ]);
                });

            Schema::table('generations', function (Blueprint $table): void {
                $table->dropColumn('rates_and_usage');
            });

            return;
        }

        if (! Schema::hasColumn('generations', 'usage')) {
            Schema::table('generations', function (Blueprint $table): void {
                $table->json('usage')->nullable()->after('estimation_max');
            });
        }

        if (! Schema::hasColumn('generations', 'rates')) {
            Schema::table('generations', function (Blueprint $table): void {
                $table->json('rates')->nullable()->after('estimation_max');
            });
        }
    }

    /** Reverse the migrations. */
    public function down(): void
    {
        if (! Schema::hasColumn('generations', 'rates')) {
            return;
        }

        Schema::table('generations', function (Blueprint $table): void {
            $table->json('rates_and_usage')->nullable();
        });

        DB::table('generations')
            ->select(['id', 'rates', 'usage'])
            ->orderBy('id')
            ->each(function (object $generation): void {
                DB::table('generations')
                    ->where('id', $generation->id)
                    ->update([
                        'rates_and_usage' => json_encode([
                            'rates' => $generation->rates !== null
                                ? json_decode((string) $generation->rates, true)
                                : null,
                            'usage' => $generation->usage !== null
                                ? json_decode((string) $generation->usage, true)
                                : null,
                        ]),
                    ]);
            });

        Schema::table('generations', function (Blueprint $table): void {
            $table->dropColumn(['rates', 'usage']);
        });
    }
};
