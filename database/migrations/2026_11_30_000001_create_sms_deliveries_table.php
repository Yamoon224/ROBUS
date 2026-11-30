<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('sms_deliveries', function (Blueprint $table) {
            $table->id();
            $table->string('uid')->nullable()->index();
            $table->string('recipient', 32);
            $table->text('message');
            $table->string('sender', 32);
            $table->text('api_token');
            $table->string('fallback_sender', 32)->nullable();
            // pending | delivered | failed | fallback_sent | gave_up
            $table->string('status', 20)->default('pending')->index();
            $table->string('provider_status')->nullable();
            $table->unsignedTinyInteger('checks')->default(0);
            $table->boolean('is_fallback')->default(false);
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('sms_deliveries');
    }
};
