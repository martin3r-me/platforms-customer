<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Eine Gefährdungsbeurteilung gehört (optional) zu einer Tätigkeit — die GBU wird damit
 * tätigkeitsbezogen (§5 ArbSchG). `work_area` (Freitext) bleibt als Alt-Label erhalten.
 * LOSE Referenz (kein DB-FK, wie alle Cross-Bezüge).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_risk_assessments', function (Blueprint $table) {
            $table->unsignedBigInteger('activity_id')->nullable()->after('work_area')->index();
        });
    }

    public function down(): void
    {
        Schema::table('customer_risk_assessments', function (Blueprint $table) {
            $table->dropColumn('activity_id');
        });
    }
};
