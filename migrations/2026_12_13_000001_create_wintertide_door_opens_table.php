<?php

declare(strict_types=1);

use Flarum\Database\Migration;
use Illuminate\Database\Schema\Blueprint;

// The doors a member opened, so their calendar looks the same on every device.
return Migration::createTable('wintertide_door_opens', function (Blueprint $table): void {
    $table->increments('id');
    $table->unsignedInteger('door_id');
    $table->unsignedInteger('user_id');
    $table->dateTime('created_at');

    $table->unique(['user_id', 'door_id']);
    $table->foreign('door_id')->references('id')->on('wintertide_doors')->cascadeOnDelete();
    $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
});
