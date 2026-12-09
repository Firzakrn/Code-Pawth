<?php
namespace App\Http\Controllers;

use App\Models\LearningMaterial;
use App\Models\LearningEvaluation;
use App\Models\LearningLevel;
use App\Services\ClassLearningProgress as Progress;
use App\Services\PublicLearning as PublicContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClassLearningResultController extends Controller
{
    private function authorizeContent(Request $request, $content): LearningLevel
    {
        $user=$request->user();
        abort_unless($user->role==='murid' && $content->status==='published' && $content->learning_class_id && $content->learning_level_id && $user->joinedClasses()->where('learning_classes.id',$content->learning_class_id)->where('learning_classes.teacher_id',$content->teacher_id)->exists(),403);
        return Progress::assertUnlocked($content, $user->id);
    }
    public function complete(Request $request, LearningMaterial $material)
    {
        if ($material->visibility === 'public') {
            abort_unless($request->user()->role==='murid' && PublicContent::materialVisible($material),403);
            DB::table('public_material_completions')->insertOrIgnore(['user_id'=>$request->user()->id,'learning_material_id'=>$material->id,'created_at'=>now(),'updated_at'=>now()]);
            $evaluation=PublicContent::linkedEvaluation($material);
            return response()->json(['next_url'=>$evaluation?route('evaluasi.kelas.show',$evaluation):route('murid.mandiri.history'), 'completed'=>!$evaluation, 'next_activity_url'=>$evaluation?route('evaluasi.kelas.show',$evaluation):null, 'next_activity_label'=>$evaluation?'Lanjut ke Evaluasi':null]);
        }
        $level=$this->authorizeContent($request,$material);
        DB::table('class_material_completions')->insertOrIgnore(['user_id'=>$request->user()->id,'learning_material_id'=>$material->id,'created_at'=>now(),'updated_at'=>now()]);
        $uid=$request->user()->id;
        [$materials,$evaluations]=Progress::contents($level);
        $state=Progress::state($materials,$evaluations,$uid);
        $map=route('murid.peta-level',['class_id'=>$level->learning_class_id]);
        $currentNext=Progress::nextUrl($level,$uid);
        $nextActivity=$currentNext!==$map ? $currentNext : null;
        // Saat mengulang materi pada level gabungan, tetap buka evaluasi level ini.
        // Pencapaian lama tidak dihapus atau diturunkan.
        if (!$nextActivity && $state['completed']) {
            $evaluation=$evaluations->first(fn($item)=>in_array($item->template,['matching','code_choice','flowchart'],true));
            if ($evaluation) $nextActivity=route('evaluasi.kelas.show',$evaluation);
        }
        $nextLevel=!$nextActivity && $state['completed'] && $state['stars']>=2 ? Progress::nextLevelUrl($level,$uid) : null;
        return response()->json(['next_url'=>$nextActivity ?? $nextLevel ?? $map, 'completed'=>$state['completed'], 'stars'=>$state['stars'], 'next_level_url'=>$nextLevel, 'next_activity_url'=>$nextActivity, 'next_activity_label'=>$nextActivity ? ($state['done_materials']->count()<$materials->count()?'Lanjut ke Materi':'Lanjut ke Evaluasi') : null]);
    }
    public function submit(Request $request, LearningEvaluation $evaluation)
    {
        $uid=$request->user()->id;
        $public=$evaluation->visibility==='public';
        if ($public) {
            abort_unless($request->user()->role==='murid' && PublicContent::evaluationVisible($evaluation),403);
            if ($evaluation->public_material_id) abort_unless(PublicContent::materialDone($uid,$evaluation->public_material_id),422,'Selesaikan materi terlebih dahulu.');
        } else {
            $level=$this->authorizeContent($request,$evaluation);
            [$materials,$evaluations]=Progress::contents($level);
            abort_unless(Progress::state($materials,$evaluations,$uid)['done_materials']->count()===$materials->count(),422,'Selesaikan materi pada level ini terlebih dahulu.');
        }
        $data=$request->validate(['answers'=>['present','array','max:100']]);
        $answers=$data['answers'];
        $questions=$evaluation->content['questions']??[];
        $score=0; $pending=false;
        switch($evaluation->template){
            case 'matching':
                $questions=array_values(array_filter($questions,fn($q)=>trim((string)($q['left']??''))!=='' && trim((string)($q['right']??''))!==''));
                abort_if(count($questions)<2,422,'Pasangan belum lengkap.');
                $used=[]; $correct=0;
                for($i=1;$i<=count($questions);$i++){
                    $value=$answers[$i]??null;
                    if($value===null)continue;
                    abort_unless(is_scalar($value)&&ctype_digit((string)$value)&&(int)$value>=1&&(int)$value<=count($questions)&&!in_array((int)$value,$used,true),422,'Pasangan tidak valid.');
                    $used[]=(int)$value; if((int)$value===$i)$correct++;
                }
                $score=(int)round(100*$correct/count($questions)); break;
            case 'code_choice':
                $questions=array_values(array_filter($questions,fn($q)=>is_array($q)&&trim((string)($q['prompt']??''))!==''));
                $earned=0;$total=0;
                foreach($questions as $i=>$q){
                    $points=max(1,min(100,(int)($q['points']??10)));$total+=$points;
                    $answer=$answers[$i]??null;
                    if(($q['type']??'')==='essay'){
                        abort_unless($answer===null || (is_string($answer)&&strlen($answer)<=40000),422,'Uraian tidak valid.');
                        // Uraian mendapat 50% bobot sebagai poin partisipasi, kosong 0.
                        // Tidak menunggu koreksi guru; skor akhir tetap dihitung di server.
                        if(preg_match('/\S/u', (string)$answer) === 1)$earned += $points / 2;
                        continue;
                    }
                    if($answer===null)continue;
                    abort_unless(is_array($answer)&&count($answer)<=4&&collect($answer)->every(fn($a)=>is_scalar($a)&&in_array((string)$a,['0','1','2','3'],true)),422,'Jawaban quiz tidak valid.');
                    $keys=array_values(array_unique(array_map('strval',$q['correct_answers']??[])));sort($keys);
                    $actual=array_values(array_unique(array_map('strval',$answer)));sort($actual);
                    if($keys && $keys===$actual)$earned+=$points;
                }
                abort_if(!$total,422,'Quiz belum memiliki soal.');$score=(int)round(100*$earned/$total);break;
            case 'flowchart':
                $actual=$this->canonicalGraph($answers['graph']??null);
                $expected=$this->canonicalGraph($questions[0]['flowchart_json']??null);
                abort_unless($actual && $expected,422,'Diagram atau kunci guru tidak valid.');
                $pending=$actual!==$expected; $score=$pending?0:100;break;
            default: abort(422,'Template belum didukung.');
        }
        $pass=(int)$evaluation->passing_score;
        if ($public) {
            // Flowchart publik dinilai dengan kecocokan struktur acuan; tidak ada koreksi guru.
            if ($evaluation->template==='flowchart') $pending=false;
            abort_if($pending,422,'Soal publik tidak mendukung koreksi manual.');
            $passed=$score >= $pass;
            $id=DB::table('public_evaluation_attempts')->insertGetId(['user_id'=>$uid,'learning_evaluation_id'=>$evaluation->id,'answers'=>json_encode($answers,JSON_THROW_ON_ERROR),'score'=>$score,'passing_score'=>$pass,'passed'=>$passed,'created_at'=>now(),'updated_at'=>now()]);
            return response()->json(['attempt_id'=>$id,'score'=>$score,'pending'=>false,'passed'=>$passed,'completed'=>$passed,'stars'=>PublicContent::stars($score,$pass),'next_url'=>route('murid.mandiri.history'),'review'=>$evaluation->template==='code_choice'?array_map(fn($q)=>['keys'=>$q['correct_answers']??[],'explanation'=>$q['explanation']??''],$questions):[]]);
        }
        $passed=!$pending && $score>=$pass;
        $id=DB::table('class_evaluation_attempts')->insertGetId(['user_id'=>$uid,'learning_evaluation_id'=>$evaluation->id,'answers'=>json_encode($answers,JSON_THROW_ON_ERROR),'score'=>$pending?null:$score,'passing_score'=>$pass,'passed'=>$passed,'status'=>$pending?'pending':'graded','created_at'=>now(),'updated_at'=>now()]);
        $state=Progress::state($materials,$evaluations,$uid);
        return response()->json(['attempt_id'=>$id,'score'=>$pending?null:$score,'pending'=>$pending,'passed'=>$passed,'completed'=>$state['completed'],'stars'=>$state['stars'],'next_level_url'=>$passed && $state['completed'] && $state['stars'] >= 2 ? Progress::nextLevelUrl($level,$uid) : null,'next_url'=>$passed?Progress::nextUrl($level,$uid):route('murid.peta-level',['class_id'=>$level->learning_class_id]),'review'=>$evaluation->template==='code_choice'?array_map(fn($q)=>['keys'=>$q['correct_answers']??[],'explanation'=>$q['explanation']??''],$questions):[]]);
    }
    // Bandingkan struktur dan label, bukan posisi atau ID buatan browser. Solusi lain diperiksa guru.
    private function canonicalGraph($graph): ?array
    {
        if(is_string($graph))$graph=json_decode($graph,true);
        if(!is_array($graph)||!is_array($graph['nodes']??null)||!is_array($graph['edges']??null)||count($graph['nodes'])>100||count($graph['edges'])>200)return null;
        $nodes=[];$starts=[];$ends=[];$edges=[];
        foreach($graph['nodes'] as $n){
            if(!is_array($n)||!is_string($n['id']??null)||!is_string($n['type']??null)||!is_string($n['label']??null)||strlen($n['label'])>2000||isset($nodes[$n['id']]))return null;
            if(!in_array($n['type'],['start','end','process','input','output','decision','document','subprocess','connector'],true))return null;
            $nodes[$n['id']]=[$n['type'],trim($n['label'])]; if($n['type']==='start')$starts[]=$n['id'];if($n['type']==='end')$ends[]=$n['id'];
        }
        if(count($starts)!==1||count($ends)!==1)return null;
        foreach($graph['edges'] as $e){
            if(!is_array($e)||!is_string($e['source']??null)||!is_string($e['target']??null)||!isset($nodes[$e['source']],$nodes[$e['target']])||!is_string($e['label']??''))return null;
            $label=strtolower(trim($e['label']??''));$label=match($label){'true'=>'ya','false'=>'tidak',default=>$label};
            if(isset($edges[$e['source']][$label]))return null;
            $edges[$e['source']][$label]=$e['target'];
        }
        $ids=[];$result=[];$visiting=[];$invalid=false;
        $walk=function($id)use(&$walk,&$ids,&$result,&$visiting,&$invalid,$nodes,$edges){
            if(isset($visiting[$id])){$invalid=true;return 0;}
            if(isset($ids[$id]))return $ids[$id];
            $index=count($ids);$ids[$id]=$index;$visiting[$id]=true;$out=$edges[$id]??[];ksort($out);
            $type=$nodes[$id][0];
            if(($type==='end'&&$out)||($type==='decision'&&array_keys($out)!==['tidak','ya'])||(!in_array($type,['end','decision'],true)&&count($out)!==1))$invalid=true;
            $links=[];foreach($out as $label=>$target)$links[]=[$label,$walk($target)];
            $result[$index]=[$nodes[$id],$links];unset($visiting[$id]);return $index;
        };
        $walk($starts[0]);if($invalid||count($ids)!==count($nodes))return null;ksort($result);return array_values($result);
    }
    public function grade(Request $request, int $attempt)
    {
        $data=$request->validate(['score'=>['required','integer','min:0','max:100']]);
        $record=DB::table('class_evaluation_attempts as a')->join('learning_evaluations as e','e.id','=','a.learning_evaluation_id')->where('a.id',$attempt)->where('e.teacher_id',$request->user()->id)->whereExists(fn($q)=>$q->selectRaw('1')->from('learning_classes as c')->whereColumn('c.id','e.learning_class_id')->where('c.teacher_id',$request->user()->id))->select('a.*')->first();
        abort_unless($record && $request->user()->role==='guru',403);
        DB::table('class_evaluation_attempts')->where('id',$attempt)->where('status','pending')->update(['score'=>$data['score'],'passed'=>$data['score'] >= $record->passing_score,'status'=>'graded','updated_at'=>now()]);
        return back()->with('success','Nilai berhasil disimpan.');
    }
}
