<?php

namespace Tests\Feature;

use App\Models\CallEntry;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OpportunityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->parse('2027-01-05 10:00:00'));
        Storage::fake('local');
        Notification::fake();
        config(['saymha.require_staff_2fa'=>false,'services.paystack.secret'=>'sk_test_x','calls.essay_approved'=>false]);
    }

    public function test_pages_documents_and_login(): void
    {
        $this->get('/opportunities')->assertOk()->assertSee('/opportunities/fellowship');
        $this->get('/opportunities/volunteer')->assertOk()->assertSee('forms.gle/5mjKFyp6PfYzjTcX8')->assertSee('/apply/volunteer');
        $this->get('/opportunities/essay')->assertOk()->assertSee('R10,000')->assertSee('R5,000')->assertSee('R2,000');
        $response = $this->get('/opportunities/fellowship')->assertOk();
        foreach (['terms','prospectus'] as $key) {
            $path = "documents/fellowship-2027/$key.pdf";
            $response->assertSee($path);
            $this->assertSame('%PDF',file_get_contents(public_path($path),false,null,0,4));
        }
        $this->get('/apply/fellowship')->assertRedirect('/login');
        $this->get('/apply/essay')->assertRedirect('/login');
    }

    private function prepareEntry(string $kind): CallEntry
    {
        $user=User::factory()->create();
        $this->actingAs($user)->get("/apply/$kind")->assertOk();
        $row=CallEntry::where('user_id',$user->id)->firstOrFail();
        $this->post("/apply/$kind",['step'=>0,'revision'=>0,'action'=>'draft','name'=>'Example'])->assertSessionHasNoErrors();
        $this->assertSame('Example',$row->refresh()->answers['name']);
        foreach (array_values(config("calls.$kind.steps")) as $step=>$fields) {
            $data=['step'=>$step,'revision'=>$row->revision,'action'=>'next'];
            foreach ($fields as $key=>[$label,$type]) {
                $data[$key]=match($type) {
                    'pdf'=>UploadedFile::fake()->create('cv.pdf',12,'application/pdf'),
                    'docx'=>$this->word(),
                    'number'=>1500,
                    'check'=>'1',
                    'email'=>'ref@example.com',
                    default=>'Example response',
                };
            }
            $this->post("/apply/$kind",$data)->assertSessionHasNoErrors()->assertRedirect();
            $this->assertSame($step+1,$row->refresh()->step);
            $this->get("/apply/$kind")->assertOk();
        }
        $this->get("/apply/$kind/file")->assertOk();
        return $row;
    }

    private function word(): UploadedFile
    {
        $path=tempnam(sys_get_temp_dir(),'essay');
        $z=new \ZipArchive();
        $z->open($path,\ZipArchive::OVERWRITE);
        $z->addFromString('[Content_Types].xml','<Types><Override ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
        $z->addFromString('word/document.xml','<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p/></w:body></w:document>');
        $z->close();
        $file=UploadedFile::fake()->createWithContent('essay.docx',file_get_contents($path));
        unlink($path);
        return $file;
    }

    public function test_fellowship_and_review_permissions(): void
    {
        $row=$this->prepareEntry('fellowship');
        $this->post('/apply/fellowship',['step'=>$row->step,'revision'=>$row->revision,'confirm'=>1])->assertSessionHasNoErrors();
        $this->get('/apply/fellowship')->assertOk()->assertSee('Application received');
        $this->assertSame(1,CallEntry::eligible()->count());
        $this->actingAs(User::factory()->create())->get('/apply/fellowship/file')->assertNotFound();
        $reviewer=User::factory()->create();
        $reviewer->roles()->attach(Role::where('key','fellowship_reviewer')->firstOrFail());
        $this->actingAs($reviewer)->get('/admin/calls/fellowship')->assertOk()->assertSee($row->reference);
        $this->get('/admin/calls/essay')->assertForbidden();
        $this->get('/admin/calls/entry/'.$row->id)->assertOk();
        $this->post('/admin/calls/entry/'.$row->id,['notes'=>'Evidence']+array_fill_keys(array_keys(config('calls.fellowship.criteria')),4))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('call_reviews',['entry_id'=>$row->id,'total'=>80]);
    }

    public function test_essay_requires_approval_and_verified_payment(): void
    {
        $row=$this->prepareEntry('essay');
        $data=['step'=>$row->step,'revision'=>$row->revision,'confirm'=>1];
        $this->post('/apply/essay',$data)->assertSessionHasErrors('confirm');
        $this->assertDatabaseCount('payments',0);
        config(['calls.essay_approved'=>true]);
        $this->post('/apply/essay',$data)->assertSessionHasNoErrors();
        $this->assertSame(0,CallEntry::eligible()->count());
        $row->refresh();
        Http::fake(function ($r) use ($row) {
            if ($r->method()==='POST') {
                $this->assertSame(5000,$r['amount']);
                return Http::response(['status'=>true,'data'=>['authorization_url'=>'https://checkout.paystack.com/example']]);
            }
            return Http::response(['status'=>true,'data'=>['status'=>'success','currency'=>'ZAR','amount'=>5000,'reference'=>$row->fresh()->payment->provider_reference,'paid_at'=>now()->toISOString()]]);
        });
        $this->post('/apply/essay/pay')->assertRedirect('https://checkout.paystack.com/example');
        $this->post('/apply/essay/pay')->assertRedirect('https://checkout.paystack.com/example');
        Http::assertSentCount(1);
        $this->post('/apply/essay/check')->assertRedirect('/apply/essay');
        $this->get('/apply/essay')->assertOk()->assertSee('Payment verified');
        $this->assertSame(1,CallEntry::eligible()->count());
    }
}
