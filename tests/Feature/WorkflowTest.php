<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Reconciliation\Synthetic\Generator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class WorkflowTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir().'/patanisha-'.bin2hex(random_bytes(6));
        (new Generator(7))->write($this->dir, 40);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    public function test_import_and_reconcile_can_be_repeated_without_changes(): void
    {
        $import = ['invoices' => "{$this->dir}/invoices.csv", 'payments' => "{$this->dir}/payments.csv"];
        $snapshot = fn () => Payment::orderBy('receipt')->get(['receipt', 'status', 'invoice_id', 'reason'])->toArray();

        $this->artisan('patanisha:import', $import)->assertSuccessful();
        $this->artisan('patanisha:reconcile')->assertSuccessful();
        $first = $snapshot();

        $this->artisan('patanisha:import', $import)->assertSuccessful();
        $this->artisan('patanisha:reconcile')->assertSuccessful();

        $this->assertCount(40, $first);
        $this->assertSame($first, $snapshot());
    }

    public function test_same_seed_gives_the_same_files(): void
    {
        $again = $this->dir.'/again';
        (new Generator(7))->write($again, 40);

        foreach (['invoices.csv', 'payments.csv', 'answers.json'] as $file) {
            $this->assertFileEquals("{$this->dir}/{$file}", "{$again}/{$file}");
        }
    }

    public function test_evaluation_runs_and_results_page_filters(): void
    {
        $this->artisan('patanisha:evaluate', ['directory' => $this->dir])->assertSuccessful();

        Payment::create(['receipt' => 'R1', 'paid_at' => '2026-01-01', 'amount' => 100000, 'payer' => '<b>X</b>', 'reference' => '', 'status' => 'review']);

        $this->get('/?status=review')->assertOk()->assertSee('R1')->assertDontSee('<b>X</b>', false);
        $this->get('/?status=matched')->assertOk()->assertDontSee('R1');
    }
}
