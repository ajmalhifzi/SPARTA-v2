<?php
namespace App\Http\Controllers;

use App\Contracts\LogbookRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    public function __construct(private LogbookRepository $records) {}

    private function project(string $id): string
    {
        return ['pta-001'=>'projek-001','pta-002'=>'projek-002'][$id] ?? $id;
    }

    private function group(string $chapter): array
    {
        if ($chapter==='front') return ['Permulaan laporan',config('report.front'),1];
        if ($chapter==='end') return ['Akhir laporan',config('report.end'),2];
        if (preg_match('/^chapter-([1-5])$/',$chapter,$match)) {
            $number=(int)$match[1];
            $info=config("report.chapters.$number");
            return ['BAB '.$number.' · '.$info['title'],$info['sections'],$info['phase']];
        }
        abort(404);
    }

    public function index(string $project)
    {
        $project=$this->project($project);
        $record=$this->records->get($project,session('actor'));
        return view('pages.report',compact('record','project')+['page'=>'report','title'=>'Laporan']);
    }

    public function show(Request $request, string $project, string $chapter)
    {
        $project=$this->project($project);
        $record=$this->records->get($project,session('actor'));
        [$chapterTitle,$sections,$phase]=$this->group($chapter);
        $section=(string)$request->query('section',array_key_first($sections));
        abort_unless(array_key_exists($section,$sections),404);
        $title=$chapterTitle;
        return view('pages.report-editor',compact('record','project','chapter','chapterTitle','sections','section','phase','title')+['page'=>'report']);
    }

    public function save(Request $request, string $project, string $chapter)
    {
        $project=$this->project($project);
        $record=$this->records->get($project,session('actor'));
        [, $sections]=$this->group($chapter);
        $data=$request->validate(['section'=>['required',Rule::in(array_keys($sections))],'content'=>'nullable|string','images'=>'nullable|array','images.*'=>'image|mimes:jpg,jpeg,png|max:10240']);
        $section=$data['section'];
        abort_if($section==='cover',403);
        $owner=$section==='supervisor-declaration'?'supervisor':'student';
        abort_unless(session('actor.role')===$owner,403);
        $record['report']['content'][$section] = $owner === 'student'
            ? \App\Support\TextReview::studentEdit($request, $record, 'report-'.$section, $record['report']['content'][$section] ?? '', $data['content'] ?? '')
            : ($data['content'] ?? '');
        foreach ($data['images']??[] as $file) {
            $record['report']['images'][$section][]=['path'=>$file->store('demo-report/'.session()->getId().'/'.$project,'local'),'name'=>$file->getClientOriginalName()];
        }
        $this->records->save($project,session('actor'),$record);
        return redirect()->route('report.chapter',['project'=>$project,'chapter'=>$chapter,'section'=>$section])->with('success','Bahagian laporan disimpan dalam sesi pratonton ini.');
    }

    public function print(string $project)
    {
        $project=$this->project($project);
        $record=$this->records->get($project,session('actor'));
        return view('pages.report-print',compact('record','project')+['page'=>'report','title'=>'Cetak laporan']);
    }

    public function image(Request $request, string $project, string $chapter, string $section, int $index)
    {
        $project=$this->project($project);
        $record=$this->records->get($project,session('actor'));
        [, $sections]=$this->group($chapter);
        abort_unless(array_key_exists($section,$sections),404);
        $file=$record['report']['images'][$section][$index]??abort(404);
        abort_unless(Storage::disk('local')->exists($file['path']),404);
        return response()->file(Storage::disk('local')->path($file['path']),['X-Content-Type-Options'=>'nosniff','Cache-Control'=>'private, no-store']);
    }
}
