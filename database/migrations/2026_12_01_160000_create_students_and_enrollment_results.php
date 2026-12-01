<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('email')->unique();
            $table->foreignId('college_id')->nullable()->constrained()->restrictOnDelete();
            $table->timestamps();
        });

        foreach (DB::table('users')->where('role', 'student')->orderBy('id')->get() as $user) {
            DB::table('students')->insert([
                'user_id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'college_id' => $user->college_id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('enrollments')->whereIn('status', ['approved', 'pending'])->update(['status' => 'studying']);
        DB::table('enrollments')->where('status', 'rejected')->update(['status' => 'withdrawn']);
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
