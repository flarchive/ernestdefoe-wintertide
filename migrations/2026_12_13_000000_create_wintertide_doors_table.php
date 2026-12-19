<?php

declare(strict_types=1);

use Flarum\Database\Migration;
use Illuminate\Database\Schema\Blueprint;

// One row per advent door and December, filled the first time a door may open. A door holds a
// discussion, or a tip when there was none to give it (or its discussion has since gone).
return Migration::createTable('wintertide_doors', function (Blueprint $table): void {
    $table->increments('id');
    $table->unsignedSmallInteger('year');
    $table->unsignedTinyInteger('day');
    $table->unsignedInteger('discussion_id')->nullable();
    $table->unsignedSmallInteger('tip')->default(0);

    $table->unique(['year', 'day']);
    $table->foreign('discussion_id')->references('id')->on('discussions')->nullOnDelete();
});
