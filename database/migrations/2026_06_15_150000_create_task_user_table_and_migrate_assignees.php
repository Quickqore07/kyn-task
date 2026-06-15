<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unique(['task_id', 'user_id']);
            $table->timestamps();
        });

        $tasks = DB::table('tasks')->whereNotNull('assign_to')->get(['id', 'assign_to']);

        foreach ($tasks as $task) {
            DB::table('task_user')->insert([
                'task_id' => $task->id,
                'user_id' => $task->assign_to,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropForeign(['assign_to']);
            $table->dropColumn('assign_to');
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->foreignId('assign_to')->nullable()->after('updated_by')->constrained('users')->nullOnDelete();
        });

        $assignments = DB::table('task_user')
            ->select('task_id', DB::raw('MIN(user_id) as user_id'))
            ->groupBy('task_id')
            ->get();

        foreach ($assignments as $assignment) {
            DB::table('tasks')
                ->where('id', $assignment->task_id)
                ->update(['assign_to' => $assignment->user_id]);
        }

        Schema::dropIfExists('task_user');
    }
};
