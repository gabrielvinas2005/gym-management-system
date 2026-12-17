<?php

declare(strict_types=1);

use App\Enums\GymClassStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gym_classes', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('trainer_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('starts_at')->index();
            $table->unsignedInteger('duration_minutes')->default(60);
            $table->unsignedInteger('capacity');
            $table->string('location')->nullable();
            $table->string('status')->default(GymClassStatus::Scheduled->value)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gym_classes');
    }
};
