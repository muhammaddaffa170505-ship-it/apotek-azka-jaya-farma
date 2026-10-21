<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AktivitasController extends Controller
{
    /**
     * Menampilkan daftar riwayat aktivitas sistem (Khusus Pemilik).
     */
    public function index(Request $request)
    {
        $query = ActivityLog::with('user')->latest('id');

        // Filter Pengguna
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        // Filter Modul
        if ($request->filled('modul')) {
            $query->where('modul', $request->modul);
        }

        // Filter Tanggal
        if ($request->filled('tanggal_dari')) {
            $query->whereDate('created_at', '>=', $request->tanggal_dari);
        }
        if ($request->filled('tanggal_sampai')) {
            $query->whereDate('created_at', '<=', $request->tanggal_sampai);
        }

        // Pencarian Kata Kunci
        if ($request->filled('q')) {
            $search = $request->q;
            $query->where(function ($q) use ($search) {
                $q->where('aktivitas', 'like', "%{$search}%")
                  ->orWhere('deskripsi', 'like', "%{$search}%")
                  ->orWhere('ip_address', 'like', "%{$search}%");
            });
        }

        $logs = $query->paginate(25)->withQueryString();

        // Data Statistik untuk Header
        $totalLogs = ActivityLog::count();
        $todayLogs = ActivityLog::whereDate('created_at', Carbon::today())->count();
        
        // Modul-modul unik untuk dropdown filter
        $modulList = ActivityLog::select('modul')
            ->distinct()
            ->orderBy('modul')
            ->pluck('modul');

        // Daftar Pengguna untuk dropdown filter
        $users = User::orderBy('name')->get();

        return view('aktivitas.index', compact('logs', 'totalLogs', 'todayLogs', 'modulList', 'users'));
    }
}
