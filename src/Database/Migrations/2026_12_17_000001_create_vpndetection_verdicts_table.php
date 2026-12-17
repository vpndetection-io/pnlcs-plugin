<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// One row per checkout or sign-up the add-on looked up, which its admin page lists (Verdicts).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vpndetection_verdicts', static function (Blueprint $table): void {
            $table->id();
            $table->string('kind', 10);
            $table->string('address', 45);
            $table->string('outcome', 10);
            $table->string('flags', 255)->default('');
            $table->string('provider', 255)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vpndetection_verdicts');
    }
};
