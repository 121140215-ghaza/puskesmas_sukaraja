<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserAuthHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function me()
    {
        $user = Auth::user();
        return view('users.profile', compact('user'));
    }

    public function editMe()
    {
        $user = Auth::user();
        return view('users.edit', compact('user'));
    }

    public function updateMe(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'username'     => [
                'required','string','max:50','alpha_dash',
                Rule::unique('users','username')->ignore($user->id_pengguna, 'id_pengguna')
            ],
            'email'        => [
                'required','email','max:255',
                Rule::unique('users','email')->ignore($user->id_pengguna, 'id_pengguna')
            ],
            'nama_lengkap' => 'required|string|max:255',
            'no_tel'       => 'nullable|string|max:15',
        ]);

        $user->update([
            'username'     => $validated['username'],
            'email'        => $validated['email'],
            'nama_lengkap' => $validated['nama_lengkap'],
            'no_tel'       => $validated['no_tel'] ?? null,
        ]);

        return redirect()->route('user.me')->with('success', 'Profil berhasil diperbarui.');
    }

    public function editPassword()
    {
        return view('users.changePassword');
    }

    public function updatePassword(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'current_password' => ['required','current_password'],
            'new_password'     => ['required','string','min:8','different:current_password','confirmed'],
        ]);

        $user->forceFill([
            'password' => Hash::make($request->new_password),
        ])->save();

        return redirect()->route('user.me')->with('success', 'Password berhasil diperbarui.');
    }

    public function indexAdmin(Request $request)
    {
        if (Auth::check() && Auth::user()->role !== 'admin') {
            return redirect()->route('dashboard')->withErrors('You are not authorized to access this page');
        }

        $pagination = $this->resolvePerPage($request);
        $perPage = $pagination['perPage'];
        $perPageOptions = $pagination['options'];

        // =====================
        // LIST USERS (existing)
        // =====================
        $query = User::orderBy('nama_lengkap');

        $users = $perPage === 'all'
            ? $query->get()
            : $query->paginate($perPage)->appends($request->except('page'));

        // =====================
        // ✅ HISTORY LOGIN/LOGOUT
        // =====================
        // Query params khusus history (biar pagination users & history tidak tabrakan)
        $historyPerPage = (int) ($request->get('history_per_page', 10));
        if ($historyPerPage <= 0) $historyPerPage = 10;

        $historiesQuery = UserAuthHistory::query()
            ->with('user') // butuh relasi di model UserAuthHistory
            ->orderBy('logged_at', 'desc');

        // Optional filter: cari berdasarkan nama/username/email (kalau ada input history_q)
        $historyQ = trim((string) $request->get('history_q', ''));
        if ($historyQ !== '') {
            $historiesQuery->whereHas('user', function ($q) use ($historyQ) {
                $q->where('nama_lengkap', 'like', "%{$historyQ}%")
                  ->orWhere('username', 'like', "%{$historyQ}%")
                  ->orWhere('email', 'like', "%{$historyQ}%");
            });
        }

        // Optional filter event login/logout
        $historyEvent = $request->get('history_event', '');
        if (in_array($historyEvent, ['login', 'logout'], true)) {
            $historiesQuery->where('event', $historyEvent);
        }

        // Pagination history pakai page name berbeda: history_page
        $histories = $historiesQuery
            ->paginate($historyPerPage, ['*'], 'history_page')
            ->appends($request->except(['page', 'history_page'])); // biar query tetap kebawa

        return view('admin.users.index', compact(
            'users',
            'perPage',
            'perPageOptions',
            'histories',
            'historyQ',
            'historyEvent',
            'historyPerPage'
        ));
    }

    public function createAdmin()
    {
        if (!Auth::check() || Auth::user()->role !== 'admin') {
            return redirect()->route('dashboard')->withErrors('You are not authorized to access this page');
        }

        return view('admin.users.create');
    }

    public function storeAdmin(Request $request)
    {
        if (!Auth::check() || Auth::user()->role !== 'admin') {
            return redirect()->route('dashboard')->withErrors('You are not authorized to access this page');
        }

        $validated = $request->validate([
            'username' => ['required','string','max:50','alpha_dash','unique:users,username'],
            'email'    => ['required','email','max:255','unique:users,email'],
            'password' => ['required','string','min:8','confirmed'],
        ]);

        User::create([
            'username'     => $validated['username'],
            'email'        => $validated['email'],
            'nama_lengkap' => $validated['username'],
            'status'       => 'active',
            'role'         => 'admin',
            'password'     => Hash::make($validated['password']),
        ]);

        return redirect()->route('admin.users.indexAdmin')->with('success', 'Admin baru berhasil dibuat.');
    }

    public function editAdmin($id_pengguna)
    {
        if (Auth::check() && Auth::user()->role !== 'admin') {
            return redirect()->route('dashboard')->withErrors('You are not authorized to access this page');
        }
        $user = User::findOrFail($id_pengguna);
        return view('admin.users.edit', compact('user'));
    }

    public function updateAdmin(Request $request, $id_pengguna)
    {
        if (Auth::check() && Auth::user()->role !== 'admin') {
            return redirect()->route('dashboard')->withErrors('You are not authorized to access this page');
        }

        $validated = $request->validate([
            'nama_lengkap' => 'required|string|max:255',
            'no_tel'       => 'required|string|max:15',
            'status'       => 'required|in:active,inactive',
            'role'         => 'required|in:admin,user',
        ]);

        $user = User::findOrFail($id_pengguna);
        $user->update([
            'nama_lengkap' => $validated['nama_lengkap'],
            'no_tel'       => $validated['no_tel'],
            'status'       => $validated['status'],
            'role'         => $validated['role'],
        ]);

        return redirect()->route('admin.users.indexAdmin')->with('success', 'User updated successfully');
    }

    public function destroyAdmin($id_pengguna)
    {
        if (Auth::check() && Auth::user()->role !== 'admin') {
            return redirect()->route('dashboard')->withErrors('You are not authorized to access this page');
        }

        $user = User::findOrFail($id_pengguna);
        $user->delete();

        return redirect()->route('admin.users.indexAdmin')->with('success', 'User deleted successfully');
    }
}
