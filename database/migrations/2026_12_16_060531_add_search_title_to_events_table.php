<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('search_title')->default('');
        });
        DB::table('events')->orderBy('id')->chunkById(100, function ($events) {
            foreach ($events as $event) {
                DB::table('events')->where('id', $event->id)->update(['search_title' => Str::lower($event->title)]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn('search_title');
        });
    }
};
