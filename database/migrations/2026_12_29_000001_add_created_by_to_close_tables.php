<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tracabilite des horaires d'ouverture : ajoute created_by (id de l'utilisateur
 * back-office qui a modifie la plage) aux tables des horaires par application.
 * Idempotente : sans effet si la colonne existe deja.
 */
return new class extends Migration
{
    private array $tables = [
        'close_apps',
        'app_close_masters',
        'app_close_coms',
        'app_close_companies',
        'close_app_webs',
    ];

    public function up()
    {
        foreach ($this->tables as $table) {
            if (Schema::hasTable($table) && !Schema::hasColumn($table, 'created_by')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->unsignedBigInteger('created_by')->nullable()->after('description');
                });
            }
        }
    }

    public function down()
    {
        foreach ($this->tables as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'created_by')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->dropColumn('created_by');
                });
            }
        }
    }
};
