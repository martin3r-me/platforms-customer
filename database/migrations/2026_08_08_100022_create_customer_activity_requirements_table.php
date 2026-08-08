<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ActivityRequirement — das Vorsorge-Soll einer Tätigkeit: Anlass (arbmedvv, morphMap) + Art.
 * EINE kuratierte Liste je Tätigkeit (Vorlage-geseedet, manuell editierbar, GBU übernehmbar).
 * TEMPORAL ab Tag 1: `valid_from`/`valid_until` — Entfernen = weichschließen (valid_until),
 * nicht löschen. „Aktuell" = valid_until IS NULL. Historie kann man nicht nachträglich erfinden.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_activity_requirements', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('team_id')->index();
            $table->unsignedBigInteger('activity_id')->index();       // Tätigkeit (lose)
            $table->string('occasion_type')->nullable();               // morphMap: 'arbmedvv_occasion'
            $table->unsignedBigInteger('occasion_id')->nullable();
            $table->string('care_type', 24)->default('mandatory');     // mandatory|offered|request|follow_up
            $table->string('source', 16)->default('manual');           // manual|template|gbu (Provenienz)
            $table->date('valid_from')->nullable();
            $table->date('valid_until')->nullable();                   // NULL = aktuell gültig
            $table->unsignedInteger('position')->default(0);
            $table->unsignedBigInteger('created_by_user_id')->nullable();
            $table->timestamps();

            $table->index(['activity_id', 'valid_until']);
            $table->index(['occasion_type', 'occasion_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_activity_requirements');
    }
};
