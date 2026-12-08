<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $mapping = [];
        foreach (DB::table('clients')->get() as $client) {
            $users = DB::table('users')->where('code', $client->number)->pluck('id');
            if ($users->count() !== 1) {
                throw new RuntimeException("Map legacy client {$client->id} to exactly one user by code before migrating.");
            }
            $mapping[$client->id] = $users->first();
        }
        $pairs = [];
        $validUsers = DB::table('users')->pluck('id')->flip();
        foreach (DB::table('discounts')->get() as $discount) {
            $userId = $discount->client_id ? ($mapping[$discount->client_id] ?? null) : $discount->user_id;
            if ($userId && ! $validUsers->has($userId)) {
                throw new RuntimeException('Resolve discounts referencing missing users before migrating.');
            }
            if ($userId && $discount->family_id) {
                $key = $userId.':'.$discount->family_id;
                if (isset($pairs[$key])) {
                    throw new RuntimeException('Resolve duplicate user/family discounts before migrating.');
                }
                $pairs[$key] = true;
            }
        }
        Schema::table('quotes', fn (Blueprint $table) => $table->dropForeign(['client_id']));
        Schema::table('discounts', function (Blueprint $table) {
            $table->dropForeign(['client_id']);
            $table->dropUnique(['client_id', 'family_id']);
        });
        DB::transaction(function () use ($mapping) {
            if ($mapping) {
                $cases = [];
                $bindings = [];
                foreach ($mapping as $clientId => $userId) {
                    $cases[] = 'WHEN ? THEN ?';
                    array_push($bindings, $clientId, $userId);
                }
                DB::update('UPDATE quotes SET client_id = CASE client_id '.implode(' ', $cases).' ELSE client_id END', $bindings);
            }
            foreach ($mapping as $clientId => $userId) {
                DB::table('discounts')->where('client_id', $clientId)->update(['user_id' => $userId]);
            }
            DB::table('discounts')->whereNotNull('user_id')->update(['client_id' => DB::raw('user_id')]);
        });
        Schema::table('quotes', fn (Blueprint $table) => $table->foreign('client_id')->references('id')->on('users')->restrictOnDelete());
        Schema::table('discounts', function (Blueprint $table) {
            $table->foreign('client_id')->references('id')->on('users')->cascadeOnDelete();
            $table->unique(['client_id', 'family_id']);
        });
    }

    public function down(): void
    {
        throw new RuntimeException('User client IDs cannot safely be converted back to legacy client IDs automatically.');
    }
};
