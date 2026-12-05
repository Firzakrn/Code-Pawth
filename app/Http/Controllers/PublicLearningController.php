<?php
namespace App\Http\Controllers;

use App\Models\LearningMaterial;
use App\Models\LearningEvaluation;
use App\Services\PublicLearning as PublicContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PublicLearningController extends Controller
{
    public function index(Request $request) {
        $filters=$request->validate(['q'=>'nullable|string|max:150','grade'=>'nullable|in:SD,SMP,SMA','type'=>'nullable|in:flashcard,artikel,foto,coding,matching,code_choice,flowchart']);
        $q=trim($filters['q']??''); $grade=$filters['grade']??null; $type=$filters['type']??null;
        $filter=function($query,$column) use($q,$grade,$type){
            if($grade)$query->where('level',$grade);
            if($type)$query->where($column,$type);
            if($q!=='')$query->where(fn($sub)=>$sub->where('title','like','%'.$q.'%')->orWhereHas('teacher',fn($t)=>$t->where('name','like','%'.$q.'%')));
            return $query->with('teacher:id,name')->latest();
        };
        $materials=$filter(PublicContent::materialQuery(),'type')->get()->filter(fn($m)=>PublicContent::materialVisible($m));
        $evaluations=$filter(PublicContent::evaluationQuery()->whereNull('public_material_id'),'template')->get();
        $items=$materials->concat($evaluations)->sortByDesc('updated_at')->values();
        return view('murid.belajar-mandiri',compact('items','q','grade','type'));
    }
    // Pemilik konten dapat mengelola evaluasi publik mandiri yang tidak terhubung materi.
    public function manage(Request $request) {
        $evaluations=LearningEvaluation::where('teacher_id',$request->user()->id)->where('visibility','public')->latest()->get();
        return view('guru.studio-konten.evaluasi.publik-list',compact('evaluations'));
    }
    public function history(Request $request) {
        $uid=$request->user()->id;
        $completions=DB::table('public_material_completions as c')->join('learning_materials as m','m.id','=','c.learning_material_id')->where('c.user_id',$uid)->where('m.visibility','public')->select('m.id','m.title','m.type','m.level','c.created_at')->latest('c.created_at')->get();
        $attempts=DB::table('public_evaluation_attempts as a')->join('learning_evaluations as e','e.id','=','a.learning_evaluation_id')->where('a.user_id',$uid)->where('e.visibility','public')->select('a.id','a.learning_evaluation_id','a.score','a.passing_score','a.passed','a.created_at','e.title','e.level','e.template')->latest('a.created_at')->get();
        $best=$attempts->groupBy('learning_evaluation_id')->map(fn($rows)=>$rows->max('score'));
        $cards=PublicContent::materialQuery()->where('type','flashcard')->whereIn('id',$completions->pluck('id'))->get()->filter(fn($m)=>PublicContent::materialVisible($m));
        return view('murid.riwayat-mandiri',compact('completions','attempts','best','cards'));
    }
}
