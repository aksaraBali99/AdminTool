<?php

namespace Tests\Siswa;

use PHPUnit\Framework\TestCase;
use Tests\Support\ApiClient;
use Tests\Support\TestDb;

/**
 * Printed invoice (Trans::print_invoice), page 2: the attendance recap.
 *
 * Invoices are billed in advance, so page 2 reports the month BEFORE the
 * invoice's month. It is only printed for class-fee invoices, and only when
 * the student has attendance in that month. The quota target comes from the
 * class invoice of the recap month (jml_pertemuan when it was prorata).
 *
 * Invoices are for March 2026, so the recap month is February 2026.
 */
final class InvoiceAttendanceRecapTest extends TestCase
{
    private const ID_GURU = 1; // 'Test Teacher' in seed_test_data.sql

    private ApiClient $client;
    private int $idSiswa;
    /** @var int[] tagihan rows to delete in tearDown (tagihan_detail cascades) */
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
        // absensi_siswa rows go with the peserta (ON DELETE CASCADE).
        TestDb::deletePesertaById($this->idSiswa);
    }

    public function test_class_invoice_shows_previous_month_attendance(): void
    {
        $this->addAbsensi('2026-02-10', 'Hadir', 2);
        $this->addAbsensi('2026-03-02', 'Hadir', 2); // the invoice's own month: not in the recap
        $id = $this->addTagihan(3, 2026, [], ['Biaya Kelas']);

        $html = $this->printInvoice($id);

        $this->assertStringContainsString('ATTENDANCE RECAP', $html);
        $this->assertStringContainsString('February 2026', $html);
        $this->assertStringContainsString('(2/8 Sesi)', $html);
        $this->assertStringNotContainsString('02/03/2026', $html);
        $this->assertStringContainsString(sprintf('INV_March_2026_%04d', $id), $html);
    }

    public function test_monthly_invoice_without_items_shows_the_recap(): void
    {
        // Cron's monthly invoices are class fees and have no tagihan_detail rows.
        $this->addAbsensi('2026-02-10', 'Izin', 1);
        $id = $this->addTagihan(3, 2026, [], []);

        $this->assertStringContainsString('ATTENDANCE RECAP', $this->printInvoice($id));
    }

    public function test_no_recap_without_attendance_in_previous_month(): void
    {
        // A new student: attendance only in the invoice's own month.
        $this->addAbsensi('2026-03-02', 'Hadir', 2);
        $id = $this->addTagihan(3, 2026, [], ['Biaya Kelas']);

        $html = $this->printInvoice($id);

        $this->assertStringNotContainsString('ATTENDANCE RECAP', $html);
        $this->assertStringNotContainsString('html2pdf__page-break"></div>', $html);
    }

    public function test_non_class_invoice_has_no_recap(): void
    {
        $this->addAbsensi('2026-02-10', 'Hadir', 2);
        $id = $this->addTagihan(3, 2026, ['tipe' => 'Biaya Buku'], ['Biaya Buku', 'Biaya Registrasi']);

        $this->assertStringNotContainsString('ATTENDANCE RECAP', $this->printInvoice($id));
    }

    public function test_target_comes_from_the_recap_months_invoice(): void
    {
        // February was prorata (4 sessions); March is a regular invoice.
        $this->addTagihan(2, 2026, ['is_prorata' => '1', 'jml_pertemuan' => 4], ['Biaya Kelas']);
        $this->addAbsensi('2026-02-10', 'Hadir', 2);
        $id = $this->addTagihan(3, 2026, [], ['Biaya Kelas']);

        $this->assertStringContainsString('(2/4 Sesi)', $this->printInvoice($id));
    }

    public function test_prorata_on_the_printed_invoice_does_not_change_the_recap_target(): void
    {
        // March is prorata, but the recap is February, which had no prorata invoice.
        $this->addAbsensi('2026-02-10', 'Hadir', 2);
        $id = $this->addTagihan(3, 2026, ['is_prorata' => '1', 'jml_pertemuan' => 4], ['Biaya Kelas']);

        $this->assertStringContainsString('(2/8 Sesi)', $this->printInvoice($id));
    }

    public function test_january_invoice_recaps_december_of_the_previous_year(): void
    {
        $this->addAbsensi('2025-12-15', 'Hadir', 1);
        $id = $this->addTagihan(1, 2026, [], ['Biaya Kelas']);

        $html = $this->printInvoice($id);

        $this->assertStringContainsString('December 2025', $html);
        $this->assertStringContainsString('15/12/2025', $html);
    }

    /** Inserts a tagihan for this student with one item per entry in $tipeBiaya. */
    private function addTagihan(int $bulan, int $tahun, array $overrides, array $tipeBiaya): int
    {
        $idTagihan = TestDb::insertTagihan($overrides + [
            'id_peserta' => $this->idSiswa,
            'bulan' => $bulan,
            'tahun' => $tahun,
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

    private function addAbsensi(string $tanggal, string $status, int $sesi): void
    {
        TestDb::connect()->prepare(
            'INSERT INTO absensi_siswa (id_siswa, tanggal, id_guru, jumlah_sesi, status_hadir) VALUES (?, ?, ?, ?, ?)'
        )->execute([$this->idSiswa, $tanggal, self::ID_GURU, $sesi, $status]);
    }

    private function printInvoice(int $idTagihan): string
    {
        $response = $this->client->get("Trans/print_invoice/{$idTagihan}");
        $html = (string) $response->getBody();
        $this->assertSame(200, $response->getStatusCode(), substr(strip_tags($html), 0, 300));
        return $html;
    }
}
