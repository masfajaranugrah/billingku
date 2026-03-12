<?php

namespace App\Exports;

use App\Models\Tagihan;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class BayarExport implements FromQuery, WithHeadings, WithMapping, WithStyles, ShouldAutoSize
{
    protected $status;
    protected $tanggal;
    protected $bulan;
    protected $tahun;

    public function __construct(
        $status = null,
        $tanggal = null,
        $bulan = null,
        $tahun = null
    )
    {
        $this->status = $status;
        $this->tanggal = $tanggal;
        $this->bulan = $bulan;
        $this->tahun = $tahun;
    }

    /**
     * Query builder untuk data export
     */
    public function query()
    {
        $query = Tagihan::with(['pelanggan', 'paket', 'rekening']);

        if ($this->status) {
            $query->where('status_pembayaran', $this->status);
        }

        if ($this->tanggal) {
            $query->whereDay('tanggal_pembayaran', $this->tanggal);
        }

        if ($this->bulan) {
            $query->whereMonth('tanggal_pembayaran', $this->bulan);
        }

        if ($this->tahun) {
            $query->whereYear('tanggal_pembayaran', $this->tahun);
        }

        return $query->orderBy('created_at', 'desc');
    }

    /**
     * Header kolom Excel
     */
    public function headings(): array
    {
        return [
            'NO',
            'NO. ID PELANGGAN',
            'NAMA LENGKAP',
            'NO. WHATSAPP',
            'NAMA PAKET',
            'HARGA PAKET',
            'KECEPATAN',
            'TANGGAL MULAI',
            'JATUH TEMPO',
            'STATUS PEMBAYARAN',
            'TYPE PEMBAYARAN',
            'TANGGAL PEMBAYARAN',
            'CATATAN'
        ];
    }

    /**
     * Mapping data ke Excel
     * ?? HARGA DIKIRIM SEBAGAI ANGKA (BISA DI SUM)
     */
    public function map($tagihan): array
    {
        static $no = 0;
        $no++;

        return [
            $no,
            $tagihan->pelanggan->nomer_id ?? '-',
            $tagihan->pelanggan->nama_lengkap ?? '-',
            $tagihan->pelanggan->no_whatsapp ?? '-',
            $tagihan->paket->nama_paket ?? '-',

            // ?? ANGKA MURNI (INI KUNCI SUPAYA SUM BISA)
            (float) ($tagihan->paket->harga ?? 0),

            ($tagihan->paket->kecepatan ?? '-') . ' Mbps',
            $tagihan->tanggal_mulai
                ? \Carbon\Carbon::parse($tagihan->tanggal_mulai)->format('d/m/Y')
                : '-',
            $tagihan->tanggal_berakhir
                ? \Carbon\Carbon::parse($tagihan->tanggal_berakhir)->format('d/m/Y')
                : '-',
            strtoupper($tagihan->status_pembayaran ?? 'BELUM BAYAR'),
            $tagihan->rekening->nama_bank ?? '-',
            $tagihan->tanggal_pembayaran
                ? \Carbon\Carbon::parse($tagihan->tanggal_pembayaran)->format('d/m/Y H:i')
                : '-',
            $tagihan->catatan ?? '-'
        ];
    }

    /**
     * Styling Excel
     */
    public function styles(Worksheet $sheet)
    {
        // ?? FORMAT RUPIAH TANPA KOMA & TITIK
        $highestRow = $sheet->getHighestRow();

        // Kolom F = HARGA PAKET
        $sheet->getStyle("F2:F{$highestRow}")
            ->getNumberFormat()
            ->setFormatCode('"Rp "0');

        return [
            // Header row
            1 => [
                'font' => [
                    'bold' => true,
                    'size' => 12,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '696CFF'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => '000000'],
                    ],
                ],
            ],
        ];
    }
}
