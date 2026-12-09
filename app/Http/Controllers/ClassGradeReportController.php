<?php
namespace App\Http\Controllers;

use App\Models\LearningLevel;
use App\Services\ClassLearningProgress as Progress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClassGradeReportController extends Controller
{
    public function index(Request $request)
    {
        $classes=$request->user()->teachingClasses()->where('join_code','!=','DEMOPWT')->with(['students'=>fn($query)=>$query->select('users.id','users.name')])->orderBy('name')->get();
        $classId=$request->query('class_id');
        if($classId!==null && $classId!=='')abort_unless(is_scalar($classId)&&$classes->contains('id',(int)$classId),404);
        $rows=collect();
        foreach($classes as $class){
            if($classId && (int)$classId!==$class->id)continue;
            foreach(LearningLevel::where('teacher_id',$request->user()->id)->where('learning_class_id',$class->id)->orderBy('position')->get() as $level){
                $row=$this->levelRow($class,$level);
                if($row!==null)$rows->push($row);
            }
        }
        // Summary counts unique students, including enrolled students with no attempts.
        $scopeClasses = $classes->filter(fn($class) => !$classId || (int)$classId === $class->id);
        $enrolled = $scopeClasses->flatMap(fn($class) => $class->students)->unique('id')->count();
        $studentScores = $rows->flatMap(fn($row) => $row['students'])
            ->filter(fn($student) => $student['state']['score'] !== null)
            ->groupBy('id')->map(fn($records) => $records->avg('state.score'));
        $passedCount = $studentScores->filter(fn($score) => $score >= 75)->count();
        $summary = [
            'graded_levels' => $rows->filter(fn($row) => $row['graded'] > 0)->count(),
            'average' => $studentScores->isEmpty() ? null : round($studentScores->avg(), 1),
            'passed_percent' => $enrolled ? round(100 * $passedCount / $enrolled, 1) : 0,
            'guidance' => $studentScores->filter(fn($score) => $score < 75)->count(),
        ];
        if ($request->query('format') === 'csv') return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w'); fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Level','Topik','Kelas','Jenjang','Evaluasi','Siswa mengerjakan','Jumlah siswa','Progres (%)','Skor rata-rata','Status'], ',', '"', '');
            $safe = fn($s) => preg_match('/^[=+\-@\t\r\n]/', ltrim((string)$s, ' ')) ? "'".$s : $s;
            foreach ($rows as $r) fputcsv($out, [$r['level']->position,$safe($r['level']->title),$safe($r['class']->name),$safe($r['class']->level),$safe($r['evaluations']->pluck('title')->implode(', ') ?: 'Materi saja'),$r['submitted'],$r['students']->count(),$r['submission_percent'],$r['average'],$r['report_status']], ',', '"', '');
            fclose($out);
        }, 'rekap-level.csv', ['Content-Type'=>'text/csv; charset=UTF-8']);
        return view('guru.rekap-nilai-kelas', compact('classes','rows','classId','summary'));
    }

    public function show(Request $request, int $class, int $level)
    {
        $classroom=$request->user()->teachingClasses()->where('join_code','!=','DEMOPWT')->with(['students'=>fn($query)=>$query->select('users.id','users.name')])->findOrFail($class);
        $learningLevel=LearningLevel::where('teacher_id',$request->user()->id)->where('learning_class_id',$classroom->id)->findOrFail($level);
        $r=$this->levelRow($classroom,$learningLevel);
        abort_if($r===null,404);
        return view('guru.detail-nilai-level',compact('r'));
    }

    private function levelRow($class, LearningLevel $level): ?array
    {
        [$materials,$evaluations]=Progress::contents($level);
        if($materials->isEmpty()&&$evaluations->isEmpty())return null;
        $attempts=DB::table('class_evaluation_attempts')->whereIn('learning_evaluation_id',$evaluations->pluck('id'))->whereIn('user_id',$class->students->pluck('id'))->orderByDesc('id')->get()->groupBy('user_id');
        $students=$class->students->sortBy('name')->map(function($student)use($materials,$evaluations,$attempts){
            $state=Progress::state($materials,$evaluations,$student->id);
            return ['id'=>$student->id,'name'=>$student->name,'state'=>$state,'attempts'=>$attempts->get($student->id,collect())];
        });
        $scores=$students->pluck('state.score')->filter(fn($s)=>$s!==null);
        // Submitted is different from passed: pending and failed attempts count as work.
        $submitted = $students->filter(function ($student) use ($evaluations) {
            if ($evaluations->isEmpty()) return $student['state']['completed'];
            return $evaluations->every(fn($evaluation) => $student['attempts']->contains('learning_evaluation_id', $evaluation->id));
        })->count();
        $total = $students->count();
        $average = $scores->isEmpty() ? null : round($scores->avg(), 1);
        $pending = $students->sum('state.pending');
        $status = match (true) {
            $total === 0 => 'Belum ada siswa',
            $submitted === 0 => 'Belum mengerjakan',
            $submitted < $total => 'Sedang berjalan',
            $pending > 0 => 'Menunggu koreksi',
            $evaluations->isEmpty() => 'Tuntas',
            $scores->count() < $total => 'Menunggu nilai',
            $scores->avg() >= 75 => 'Tuntas',
            default => 'Perlu Bimbingan',
        };
        return ['class'=>$class,'level'=>$level,'evaluations'=>$evaluations,'materials'=>$materials,'students'=>$students,'average'=>$average,'completed'=>$students->where('state.completed',true)->count(),'graded'=>$scores->count(),'pending'=>$pending,'submitted'=>$submitted,'submission_percent'=>$total ? round(100*$submitted/$total, 1) : 0,'report_status'=>$status];
    }
}
