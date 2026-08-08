<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Activity (Tätigkeit) — die strukturierte Nachfolge des GBU-Freitexts `work_area`.
 * Je Betrieb (organization_entity_id, lose): die ZEILE der Soll-Matrix. Eine GBU
 * (RiskAssessment) gehört zu einer Tätigkeit; deren Gefährdungen → Vorsorge-Soll.
 * Personen (Employment) hängen an einer Tätigkeit und erben ihr Soll.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_activities', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('team_id')->index();
            $table->unsignedBigInteger('organization_entity_id')->nullable()->index(); // Betrieb (lose)
            $table->string('name');                     // z.B. "Schweißer"
            $table->string('kldb_code', 16)->nullable(); // KldB 2010 (optional, standardisierte Berufs-ID)
            $table->text('notes')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->unsignedBigInteger('created_by_user_id')->nullable();
            $table->timestamps();

            $table->index(['team_id', 'organization_entity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_activities');
    }
};
