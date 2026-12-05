<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Controller untuk menampilkan riwayat log aktivitas dan mengekspornya ke CSV.
 */
class ActivityLogController extends Controller
{
    /**
     * Menampilkan daftar log aktivitas beserta filter pencarian, tipe, dan pengguna.
     */
    public function index(Request $request)
    {
        $query = ActivityLog::orderBy('created_at', 'desc');

        // Filter berdasarkan kata kunci pada deskripsi aktivitas atau nama pengguna
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('activity', 'like', "%{$search}%")
                    ->orWhere('user_name', 'like', "%{$search}%");
            });
        }

        // Filter berdasarkan tipe aktivitas jika dipilih selain 'all'
        if ($request->filled('type') && $request->input('type') !== 'all') {
            $query->where('activity_type', $request->input('type'));
        }

        // Filter berdasarkan nama pengguna jika dipilih selain 'all'
        if ($request->filled('user') && $request->input('user') !== 'all') {
            $query->where('user_name', $request->input('user'));
        }

        $logs = $query->paginate(15)->withQueryString();
        $users = User::pluck('name')->unique();

        return view('admin.logs.index', compact('logs', 'users'));
    }

    /**
     * Mengekspor data log aktivitas menjadi file CSV yang dapat diunduh langsung.
     */
    public function exportCsv(Request $request)
    {
        $fileName = 'Log_Aktivitas_ABS_Cafe_'.date('Ymd_His').'.csv';
        $logs = ActivityLog::orderBy('created_at', 'desc')->get();

        $headers = [
            'Content-type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=$fileName",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $columns = ['ID', 'Waktu', 'Pengguna', 'Peran', 'Aktivitas', 'Kategori', 'Alamat IP'];

        $callback = function () use ($logs, $columns) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($file, $columns);

            foreach ($logs as $l) {
                fputcsv($file, [
                    $l->id,
                    $l->created_at->format('d/m/Y H:i:s'),
                    $l->user_name,
                    strtoupper($l->role),
                    $l->activity,
                    strtoupper($l->activity_type),
                    $l->ip_address ?? '127.0.0.1',
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
