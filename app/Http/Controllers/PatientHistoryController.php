<?php

namespace App\Http\Controllers;
use App\Models\PatientHistory;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Carbon\Carbon;

class PatientHistoryController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function indexAdmin(Request $request)
    {
        if (Auth::check() && Auth::user()->role != 'admin') {
            return redirect()->route('dashboard')
                ->withErrors('You are not authorized to access this page');
        }
    
        // Validasi filter (tetap ada)
        $filters = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date'   => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);
    
        // Default: kalau filter kosong, pakai hari ini
        $startDate = $filters['start_date'] ?? Carbon::today()->toDateString();
        $endDate   = $filters['end_date']   ?? Carbon::today()->toDateString();
    
        $pagination = $this->resolvePerPage($request);
        $perPage = $pagination['perPage'];
        $perPageOptions = $pagination['options'];
    
        $historiesQuery = PatientHistory::orderBy('tanggal', 'desc')
            ->whereDate('tanggal', '>=', $startDate)
            ->whereDate('tanggal', '<=', $endDate);
    
        $histories = $perPage === 'all'
            ? $historiesQuery->get()
            : $historiesQuery->paginate($perPage)->appends($request->except('page'));
    
        // Supaya input filter di blade keisi (biar kelihatan default hari ini)
        $filters['start_date'] = $startDate;
        $filters['end_date']   = $endDate;
    
        return view('admin.patientsHistory.index', [
            'histories'       => $histories,
            'filters'         => $filters,
            'perPage'         => $perPage,
            'perPageOptions'  => $perPageOptions,
        ]);
    }

    public function editAdmin($id_history)
    {
        if (Auth::check() && Auth::user()->role != 'admin') {
            return redirect()->route('dashboard')
                             ->withErrors('You are not authorized to access this page');
        }

        $history = PatientHistory::findOrFail($id_history);
        return view('admin.patientsHistory.edit', compact('history'));
    }

    public function updateAdmin(Request $request, $id_history)
    {
        if (!Auth::check() || Auth::user()->role !== 'admin') {
            abort(403, 'Anda tidak berhak mengakses halaman ini.');
        }

        $history = PatientHistory::findOrFail($id_history);

        $validated = $request->validate([
            'nik' => [
                'required',
                'string',
                'regex:/^\d{16}$/',
            ],
            'nama' => ['required', 'string', 'max:255'],
            'gender' => ['required','in:Laki-laki,Perempuan'],
            'pernah_berobat' => ['required', 'in:Ya,Tidak'],
            'tanggal' => ['required', 'date'],
            'no_antrian' => ['required', 'integer', 'min:1'],
        ], [
            'nik.regex' => 'NIK harus 16 digit angka.',
        ]);

        $history->update($validated);

        return redirect()
            ->route('admin.patientsHistory.indexAdmin')
            ->with('success', 'Riwayat pasien berhasil diperbarui.');
    }

    public function destroyAdmin($id_history)
    {
        if (Auth::check() && Auth::user()->role != 'admin') {
            return redirect()->route('dashboard')
                             ->withErrors('You are not authorized to access this page');
        }

        $history = PatientHistory::findOrFail($id_history);
        $history->delete();

        return redirect()->route('admin.patientsHistory.indexAdmin')
                         ->with('success', 'Riwayat pasien berhasil dihapus.');
    }
}
