<?php

namespace Tests\Feature;

use App\Support\TextReview;
use Tests\TestCase;

class TextReviewTest extends TestCase
{
    public function test_feedback_tracks_student_edits_and_enforces_ownership(): void
    {
        config(['logbook.demo'=>true]);
        $this->withoutVite();
        $student = ['id'=>'student-1','role'=>'student','name'=>'Aisyah'];
        $sv = ['id'=>'supervisor-1','role'=>'supervisor','name'=>'Faridah'];
        $base = '/projek/projek-001/';
        foreach (['proposal-2'=>['proposal',2], 'report-1.1'=>['report/chapter-1','1.1']] as $key=>[$path,$section]) {
            $text = "😀 A\nbeta beta";
            $this->withSession(['actor'=>$student])->post($base.$path, compact('text','section')+['content'=>$text])->assertRedirect();
            $note = ['id'=>'57c09959-9241-4894-894c-112877e2475b','start'=>10,'quote'=>'beta','comment'=>'Ganti dengan istilah khusus.'];
            $payload = ['revision'=>TextReview::revision($text, []),'notes'=>[$note]];
            $url = $base.'text-review/'.$key;
            $this->putJson($url,$payload)->assertForbidden();
            $saved=$this->withSession(['actor'=>$sv])->putJson($url,$payload)->assertOk()->json();
            $this->putJson($url,$payload)->assertStatus(409);
            $this->withSession(['actor'=>$student])->get($base.$path.'?section='.$section)->assertSee($note['comment']);
            $shifted='X'.$text;
            $this->post($base.$path,['section'=>$section,'content'=>$shifted,'review_state'=>[$key=>json_encode(['revision'=>$saved['revision'],'positions'=>[$note['id']=>11]])]])->assertRedirect();
            $stored=session('demo_records.projek-001')['reviews'][$key];
            $this->assertSame(11,$stored[0]['start']);
            $this->post($base.$path,['section'=>$section,'content'=>substr($shifted,0,-1),'review_state'=>[$key=>json_encode(['revision'=>TextReview::revision($shifted,$stored),'positions'=>[]])]])->assertRedirect();
            $this->assertSame([],session('demo_records.projek-001')['reviews'][$key]);
        }
    }
}
