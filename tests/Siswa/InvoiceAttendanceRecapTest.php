<?php

namespace Tests\Siswa;

use PHPUnit\Framework\TestCase;
use Tests\Support\ApiClient;
use Tests\Support\TestDb;

/**
 * Printed invoice (Trans::print_invoice): page 2, the attendance recap, is
 * only added to class-fee invoices, and its quota uses the invoice's own
 * session target (jml_pertemuan for a prorata invoice).
 */
final class InvoiceAttendanceRecapTest extends TestCase
{
    private ApiClient $client;
    private int $idSiswa;
    /** @var int[] */
    private array $tagihanIds = [];

    protected function setUp(): void
    {
        $this->idSiswa = TestDb::insertPeserta([
            'nama_anak' => 'Invoice Recap Test ' . uniqid(),
            'status' => 'Registrasi Kelas',
            'status_siswa' => 'Nonaktif',
        ]);
        $this->client = new ApiClient();
        $this->client->loginAs('admin');
    }

    protected function tearDown(): void
    {
        foreach ($this->tagihanIds as $idTagihan) {
            TestDb::deleteTagihanById($idTagihan);
        }
        TestDb::deletePesertaById($this->idSiswa);
    }

    public function test_class_invoice_has_the_recap_with_its_own_number(): void
    {
        $id = $this->addTagihan([], ['Biaya Kelas']);

        $html = $this->printInvoice($id);

        $this->assertStringContainsString('ATTENDANCE RECAP', $html);
        $this->assertStringContainsString(sprintf('INV_March_2026_%04d', $id), $html);
        $this->assertStringContainsString('(0/8 Sesi)', $html);
    }

    public function test_monthly_invoice_without_items_has_the_recap(): void
    {
        // Cron's monthly invoices are class fees and have no tagihan_detail rows.
        $id = $this->addTagihan([], []);

        $this->assertStringContainsString('ATTENDANCE RECAP', $this->printInvoice($id));
    }

    public function test_prorata_invoice_uses_billed_sessions_as_target(): void
    {
        $id = $this->addTagihan(['is_prorata' => '1', 'jml_pertemuan' => 4], ['Biaya Kelas']);

        $this->assertStringContainsString('(0/4 Sesi)', $this->printInvoice($id));
    }

    public function test_non_class_invoice_has_no_recap(): void
    {
        $id = $this->addTagihan(['tipe' => 'Biaya Buku'], ['Biaya Buku', 'Biaya Registrasi']);

        $html = $this->printInvoice($id);

        $this->assertStringNotContainsString('ATTENDANCE RECAP', $html);
        $this->assertStringNotContainsString('html2pdf__page-break"></div>', $html);
    }

    /** Inserts a March 2026 tagihan for this student with one item per entry in $tipeBiaya. */
    private function addTagihan(array $overrides, array $tipeBiaya): int
    {
        $idTagihan = TestDb::insertTagihan($overrides + [
            'id_peserta' => $this->idSiswa,
            'bulan' => 3,
            'tahun' => 2026,
            'status_bayar' => 'Pending',
        ]);
        $this->tagihanIds[] = $idTagihan;
        $stmt = TestDb::connect()->prepare(
            'INSERT INTO tagihan_detail (id_tagihan, id_peserta, nama_siswa, tipe_biaya, nilai_biaya, subtotal)
             VALUES (?, ?, ?, ?, 100000, 100000)'
        );
        foreach ($tipeBiaya as $tipe) {
            $stmt->execute([$idTagihan, $this->idSiswa, 'Invoice Recap Test', $tipe]);
        }
        return $idTagihan;
    }

    private function printInvoice(int $idTagihan): string
    {
        $response = $this->client->get("Trans/print_invoice/{$idTagihan}");
        $html = (string) $response->getBody();
        $this->assertSame(200, $response->getStatusCode(), substr(strip_tags($html), 0, 300));
        return $html;
    }
}
