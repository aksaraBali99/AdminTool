<?php
// Built once by M_tagihan::invoice_number() in Trans::print_invoice
$display_invoice_number = $invoice_number;

$periode_label = date('F Y', mktime(0, 0, 0, (int) $tagihan->bulan, 1, (int) $tagihan->tahun));
$total_hadir = isset($rekap_absensi->total_hadir) ? (int) $rekap_absensi->total_hadir : 0;
$total_izin  = isset($rekap_absensi->total_izin) ? (int) $rekap_absensi->total_izin : 0;
$total_sakit = isset($rekap_absensi->total_sakit) ? (int) $rekap_absensi->total_sakit : 0;
$total_alpha = isset($rekap_absensi->total_alpha) ? (int) $rekap_absensi->total_alpha : 0;
$total_hari  = isset($rekap_absensi->total_hari) ? (int) $rekap_absensi->total_hari : 0;
$target_sesi = (int) $target_sesi;
$is_kuota_lengkap = (bool) $is_kuota_lengkap;
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= html_escape($display_invoice_number) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #D34A4A;
            --primary-dark: #B54A40;
            --text-dark: #2D2D2D;
            --text-muted: #666666;
            --bg-light: #FDF8F7;
            --border-color: #F0E6E4;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Nunito', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--bg-light);
            padding: 20px;
            color: var(--text-dark);
        }

        #pdf-content {
            max-width: 740px;
            margin: 0 auto;
        }

        .invoice-container {
            width: 100%;
            background: #fff;
            padding: 28px 34px;
            box-shadow: 0 4px 25px rgba(208, 98, 88, 0.12);
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 3px solid var(--primary-color);
            margin-bottom: 22px;
        }

        .header-table td {
            padding-bottom: 14px;
            vertical-align: middle;
        }

        .invoice-title {
            text-align: right;
        }

        .invoice-title h2 {
            color: var(--text-dark);
            font-size: 28px;
            font-weight: 400;
            line-height: 1.1;
        }

        .invoice-title .invoice-number {
            color: var(--primary-color);
            font-size: 13px;
            margin-top: 4px;
            font-weight: 700;
        }

        .details-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 22px;
        }

        .details-table td {
            width: 50%;
            vertical-align: top;
            font-size: 13px;
            line-height: 1.65;
        }

        .section-title {
            color: var(--primary-color);
            font-size: 11px;
            text-transform: uppercase;
            font-weight: 700;
            margin-bottom: 6px;
            letter-spacing: 0.5px;
        }

        .bill-to-name {
            font-size: 16px;
            font-weight: 700;
            color: var(--text-dark);
        }

        .invoice-info-cell {
            text-align: right;
        }

        .invoice-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        .invoice-table th {
            background: var(--primary-color);
            color: #fff;
            padding: 10px 12px;
            text-align: left;
            font-size: 11px;
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 0.4px;
        }

        .invoice-table td {
            padding: 10px 12px;
            border-bottom: 1px solid var(--border-color);
            font-size: 12.5px;
            color: var(--text-dark);
            vertical-align: middle;
        }

        .totals-table {
            width: 280px;
            margin-left: auto;
            border-collapse: collapse;
        }

        .totals-table td {
            padding: 7px 4px;
            font-size: 13px;
            border-bottom: 1px solid var(--border-color);
        }

        .totals-table tr.grand-total td {
            border-bottom: none;
            border-top: 2px solid var(--text-dark);
            padding-top: 10px;
            font-size: 16px;
            font-weight: 700;
            color: var(--primary-color);
        }

        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 14px;
            font-size: 10.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .status-paid { background: #4caf50; color: #fff; }
        .status-pending { background: var(--primary-color); color: #fff; }
        .status-late { background: #ff9800; color: #fff; }
        .status-refund { background: #2196f3; color: #fff; }

        /* Summary Cards pakai HTML Table agar 100% sejajar di html2canvas */
        .summary-table {
            width: calc(100% + 16px);
            border-collapse: separate;
            border-spacing: 8px 0;
            margin: 0 -8px 18px -8px;
        }

        .summary-cell {
            width: 20%;
            border-radius: 8px;
            padding: 10px 6px;
            text-align: center;
            color: #fff;
        }

        .summary-cell .count {
            font-size: 18px;
            font-weight: 800;
            line-height: 1.2;
        }

        .summary-cell .label {
            font-size: 9.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            margin-top: 3px;
        }

        .bg-hadir { background: #27ae60; }
        .bg-izin  { background: #f39c12; }
        .bg-sakit { background: #16a085; }
        .bg-alpha { background: #e74c3c; }
        .bg-total { background: #3498db; }

        .att-badge {
            display: inline-block;
            padding: 2px 9px;
            border-radius: 10px;
            font-size: 10.5px;
            font-weight: 700;
            color: #fff;
        }

        .att-hadir { background: #27ae60; }
        .att-izin  { background: #f39c12; }
        .att-sakit { background: #16a085; }
        .att-alpha { background: #e74c3c; }

        /* Compact table khusus absensi agar 8-10 baris muat 1 halaman A4 */
        .att-table th {
            padding: 8px 8px;
            font-size: 10.5px;
        }

        .att-table td {
            padding: 7px 8px;
            font-size: 11.5px;
        }

        .att-table tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .footer {
            margin-top: 24px;
            padding-top: 14px;
            border-top: 1px solid var(--border-color);
            text-align: center;
            color: var(--text-muted);
            font-size: 11px;
        }

        .footer p:last-child {
            color: var(--primary-color);
            font-weight: 600;
            margin-top: 4px;
        }

        .action-buttons {
            position: fixed;
            top: 20px;
            right: 20px;
            display: flex;
            gap: 10px;
            z-index: 1000;
        }

        .action-btn {
            background: var(--primary-color);
            color: #fff;
            border: none;
            padding: 11px 22px;
            border-radius: 25px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(208, 98, 88, 0.35);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .action-btn.pdf-btn {
            background: #1976d2;
            box-shadow: 0 4px 15px rgba(33, 150, 243, 0.35);
        }

        .action-btn svg {
            width: 17px;
            height: 17px;
            fill: currentColor;
        }

        @media print {
            body {
                background: #fff;
                padding: 0;
            }

            #pdf-content {
                max-width: 100%;
            }

            .invoice-container {
                box-shadow: none;
                border-radius: 0;
                margin-bottom: 0;
                padding: 15px 20px;
            }

            .html2pdf__page-break {
                page-break-before: always;
                break-before: page;
            }

            .action-buttons,
            .action-buttons * {
                display: none !important;
                visibility: hidden !important;
            }
        }
    </style>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
</head>

<body>
    <div class="action-buttons">
        <button class="action-btn pdf-btn" onclick="savePDF()">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                <path d="M14,2H6A2,2 0 0,0 4,4V20A2,2 0 0,0 6,22H18A2,2 0 0,0 20,20V8L14,2M18,20H6V4H13V9H18V20M12,19L8,15H10.5V12H13.5V15H16L12,19Z" />
            </svg>
            Save PDF
        </button>
        <button class="action-btn" onclick="window.print()">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                <path d="M18,3H6V7H18M19,12A1,1 0 0,1 18,11A1,1 0 0,1 19,10A1,1 0 0,1 20,11A1,1 0 0,1 19,12M16,19H8V14H16M19,8H5A3,3 0 0,0 2,11V17H6V21H18V17H22V11A3,3 0 0,0 19,8Z" />
            </svg>
            Print
        </button>
    </div>

    <div id="pdf-content">
        <!-- PAGE 1: INVOICE -->
        <div class="invoice-container">
            <table class="header-table">
                <tr>
                    <td>
                        <img src="<?= base_url('assets/images/english-hub.png') ?>" alt="English Hub Logo" style="height: 56px; width: auto;">
                    </td>
                    <td class="invoice-title">
                        <h2>INVOICE</h2>
                        <div class="invoice-number"><?= html_escape($display_invoice_number) ?></div>
                    </td>
                </tr>
            </table>

            <table class="details-table">
                <tr>
                    <td>
                        <div class="section-title">Tagihan Kepada</div>
                        <div class="bill-to-name"><?= html_escape($tagihan->nama_anak) ?></div>
                        <div>Orang Tua: <?= html_escape($tagihan->nama_ortu) ?></div>
                        <div>No. HP: <?= html_escape($tagihan->no_hp) ?></div>
                        <div><?= html_escape($tagihan->alamat_ortu) ?></div>
                        <?php if ($tagihan->email) : ?>
                            <div><?= html_escape($tagihan->email) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="invoice-info-cell">
                        <div class="section-title">Info Invoice</div>
                        <div><strong>Tanggal:</strong> <?= date('d F Y') ?></div>
                        <div><strong>Periode:</strong> <?= html_escape($periode_label) ?></div>
                        <?php if ($tagihan->metode_pembayaran) : ?>
                            <div><strong>Metode Pembayaran:</strong> <?= html_escape($tagihan->metode_pembayaran) ?></div>
                        <?php endif; ?>
                        <div style="margin-top: 2px;"><strong>Status:</strong>
                            <?php
                            $status_class = 'status-pending';
                            if ($tagihan->status_bayar == 'Paid') $status_class = 'status-paid';
                            elseif ($tagihan->status_bayar == 'Late') $status_class = 'status-late';
                            elseif ($tagihan->status_bayar == 'Refund') $status_class = 'status-refund';
                            ?>
                            <span class="status-badge <?= $status_class ?>"><?= html_escape($tagihan->status_bayar) ?></span>
                        </div>
                        <?php if ($tagihan->tgl_bayar && $tagihan->status_bayar == 'Paid') : ?>
                            <div><strong>Tgl Bayar:</strong> <?= date('d-m-Y', strtotime($tagihan->tgl_bayar)) ?></div>
                        <?php endif; ?>
                    </td>
                </tr>
            </table>

            <table class="invoice-table">
                <thead>
                    <tr>
                        <th style="width: 40%;">Deskripsi</th>
                        <th style="width: 20%; text-align: right;">Harga</th>
                        <th style="width: 20%; text-align: right;">Diskon</th>
                        <th style="width: 20%; text-align: right;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $total_biaya_dasar = 0;
                    $total_diskon = 0;
                    foreach ($items as $item) {
                        $total_biaya_dasar += $item->nilai_biaya;
                        $total_diskon += $item->nilai_diskon;
                    ?>
                        <tr>
                            <td>
                                <div style="font-weight: 700; color: var(--text-dark);"><?= html_escape($item->tipe_biaya) ?></div>
                                <div style="font-size: 11px; color: var(--text-muted);"><?= html_escape($item->keterangan ?: 'No description') ?></div>
                            </td>
                            <td style="text-align: right;">
                                Rp <?= number_format($item->nilai_biaya, 0, ',', '.') ?>
                            </td>
                            <td style="text-align: right; color: var(--primary-color);">
                                <?php if ($item->nilai_diskon > 0) : ?>
                                    -Rp <?= number_format($item->nilai_diskon, 0, ',', '.') ?>
                                    <div style="font-size: 10px;"><?= html_escape($item->tipe_diskon) ?></div>
                                <?php else : ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td style="text-align: right; font-weight: 700;">
                                Rp <?= number_format($item->subtotal, 0, ',', '.') ?>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>

            <table class="totals-table">
                <?php if ($total_diskon > 0) : ?>
                    <tr>
                        <td>Total Harga</td>
                        <td style="text-align: right;">Rp <?= number_format($total_biaya_dasar, 0, ',', '.') ?></td>
                    </tr>
                    <tr>
                        <td>Total Diskon</td>
                        <td style="text-align: right; color: var(--primary-color);">-Rp <?= number_format($total_diskon, 0, ',', '.') ?></td>
                    </tr>
                <?php endif; ?>
                <tr class="grand-total">
                    <td>Total Tagihan</td>
                    <td style="text-align: right;">Rp <?= number_format($tagihan->jumlah, 0, ',', '.') ?></td>
                </tr>
            </table>

            <div class="footer">
                <p>Terima kasih telah mempercayakan pendidikan putra-putri Anda kepada kami.</p>
                <p><?= isset($apk->nama_instansi) ? html_escape($apk->nama_instansi) : 'English Hub' ?> - Take Your English to The Next Level</p>
            </div>
        </div>

        <?php if ($show_rekap) : ?>
        <div class="html2pdf__page-break"></div>

        <!-- PAGE 2: ATTENDANCE RECAP (class-fee invoices only) -->
        <div class="invoice-container" style="margin-bottom: 0;">
            <table class="header-table">
                <tr>
                    <td>
                        <img src="<?= base_url('assets/images/english-hub.png') ?>" alt="English Hub Logo" style="height: 56px; width: auto;">
                    </td>
                    <td class="invoice-title">
                        <h2 style="font-size: 22px;">ATTENDANCE RECAP</h2>
                        <div class="invoice-number"><?= html_escape($display_invoice_number) ?></div>
                    </td>
                </tr>
            </table>

            <table class="details-table">
                <tr>
                    <td>
                        <div class="section-title">Data Siswa</div>
                        <div class="bill-to-name"><?= html_escape($tagihan->nama_anak) ?></div>
                        <div>Orang Tua: <?= html_escape($tagihan->nama_ortu) ?></div>
                        <div>Kelas: <?= html_escape($tagihan->nama_kelas ?: '-') ?></div>
                    </td>
                    <td class="invoice-info-cell">
                        <div class="section-title">Periode & Status Kuota</div>
                        <div><strong>Rekap Kehadiran:</strong> <?= html_escape($periode_rekap) ?></div>
                        <div style="margin-top: 2px;"><strong>Status Kuota:</strong>
                            <span class="status-badge <?= $is_kuota_lengkap ? 'status-paid' : 'status-late' ?>">
                                <?= $is_kuota_lengkap ? 'LENGKAP' : 'BELUM LENGKAP' ?> (<?= $total_hadir ?>/<?= $target_sesi ?> Sesi)
                            </span>
                        </div>
                    </td>
                </tr>
            </table>

            <table class="summary-table">
                <tr>
                    <td class="summary-cell bg-hadir">
                        <div class="count"><?= $total_hadir ?></div>
                        <div class="label">Hadir (Sesi)</div>
                    </td>
                    <td class="summary-cell bg-izin">
                        <div class="count"><?= $total_izin ?></div>
                        <div class="label">Izin</div>
                    </td>
                    <td class="summary-cell bg-sakit">
                        <div class="count"><?= $total_sakit ?></div>
                        <div class="label">Sakit</div>
                    </td>
                    <td class="summary-cell bg-alpha">
                        <div class="count"><?= $total_alpha ?></div>
                        <div class="label">Alpha</div>
                    </td>
                    <td class="summary-cell bg-total">
                        <div class="count"><?= $total_hari ?></div>
                        <div class="label">Total Hari</div>
                    </td>
                </tr>
            </table>

            <table class="invoice-table att-table">
                <thead>
                    <tr>
                        <th style="width: 6%; text-align: center;">No</th>
                        <th style="width: 15%;">Tanggal</th>
                        <th style="width: 12%;">Hari</th>
                        <th style="width: 28%;">Guru Pengajar</th>
                        <th style="width: 11%; text-align: center;">Durasi</th>
                        <th style="width: 13%; text-align: center;">Status</th>
                        <th style="width: 15%;">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($absensi)) : ?>
                        <tr>
                            <td colspan="7" style="text-align: center; color: var(--text-muted); padding: 16px;">
                                Belum ada data absensi untuk periode <?= html_escape($periode_rekap) ?>.
                            </td>
                        </tr>
                    <?php else : ?>
                        <?php
                        $nama_hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                        $no = 1;
                        foreach ($absensi as $a) :
                            $day_num = (int) date('w', strtotime($a->tanggal));
                            $att_class = 'att-hadir';
                            if ($a->status_hadir === 'Izin') $att_class = 'att-izin';
                            elseif ($a->status_hadir === 'Sakit') $att_class = 'att-sakit';
                            elseif ($a->status_hadir === 'Alpha') $att_class = 'att-alpha';
                        ?>
                            <tr>
                                <td style="text-align: center;"><?= $no++ ?></td>
                                <td><?= date('d/m/Y', strtotime($a->tanggal)) ?></td>
                                <td><?= $nama_hari[$day_num] ?></td>
                                <td><?= html_escape($a->nama_guru ?: '-') ?></td>
                                <td style="text-align: center;">
                                    <?= $a->status_hadir === 'Hadir' ? (int) $a->jumlah_sesi . ' Sesi' : '-' ?>
                                </td>
                                <td style="text-align: center;">
                                    <span class="att-badge <?= $att_class ?>"><?= html_escape($a->status_hadir) ?></span>
                                </td>
                                <td><?= html_escape($a->keterangan ?: '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>

            <div class="footer">
                <p>Rekap kehadiran ini dihasilkan secara otomatis oleh sistem berdasarkan kehadiran bulan sebelumnya (<?= html_escape($periode_rekap) ?>).</p>
                <p><?= isset($apk->nama_instansi) ? html_escape($apk->nama_instansi) : 'English Hub' ?> - Take Your English to The Next Level</p>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script>
        function savePDF() {
            const element = document.getElementById('pdf-content');
            const invoiceFilename = <?= json_encode($display_invoice_number . '.pdf') ?>;
            const opt = {
                margin: [8, 8, 8, 8],
                filename: invoiceFilename,
                image: {
                    type: 'jpeg',
                    quality: 0.98
                },
                html2canvas: {
                    scale: 2,
                    useCORS: true,
                    letterRendering: true,
                    scrollY: 0
                },
                jsPDF: {
                    unit: 'mm',
                    format: 'a4',
                    orientation: 'portrait'
                },
                pagebreak: {
                    mode: ['css', 'legacy'],
                    avoid: 'tr'
                }
            };

            const buttons = document.querySelector('.action-buttons');
            buttons.style.display = 'none';

            html2pdf().set(opt).from(element).save()
                .catch((err) => {
                    console.error('PDF generation failed', err);
                    alert('Gagal membuat PDF. Silakan coba lagi.');
                })
                .finally(() => {
                    // Selalu tampilkan kembali tombol, termasuk saat gagal
                    buttons.style.display = 'flex';
                });
        }
    </script>
</body>

</html>