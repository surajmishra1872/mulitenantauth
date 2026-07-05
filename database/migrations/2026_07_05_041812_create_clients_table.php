<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 'master' connection used so that this table always create in master db
        Schema::connection('master')->create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('client_code')->unique();
            $table->string('db_server');
            $table->string('db_port')->default('3306');
            $table->string('db_name');
            $table->string('db_user');
            $table->string('db_password')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::connection('master')->dropIfExists('clients');
    }
};