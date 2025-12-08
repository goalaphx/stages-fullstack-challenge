<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class HashExistingPasswords extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        // Hash any plaintext passwords that don't look hashed yet
        $users = DB::table('users')->get();

        foreach ($users as $user) {
            $pwd = (string) $user->password;

            // Simple check: bcrypt hashes start with $2y$ or $2a$
            if (!str_starts_with($pwd, '$2y$') && !str_starts_with($pwd, '$2a$')) {
                DB::table('users')
                    ->where('id', $user->id)
                    ->update(['password' => Hash::make($pwd)]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down()
    {
        // no-op: do not attempt to revert hashed passwords
    }
}
