<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Hasil Ujian - {{ $ujian->judul }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 12mm 15mm;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9pt;
            color: #000000;
            background-color: #ffffff;
            margin: 0;
            padding: 0;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .header {
            text-align: center;
            margin-bottom: 12px;
            padding-bottom: 8px;
            border-bottom: 2px solid #000000;
        }

        .header h1 {
            font-size: 13pt;
            text-transform: uppercase;
            margin: 0 0 4px 0;
            font-weight: bold;
        }

        .header p {
            font-size: 8.5pt;
            margin: 0;
            color: #222222;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
            margin-top: 5px;
            table-layout: fixed;
        }

        th, td {
            border: 1px solid #000000;
            padding: 6px 8px;
            text-align: left;
            vertical-align: middle;
            word-wrap: break-word;
        }

        th {
            background-color: #f2f2f2 !important;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 8pt;
        }

        .text-center { text-align: center; }
        .text-bold { font-weight: bold; }

        .instansi {
            font-size: 7.5pt;
            color: #444444;
            display: block;
            margin-top: 2px;
        }

        tr {
            page-break-inside: avoid;
        }
    </style>
</head>
<body>

    <div class="header">
        <h1>LAPORAN HASIL & PEMERINGKATAN UJIAN SELEKSI</h1>
        <p>Ujian: <strong>{{ $ujian->judul }}</strong> | Tanggal Cetak: {{ $tanggal }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th class="text-center" style="width: 7%;">Rank</th>
                <th style="width: 38%;">Nama Peserta & Instansi</th>
                <th class="text-center" style="width: 20%;">Jawaban (B/S/K)</th>
                <th class="text-center" style="width: 12%;">Pelanggaran</th>
                <th class="text-center" style="width: 11%;">Nilai (%)</th>
                <th class="text-center" style="width: 12%;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($attempts as $index => $item)
                @php
                    $peserta = $item->ujianPeserta->peserta ?? null;
                    $ujianPeserta = $item->ujianPeserta ?? null;
                    $totalPelanggaran = ($ujianPeserta->fullscreen_exit_count ?? 0)
                                      + ($ujianPeserta->tab_switch_count ?? 0)
                                      + ($ujianPeserta->window_blur_count ?? 0);
                    $isLulus = strtolower($item->status ?? '') === 'lulus';
                @endphp
                <tr>
                    <td class="text-center text-bold">#{{ $index + 1 }}</td>
                    <td>
                        <span class="text-bold">{{ $peserta->nama_lengkap ?? 'Peserta' }}</span>
                        <span class="instansi">{{ $peserta->asal_instansi ?? '-' }}</span>
                    </td>
                    <td class="text-center">
                        {{ $item->jumlah_benar }}B / {{ $item->jumlah_salah }}S / {{ $item->jumlah_kosong }}K
                    </td>
                    <td class="text-center">{{ $totalPelanggaran }}x</td>
                    <td class="text-center text-bold">{{ number_format($item->nilai, 1) }}%</td>
                    <td class="text-center text-bold">
                        {{ $isLulus ? 'LULUS' : 'TIDAK LULUS' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center" style="padding: 15px 0;">
                        Tidak ada data hasil ujian yang tersedia.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- AUTOMATICALLY TRIGGER BROWSER PRINT DIALOG -->
    <script>
        window.addEventListener('DOMContentLoaded', () => {
            setTimeout(() => {
                window.print();
            }, 300);
        });
    </script>
</body>
</html>
