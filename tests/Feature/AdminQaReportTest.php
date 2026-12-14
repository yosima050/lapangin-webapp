<?php

namespace Tests\Feature;

use App\Models\Pelanggan;
use App\Services\QaReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminQaReportTest extends TestCase
{
    use RefreshDatabase;

    private Pelanggan $admin;
    private Pelanggan $kasir;
    private Pelanggan $pelanggan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Pelanggan::create([
            'nama' => 'Admin QA',
            'email' => 'admin.qa@lapangin.com',
            'no_hp' => '081200001111',
            'password_hash' => bcrypt('password123'),
            'role' => 'admin',
        ]);

        $this->kasir = Pelanggan::create([
            'nama' => 'Kasir QA',
            'email' => 'kasir.qa@lapangin.com',
            'no_hp' => '081200002222',
            'password_hash' => bcrypt('password123'),
            'role' => 'kasir',
        ]);

        $this->pelanggan = Pelanggan::create([
            'nama' => 'Pelanggan QA',
            'email' => 'pelanggan.qa@lapangin.com',
            'no_hp' => '081200003333',
            'password_hash' => bcrypt('password123'),
            'role' => 'pelanggan',
        ]);
    }

    public function test_guest_is_redirected_from_admin_qa_report(): void
    {
        $this->get(route('admin.qa-report.index'))
            ->assertRedirect(route('login'));
    }

    public function test_pelanggan_and_kasir_cannot_access_admin_qa_report(): void
    {
        $this->actingAs($this->pelanggan)
            ->get(route('admin.qa-report.index'))
            ->assertForbidden();

        $this->actingAs($this->kasir)
            ->get(route('admin.qa-report.index'))
            ->assertForbidden();
    }

    public function test_admin_can_view_qa_report_with_real_metrics_and_uat_survey(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.qa-report.index'));

        $response->assertOk();
        $response->assertSee('QA &amp; Testing Report', false);
        $response->assertSee('Laporan QA &amp; Testing', false);
        $response->assertSee('Kuisioner UAT');
        $response->assertSee('White-Box PHPUnit');
        $response->assertSee('Playwright E2E');
        $response->assertSee('Bug Report');
        $response->assertSee('BUG-SEC-001');
        $response->assertSee('UAT-PENG-01');
    }

    public function test_qa_report_service_parses_junit_xml_playwright_and_uat_xlsx(): void
    {
        $report = app(QaReportService::class)->buildReport();

        $this->assertGreaterThan(0, $report['phpunit']['total']);
        $this->assertGreaterThanOrEqual(0, $report['phpunit']['failed']);
        $this->assertGreaterThan(0, $report['playwright']['total']);
        $this->assertGreaterThan(0, $report['endpoints']['total']);
        $this->assertSame(29, $report['uat_survey']['total_respondents']);
        $this->assertGreaterThan(0, $report['uat_survey']['avg_ease']);
        $this->assertGreaterThan(0, $report['uat_survey']['avg_fit']);
    }
}
