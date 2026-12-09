<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
class EskySeeder extends Seeder { public function run():void { foreach(['Ứng dụng CNTT cơ bản','Ứng dụng CNTT nâng cao','Tiếng Anh giao tiếp','Tiếng Trung giao tiếp','AI trong công tác văn phòng','Lập trình Python'] as $i=>$title) DB::table('courses')->updateOrInsert(['title'=>$title],['category'=>$i<2?'Tin học':($i<4?'Ngoại ngữ':'Công nghệ'),'description'=>'Nội dung chương trình, học phí và lịch học cần được Trung tâm cập nhật.','published'=>true,'updated_at'=>now(),'created_at'=>now()]); } }
