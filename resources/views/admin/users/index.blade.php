@extends('layouts.admin')
@section('title','Manajemen Pengguna')

@section('content')
<div class="px-4 pt-10 pb-8 min-h-[100svh] grid place-items-center">
  <div class="relative w-full max-w-6xl bg-slate-100 rounded-[22px] p-6 md:p-8">

    {{-- PILL HEADER --}}
    <div class="absolute -translate-x-1/2 -top-5 left-1/2">
      <div class="px-6 py-2 text-base font-semibold text-center text-white border rounded-full shadow md:text-lg border-slate-200 bg-brand-700 whitespace-nowrap">
        Manajemen Pengguna
      </div>
    </div>

    @php
      $perPageValue = (string) ($perPage ?? 10);
      $perPageOptionsList = $perPageOptions ?? [10,25,50,'all'];
      $queryParams = request()->except('per_page','page');

      // untuk history filter
      $historyParams = request()->except('history_page'); // biar pagination history jalan
    @endphp

    {{-- FLASH --}}
    @if(session('success'))
      <div class="px-4 py-2 mb-4 text-sm border rounded-lg border-emerald-200 bg-emerald-50 text-emerald-800">
        {{ session('success') }}
      </div>
    @endif
    @if ($errors->any())
      <div class="px-4 py-2 mb-4 text-sm text-red-700 border border-red-200 rounded-lg bg-red-50">
        Terjadi kesalahan. Silakan coba lagi.
      </div>
    @endif

    {{-- TOOLBAR (opsional tambah & cari) --}}
    <div class="flex flex-col w-full gap-3 mb-4 md:flex-row md:items-center md:justify-between">
      <div class="flex flex-col gap-3 md:flex-row md:items-center md:flex-wrap md:gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.users.createAdmin') }}"
            class="inline-flex items-center gap-2 px-4 py-2 text-sm text-white rounded-full bg-brand-700 hover:bg-brand-600">
            <x-heroicon-o-plus class="w-5 h-5"/> Tambah Admin
            </a>
        </div>

        @if (Route::has('admin.users.search'))
          <form method="GET" action="{{ route('admin.users.search') }}" class="md:w-72">
            <div class="relative">
              <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama/username/email"
                     class="w-full rounded-full bg-white border border-slate-200 px-4 py-2.5 pr-10
                            focus:outline-none focus:ring-2 focus:ring-brand-300 focus:border-brand-400
                            placeholder:text-slate-400 text-sm" />
                    <button type="submit"
                      class="absolute -translate-y-1/2 right-3 top-1/2 text-slate-400 hover:text-brand-700">
                <x-heroicon-o-magnifying-glass class="w-5 h-5"/>
              </button>
            </div>
          </form>
        @endif
      </div>

      <div class="md:ml-auto">
        <form method="GET" action="{{ url()->current() }}"
              class="flex items-center gap-2 text-sm text-slate-600">
          @foreach($queryParams as $name => $value)
            @if(is_array($value))
              @foreach($value as $item)
                <input type="hidden" name="{{ $name }}[]" value="{{ $item }}">
              @endforeach
            @else
              <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endif
          @endforeach
          <span class="text-slate-500">Tampilkan</span>
          <div class="relative">
            <select name="per_page" onchange="this.form.submit()"
                    class="rounded-full border border-slate-200 bg-white px-3 py-1.5 pr-8 text-sm focus:outline-none focus:ring-2 focus:ring-brand-200">
              @foreach($perPageOptionsList as $option)
                @php $label = $option === 'all' ? 'Semua' : $option; @endphp
                <option value="{{ $option }}" {{ $perPageValue === (string) $option ? 'selected' : '' }}>
                  {{ $label }} data
                </option>
              @endforeach
            </select>
            <span class="absolute inset-y-0 flex items-center pointer-events-none right-3 text-slate-400">
              <x-heroicon-o-chevron-down class="w-4 h-4" />
            </span>
          </div>
        </form>
      </div>
    </div>

    {{-- Tabel desktop --}}
    <div class="hidden md:block overflow-x-auto bg-white border rounded-2xl border-slate-200">
      <table class="min-w-full text-sm">
        <thead class="border-b bg-slate-50 text-slate-700 border-slate-200">
          <tr>
            <th class="px-4 py-3 font-medium text-left">Nama Lengkap</th>
            <th class="px-4 py-3 font-medium text-left">Username</th>
            <th class="px-4 py-3 font-medium text-left">Email</th>
            <th class="px-4 py-3 font-medium text-left">No Telepon</th>
            <th class="px-4 py-3 font-medium text-left">Status</th>
            <th class="px-4 py-3 font-medium text-left">Role</th>
            <th class="px-4 py-3 font-medium text-left">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-200">
          @forelse ($users as $u)
            <tr class="bg-white hover:bg-slate-50">
              <td class="px-4 py-3 font-medium text-slate-900">{{ $u->nama_lengkap ?? '—' }}</td>
              <td class="px-4 py-3">{{ $u->username ?? '—' }}</td>
              <td class="px-4 py-3">{{ $u->email ?? '—' }}</td>
              <td class="px-4 py-3">{{ $u->no_tel ?? '—' }}</td>
              <td class="px-4 py-3">
                @php $active = ($u->status ?? '') === 'active'; @endphp
                <span class="inline-flex items-center rounded-full {{ $active ? 'bg-emerald-600' : 'bg-slate-600' }} text-white text-xs px-2.5 py-1">
                  {{ ucfirst($u->status ?? 'unknown') }}
                </span>
              </td>
              <td class="px-4 py-3 capitalize">{{ $u->role ?? '—' }}</td>
              <td class="px-4 py-3">
                <div class="flex flex-wrap items-center gap-2">
                  <a href="{{ route('admin.users.editAdmin', $u->id_pengguna) }}"
                     class="inline-flex items-center gap-2 rounded-full border border-slate-300 px-3 py-1.5 text-sm hover:bg-slate-100">
                    <x-heroicon-o-pencil-square class="w-4 h-4"/> Edit
                  </a>

                  <form action="{{ route('admin.users.destroyAdmin', $u->id_pengguna) }}" method="POST"
                        class="inline-block" onsubmit="return confirm('Yakin ingin menghapus pengguna ini?');">
                    @csrf @method('DELETE')
                    <button type="submit"
                            class="inline-flex items-center gap-2 rounded-full bg-red-600 hover:bg-red-500 text-white px-3 py-1.5 text-sm">
                      <x-heroicon-o-trash class="w-4 h-4"/> Hapus
                    </button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" class="px-4 py-8 text-center text-slate-500">Belum ada pengguna.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    {{-- Kartu mobile --}}
    <div class="space-y-3 md:hidden">
      @forelse ($users as $u)
        @php $active = ($u->status ?? '') === 'active'; @endphp
        <article class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm">
          <p class="text-sm font-semibold text-slate-900">{{ $u->nama_lengkap ?? '—' }}</p>
          <p class="text-xs text-slate-500">{{ $u->email ?? '—' }}</p>
          <div class="mt-2 space-y-1 text-sm text-slate-600">
            <p>Username: {{ $u->username ?? '—' }}</p>
            <p>No. Telepon: {{ $u->no_tel ?? '—' }}</p>
          </div>
          <div class="mt-2 flex flex-wrap gap-2 text-xs">
            <span class="inline-flex items-center rounded-full {{ $active ? 'bg-emerald-600' : 'bg-slate-600' }} text-white px-3 py-1">{{ ucfirst($u->status ?? 'unknown') }}</span>
            <span class="inline-flex items-center rounded-full bg-slate-200 text-slate-700 px-3 py-1">Role: {{ $u->role ?? '—' }}</span>
          </div>
          <div class="mt-4 flex flex-wrap gap-2">
            <a href="{{ route('admin.users.editAdmin', $u->id_pengguna) }}"
               class="flex-1 min-w-[140px] inline-flex items-center justify-center gap-2 rounded-full border border-slate-300 px-3 py-1.5 text-sm hover:bg-slate-100">
              <x-heroicon-o-pencil-square class="w-4 h-4"/> Edit
            </a>
            <form action="{{ route('admin.users.destroyAdmin', $u->id_pengguna) }}" method="POST"
                  class="flex-1 min-w-[140px]"
                  onsubmit="return confirm('Yakin ingin menghapus pengguna ini?');">
              @csrf @method('DELETE')
              <button type="submit"
                      class="w-full inline-flex items-center justify-center gap-2 rounded-full bg-red-600 hover:bg-red-500 text-white px-3 py-1.5 text-sm">
                <x-heroicon-o-trash class="w-4 h-4"/> Hapus
              </button>
            </form>
          </div>
        </article>
      @empty
        <p class="text-center text-slate-500">Belum ada pengguna.</p>
      @endforelse
    </div>

    {{-- PAGINATION (USERS) --}}
    @if ($users instanceof \Illuminate\Pagination\AbstractPaginator)
      <div class="mt-4">
        {{ $users->links() }}
      </div>
    @endif

    {{-- ========================================= --}}
    {{-- ✅ HISTORY PENGGUNA (LOGIN/LOGOUT) --}}
    {{-- ========================================= --}}
    <div class="mt-8">
      <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between mb-3">
        <div class="px-5 py-1.5 inline-flex items-center gap-2 bg-white border border-slate-200 rounded-full text-[12px] text-slate-700">
          <x-heroicon-o-clock class="w-4 h-4"/>
          History Pengguna (Login/Logout)
        </div>

        <form method="GET" action="{{ url()->current() }}" class="flex flex-col md:flex-row gap-2 w-full md:w-auto">
          {{-- keep query users --}}
          @foreach(request()->except(['history_page','history_q','history_event','history_per_page']) as $name => $value)
            @if(is_array($value))
              @foreach($value as $item)
                <input type="hidden" name="{{ $name }}[]" value="{{ $item }}">
              @endforeach
            @else
              <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endif
          @endforeach

          <div class="relative w-full md:w-72">
            <input type="text" name="history_q" value="{{ request('history_q') }}" placeholder="Cari nama/username/email"
                   class="w-full rounded-full bg-white border border-slate-200 px-4 py-2.5 pr-10
                          focus:outline-none focus:ring-2 focus:ring-brand-300 focus:border-brand-400
                          placeholder:text-slate-400 text-sm" />
            <button type="submit"
                    class="absolute -translate-y-1/2 right-3 top-1/2 text-slate-400 hover:text-brand-700">
              <x-heroicon-o-magnifying-glass class="w-5 h-5"/>
            </button>
          </div>

          <select name="history_event"
                  class="rounded-full border border-slate-200 bg-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-200">
            <option value="">Semua Event</option>
            <option value="login"  {{ request('history_event') === 'login' ? 'selected' : '' }}>Login</option>
            <option value="logout" {{ request('history_event') === 'logout' ? 'selected' : '' }}>Logout</option>
          </select>

          <select name="history_per_page" onchange="this.form.submit()"
                  class="rounded-full border border-slate-200 bg-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-200">
            @foreach([10,25,50,100] as $opt)
              <option value="{{ $opt }}" {{ (int)request('history_per_page', 10) === $opt ? 'selected' : '' }}>
                {{ $opt }} data
              </option>
            @endforeach
          </select>

          <button type="submit"
                  class="inline-flex items-center justify-center rounded-full bg-brand-700 hover:bg-brand-600 text-white px-4 py-2 text-sm font-semibold">
            Terapkan
          </button>
        </form>
      </div>

      <div class="overflow-x-auto bg-white border rounded-2xl border-slate-200">
        <table class="min-w-full text-sm">
          <thead class="border-b bg-slate-50 text-slate-700 border-slate-200">
            <tr>
              <th class="px-4 py-3 font-medium text-left">Waktu</th>
              <th class="px-4 py-3 font-medium text-left">Pengguna</th>
              <th class="px-4 py-3 font-medium text-left">Role</th>
              <th class="px-4 py-3 font-medium text-left">Event</th>
              <th class="px-4 py-3 font-medium text-left">IP</th>
              <th class="px-4 py-3 font-medium text-left">User Agent</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200">
            @forelse($histories as $h)
              @php
                $isLogin = ($h->event ?? '') === 'login';
                $user = $h->user;
              @endphp
              <tr class="bg-white hover:bg-slate-50">
                <td class="px-4 py-3 text-slate-700">
                  {{ \Carbon\Carbon::parse($h->logged_at)->timezone('Asia/Jakarta')->format('d M Y H:i:s') }}
                </td>
                <td class="px-4 py-3 font-medium text-slate-900">
                  {{ $user->nama_lengkap ?? $user->username ?? $user->email ?? '—' }}
                  <div class="text-xs text-slate-500">{{ $user->email ?? '' }}</div>
                </td>
                <td class="px-4 py-3 capitalize text-slate-600">{{ $user->role ?? '—' }}</td>
                <td class="px-4 py-3">
                  <span class="inline-flex items-center rounded-full {{ $isLogin ? 'bg-emerald-600' : 'bg-slate-600' }} text-white text-xs px-2.5 py-1">
                    {{ strtoupper($h->event ?? '-') }}
                  </span>
                </td>
                <td class="px-4 py-3 text-slate-600">{{ $h->ip_address ?? '—' }}</td>
                <td class="px-4 py-3 text-slate-600 max-w-[320px] truncate" title="{{ $h->user_agent ?? '' }}">
                  {{ $h->user_agent ?? '—' }}
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="6" class="px-4 py-8 text-center text-slate-500">
                  Belum ada history login/logout.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      {{-- PAGINATION (HISTORY) --}}
      @if ($histories instanceof \Illuminate\Pagination\AbstractPaginator)
        <div class="mt-4">
          {{ $histories->links() }}
        </div>
      @endif
    </div>

  </div>
</div>
@endsection
