<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chapters', function (Blueprint $table) {
            $table->text('description')->nullable()->after('title');
        });

        $courseIds = DB::table('chapters')->distinct()->pluck('course_id');

        foreach ($courseIds as $courseId) {
            $used = [];
            $next = 1;
            $chapters = DB::table('chapters')
                ->where('course_id', $courseId)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            foreach ($chapters as $chapter) {
                $order = (int) $chapter->sort_order;

                if ($order < 1 || isset($used[$order])) {
                    while (isset($used[$next])) {
                        $next++;
                    }
                    $order = $next;
                    $next++;
                    DB::table('chapters')->where('id', $chapter->id)->update(['sort_order' => $order]);
                }

                $used[$order] = true;
            }
        }

        Schema::table('chapters', function (Blueprint $table) {
            $table->unique(['course_id', 'sort_order']);
        });

        Schema::table('videos', function (Blueprint $table) {
            $table->string('url', 2048)->nullable()->after('title');
        });

        Schema::table('pdf_files', function (Blueprint $table) {
            $table->string('type')->default('pdf')->after('title');
        });

        Schema::table('quizzes', function (Blueprint $table) {
            $table->unsignedInteger('duration_minutes')->default(10)->after('title');
            $table->unsignedInteger('full_mark')->default(100)->after('duration_minutes');
            $table->unsignedInteger('questions_count')->default(1)->after('full_mark');
        });
    }

    public function down(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            $table->dropColumn(['duration_minutes', 'full_mark', 'questions_count']);
        });

        Schema::table('pdf_files', function (Blueprint $table) {
            $table->dropColumn('type');
        });

        Schema::table('videos', function (Blueprint $table) {
            $table->dropColumn('url');
        });

        Schema::table('chapters', function (Blueprint $table) {
            $table->dropUnique(['course_id', 'sort_order']);
            $table->dropColumn('description');
        });
    }
};
