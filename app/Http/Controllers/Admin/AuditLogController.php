<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $query = AuditLog::with('user');

        $search = trim($request->input('search', ''));
        $actionCategory = $request->input('action_category', '');
        $userId = $request->input('user_id', '');
        $date = $request->input('date', '');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhere('action', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%");
            });
        }

        if ($actionCategory) {
            $query->where('action', 'like', "{$actionCategory}.%");
        }

        if ($userId) {
            $query->where('user_id', $userId);
        }

        if ($date) {
            $query->whereDate('created_at', $date);
        }

        $logs = $query->latest()->paginate(15)->withQueryString();
        $adminUsers = User::orderBy('name', 'asc')->get();

        $categories = [
            'user' => 'Manajemen Admin',
            'ujian' => 'Jadwal & Ujian',
            'peserta' => 'Data Peserta',
            'monitoring' => 'Monitoring & Reset Attempt',
            'hasil' => 'Hasil & Kelulusan',
            'setting' => 'Pengaturan Sistem',
            'database' => 'Backup & Restore DB',
        ];

        return view('admin.audit_logs.index', compact(
            'logs',
            'adminUsers',
            'categories',
            'search',
            'actionCategory',
            'userId',
            'date'
        ));
    }
}
