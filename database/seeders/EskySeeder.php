<?php

namespace Database\Seeders;

use App\Support\BasicComputingCourse;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EskySeeder extends Seeder
{
    public function run(): void
    {
        foreach ([BasicComputingCourse::TITLE, 'Ứng dụng CNTT nâng cao', 'Tiếng Anh giao tiếp', 'Tiếng Trung giao tiếp', 'AI trong công tác văn phòng', 'Lập trình Python'] as $i => $title) {
            if (DB::table('courses')->where('title', $title)->exists()) {
                continue;
            }
            DB::table('courses')->insert(['title' => $title, 'category' => $i < 2 ? 'Tin học' : ($i < 4 ? 'Ngoại ngữ' : 'Công nghệ'),
                'description' => $i === 0 ? BasicComputingCourse::DESCRIPTION : 'Nội dung chương trình, học phí và lịch học cần được Trung tâm cập nhật.',
                'published' => true, 'updated_at' => now(), 'created_at' => now()]);
        }
    }
}
