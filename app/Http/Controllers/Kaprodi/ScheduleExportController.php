<?php

namespace App\Http\Controllers\Kaprodi;

use App\Http\Controllers\Controller;
use App\Models\Penjadwalan;
use App\Models\SchedulePeriod;
use Illuminate\Http\Request;

class ScheduleExportController extends Controller
{
    public function __invoke(Request $request)
    {
        $validated = $request->validate([
            'period_id' => ['nullable', 'integer', 'min:1'],
            'format' => ['nullable', 'in:csv,xlsx'],
        ]);
        $periodId = $validated['period_id'] ?? null;
        if ($periodId !== null) {
            SchedulePeriod::findOrFail($periodId);
        }
        $rows = Penjadwalan::with(['mahasiswa', 'penguji1', 'penguji2', 'pembimbing1', 'pembimbing2'])
            ->when($periodId !== null, fn ($query) => $query->where('period_id', $periodId))
            ->orderBy('tanggal')->orderBy('jam_mulai')->orderBy('id')->get();

        $headers = ['id', 'period_id', 'tipe', 'pendaftaran_id', 'mahasiswa_id', 'mahasiswa', 'nim', 'tanggal', 'jam_mulai', 'jam_selesai', 'pembimbing_1', 'pembimbing_2', 'penguji_1', 'penguji_2', 'mode', 'link_online', 'status'];
        $safeCell = fn ($value) => is_string($value) && preg_match('/^[\s]*[=+@-]/u', $value) ? "'".$value : $value;

        if (($validated['format'] ?? 'csv') === 'xlsx') {
            $tableRows = [$headers];
            foreach ($rows as $row) {
                $tableRows[] = array_map($safeCell, [
                    $row->id, $row->period_id, $row->tipe, $row->pendaftaran_id, $row->mahasiswa_id,
                    $row->mahasiswa?->name, $row->mahasiswa?->nim_nip, $row->tanggal?->format('Y-m-d'),
                    $row->jam_mulai, $row->jam_selesai, $row->pembimbing1?->name, $row->pembimbing2?->name,
                    $row->penguji1?->name, $row->penguji2?->name, $row->mode, $row->link_online, $row->status,
                ]);
            }
            $xlsxBinary = $this->buildXlsx($tableRows);

            return response($xlsxBinary, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="jadwal.xlsx"',
                'Cache-Control' => 'private, no-store',
            ]);
        }

        return response()->streamDownload(function () use ($rows, $headers, $safeCell) {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, $headers, ',', '"', '', "\r\n");
            foreach ($rows as $row) {
                $values = [$row->id, $row->period_id, $row->tipe, $row->pendaftaran_id, $row->mahasiswa_id, $row->mahasiswa?->name, $row->mahasiswa?->nim_nip, $row->tanggal->format('Y-m-d'), $row->jam_mulai, $row->jam_selesai, $row->pembimbing1?->name, $row->pembimbing2?->name, $row->penguji1?->name, $row->penguji2?->name, $row->mode, $row->link_online, $row->status];
                // CSV opened in spreadsheet applications must not execute user-supplied formulas.
                $values = array_map($safeCell, $values);
                fputcsv($stream, $values, ',', '"', '', "\r\n");
            }
            fclose($stream);
        }, 'jadwal.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    /**
     * Build a minimal OOXML .xlsx package using uncompressed ZIP entries so no PHP zip extension is required.
     *
     * @param  list<array<int, int|string|null>>  $rows
     */
    private function buildXlsx(array $rows): string
    {
        $esc = fn (string $v): string => htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $colName = function (int $index): string {
            $name = '';
            while ($index >= 0) {
                $name = chr(65 + ($index % 26)).$name;
                $index = intdiv($index, 26) - 1;
            }

            return $name;
        };

        $sheetRowsXml = '';
        foreach ($rows as $rIdx => $row) {
            $rowNum = $rIdx + 1;
            $cellsXml = '';
            foreach (array_values($row) as $cIdx => $val) {
                $ref = $colName($cIdx).$rowNum;
                $text = $val === null ? '' : (string) $val;
                $cellsXml .= '<c r="'.$ref.'" t="inlineStr"><is><t>'.$esc($text).'</t></is></c>';
            }
            $sheetRowsXml .= '<row r="'.$rowNum.'">'.$cellsXml.'</row>';
        }

        $entries = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Jadwal" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>',
            'xl/worksheets/sheet1.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'.$sheetRowsXml.'</sheetData></worksheet>',
        ];

        $data = '';
        $centralDir = '';
        $offset = 0;
        foreach ($entries as $name => $content) {
            $crc = crc32($content);
            $len = strlen($content);
            $nameLen = strlen($name);
            $data .= pack('VvvvvvVVVvv', 0x04034B50, 20, 0, 0, 0, 0, $crc, $len, $len, $nameLen, 0).$name.$content;
            $centralDir .= pack('VvvvvvvVVVvvvvvVV', 0x02014B50, 20, 20, 0, 0, 0, 0, $crc, $len, $len, $nameLen, 0, 0, 0, 0, 0, $offset).$name;
            $offset = strlen($data);
        }

        return $data.$centralDir.pack('VvvvvVVv', 0x06054B50, 0, 0, count($entries), count($entries), strlen($centralDir), $offset, 0);
    }
}
