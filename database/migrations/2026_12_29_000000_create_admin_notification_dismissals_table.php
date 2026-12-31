<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_notification_dismissals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->constrained('admins')->cascadeOnDelete();
            $table->string('notification_type', 20);
            $table->unsignedBigInteger('notification_id');
            $table->timestamp('dismissed_at');
            $table->timestamps();

            $table->unique(
                ['admin_id', 'notification_type', 'notification_id'],
                'admin_notification_dismissal_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_notification_dismissals');
    }
};
