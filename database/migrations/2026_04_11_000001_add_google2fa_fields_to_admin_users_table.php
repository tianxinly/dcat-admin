<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddGoogle2faFieldsToAdminUsersTable extends Migration
{
    public function getConnection()
    {
        return $this->config('database.connection') ?: config('database.default');
    }

    public function config($key)
    {
        return config('admin.' . $key);
    }

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table($this->config('database.users_table'), function (Blueprint $table) {
            $table->boolean('google2fa_enabled')->default(false)->after('remember_token');
            // Stored value is encrypted (see Administrator::setGoogle2faSecretAttribute),
            // so it can be much longer than the plain Base32 secret.
            $table->string('google2fa_secret', 500)->nullable()->after('google2fa_enabled');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table($this->config('database.users_table'), function (Blueprint $table) {
            $table->dropColumn(['google2fa_enabled', 'google2fa_secret']);
        });
    }
}
