<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DatabaseBackupController extends Controller
{
    public function index(): View
    {
        $dbName = config('database.connections.'.config('database.default').'.database', 'Database');
        $tables = Schema::getTableListing();
        $totalTables = count($tables);

        $dbSizeMb = 0;
        try {
            $driver = config('database.default');
            if (in_array($driver, ['mysql', 'mariadb'])) {
                $result = DB::select('
                    SELECT SUM(data_length + index_length) / 1024 / 1024 AS size_mb
                    FROM information_schema.TABLES
                    WHERE table_schema = ?
                ', [$dbName]);

                $dbSizeMb = round((float) ($result[0]->size_mb ?? 0), 2);
            }
        } catch (Exception $e) {
            $dbSizeMb = 0;
        }

        $lastBackupLog = AuditLog::where('action', 'database.backup')->latest()->first();
        $lastRestoreLog = AuditLog::where('action', 'database.restore')->latest()->first();

        return view('admin.backup.index', compact('dbName', 'totalTables', 'dbSizeMb', 'lastBackupLog', 'lastRestoreLog'));
    }

    public function download(): StreamedResponse
    {
        $filename = 'backup_exam_pkl_'.date('Y-m-d_H-i-s').'.sql';

        AuditLog::log(
            'database.backup',
            "Mengunduh berkas cadangan database SQL ({$filename})",
            ['filename' => $filename]
        );

        return response()->streamDownload(function () {
            $pdo = DB::getPdo();
            $tables = Schema::getTableListing();

            echo "-- ==========================================================\n";
            echo "-- DATABASE DUMP: PORTAL SELEKSI PKL\n";
            echo '-- GENERATED: '.date('Y-m-d H:i:s')."\n";
            echo "-- ==========================================================\n\n";

            echo "SET FOREIGN_KEY_CHECKS=0;\n";
            echo "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n";
            echo "SET time_zone = \"+00:00\";\n\n";

            foreach ($tables as $table) {
                // Ignore migrations table from data reset if needed, or include everything
                echo "-- --------------------------------------------------------\n";
                echo "-- Struktur Tabel `{$table}`\n";
                echo "-- --------------------------------------------------------\n";
                echo "DROP TABLE IF EXISTS `{$table}`;\n";

                try {
                    $createTableRes = DB::select("SHOW CREATE TABLE `{$table}`");
                    if (! empty($createTableRes)) {
                        $createSqlKey = 'Create Table';
                        $createSql = $createTableRes[0]->$createSqlKey ?? reset($createTableRes[0]);
                        echo $createSql.";\n\n";
                    }
                } catch (Exception $e) {
                    echo "-- Error getting CREATE TABLE for {$table}: ".$e->getMessage()."\n\n";

                    continue;
                }

                echo "-- Data untuk Tabel `{$table}`\n";

                DB::table($table)->orderBy(Schema::hasColumn($table, 'id') ? 'id' : DB::raw('1'))->chunk(200, function ($rows) use ($table, $pdo) {
                    if ($rows->isEmpty()) {
                        return;
                    }

                    $insertSql = "INSERT INTO `{$table}` VALUES ";
                    $valueRows = [];

                    foreach ($rows as $row) {
                        $values = [];
                        foreach ((array) $row as $val) {
                            if (is_null($val)) {
                                $values[] = 'NULL';
                            } elseif (is_bool($val)) {
                                $values[] = $val ? '1' : '0';
                            } elseif (is_numeric($val)) {
                                $values[] = $val;
                            } else {
                                $values[] = $pdo->quote((string) $val);
                            }
                        }
                        $valueRows[] = '('.implode(', ', $values).')';
                    }

                    echo $insertSql.implode(",\n", $valueRows).";\n";
                });

                echo "\n\n";
            }

            echo "SET FOREIGN_KEY_CHECKS=1;\n";
        }, $filename, [
            'Content-Type' => 'application/sql',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    public function restore(Request $request): RedirectResponse
    {
        $request->validate([
            'backup_file' => ['required', 'file', 'max:51200'], // max 50MB
        ]);

        $file = $request->file('backup_file');
        $extension = strtolower($file->getClientOriginalExtension());

        if (! in_array($extension, ['sql', 'txt'])) {
            return redirect()->back()->with('error', 'Format berkas tidak valid. Harap unggah berkas bertipe .sql');
        }

        $sqlContent = file_get_contents($file->getRealPath());

        if (empty(trim($sqlContent))) {
            return redirect()->back()->with('error', 'Berkas SQL kosong atau tidak dapat dibaca.');
        }

        try {
            DB::beginTransaction();
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');

            DB::unprepared($sqlContent);

            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            DB::commit();

            AuditLog::log(
                'database.restore',
                "Melakukan restore database dari berkas backup: {$file->getClientOriginalName()}",
                ['filename' => $file->getClientOriginalName(), 'file_size' => $file->getSize()]
            );

            return redirect()->back()->with('success', 'Database berhasil dipulihkan dari berkas cadangan.');
        } catch (Exception $e) {
            DB::rollBack();
            try {
                DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            } catch (Exception $ex) {
            }

            return redirect()->back()->with('error', 'Gagal memulihkan database: '.$e->getMessage());
        }
    }
}
