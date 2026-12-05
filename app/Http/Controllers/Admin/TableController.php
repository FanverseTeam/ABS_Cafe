<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CafeSetting;
use App\Models\Table;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Controller untuk mengelola data meja cafe beserta base URL QR pemesanan.
 */
class TableController extends Controller
{
    /**
     * Menampilkan daftar meja yang diurutkan berdasarkan nomor dan membentuk base URL QR menu.
     */
    public function index()
    {
        $tables = Table::orderBy('number', 'asc')->get();
        $rawHost = trim((string) CafeSetting::get('order_base_url'));
        if (empty($rawHost)) {
            $rawHost = url('/');
        }
        // Bersihkan trailing slash dan suffix /menu sebelum menambahkan /menu secara konsisten
        $rawHost = rtrim(preg_replace('~/menu$~i', '', rtrim($rawHost, '/')), '/');
        $orderBaseUrl = $rawHost.'/menu';

        return view('admin.tables.index', compact('tables', 'orderBaseUrl'));
    }

    /**
     * Menyimpan data meja baru setelah memvalidasi keunikan nomor meja.
     */
    public function store(Request $request)
    {
        $request->validate([
            'number' => 'required|integer|unique:meja,number',
            'capacity' => 'required|integer|min:1',
            'status' => 'required|in:tersedia,terpakai,nonaktif',
            'location_notes' => 'nullable|string',
        ], [
            'number.unique' => 'Nomor meja ini sudah ada.',
        ]);

        $table = Table::create([
            'number' => $request->input('number'),
            'capacity' => $request->input('capacity'),
            'status' => $request->input('status'),
            'location_notes' => $request->input('location_notes'),
        ]);

        ActivityLog::create([
            'user_name' => Auth::user()->name,
            'role' => Auth::user()->role,
            'activity' => "Menambahkan meja nomor #{$table->number} (Kapasitas: {$table->capacity})",
            'activity_type' => 'meja',
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', "Meja #{$table->number} berhasil ditambahkan!");
    }

    /**
     * Memperbarui informasi meja yang sudah ada.
     */
    public function update(Request $request, $id)
    {
        $table = Table::findOrFail($id);

        $request->validate([
            'number' => 'required|integer|unique:meja,number,'.$table->id,
            'capacity' => 'required|integer|min:1',
            'status' => 'required|in:tersedia,terpakai,nonaktif',
            'location_notes' => 'nullable|string',
        ]);

        $table->update([
            'number' => $request->input('number'),
            'capacity' => $request->input('capacity'),
            'status' => $request->input('status'),
            'location_notes' => $request->input('location_notes'),
        ]);

        ActivityLog::create([
            'user_name' => Auth::user()->name,
            'role' => Auth::user()->role,
            'activity' => "Memperbarui meja #{$table->number}",
            'activity_type' => 'meja',
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', "Meja #{$table->number} berhasil diperbarui.");
    }

    /**
     * Mengubah status meja (tersedia, terpakai, atau nonaktif).
     */
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:tersedia,terpakai,nonaktif',
        ]);

        $table = Table::findOrFail($id);
        $status = $request->input('status');

        $table->update(['status' => $status]);

        ActivityLog::create([
            'user_name' => Auth::user()->name,
            'role' => Auth::user()->role,
            'activity' => "Mengubah status meja #{$table->number} menjadi {$status}",
            'activity_type' => 'meja',
            'ip_address' => request()->ip(),
        ]);

        return back()->with('success', "Status meja #{$table->number} diubah menjadi {$status}.");
    }

    /**
     * Menghapus data meja dari database dan mencatat log aktivitas.
     */
    public function destroy($id)
    {
        $table = Table::findOrFail($id);
        $num = $table->number;
        $table->delete();

        ActivityLog::create([
            'user_name' => Auth::user()->name,
            'role' => Auth::user()->role,
            'activity' => "Menghapus meja #{$num}",
            'activity_type' => 'meja',
            'ip_address' => request()->ip(),
        ]);

        return back()->with('success', "Meja #{$num} berhasil dihapus.");
    }
}
