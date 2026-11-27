@extends('layouts.app', ['hideNav' => true, 'user' => []])

@section('title', 'Masuk Staf')

@section('content')
<div class="flex-1 flex items-center justify-center px-6 py-12">
    <div class="w-full max-w-[380px]">
        <div class="mb-7">
            <h1 class="text-[28px] font-bold tracking-tight text-[#18181B]">Masuk</h1>
            <p class="mt-1.5 text-sm text-[#52525B]">Masuk menggunakan akun staf terdaftar.</p>
        </div>

        <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
            @csrf
            <div>
                <label for="identifier" class="block text-sm font-medium text-[#18181B] mb-1.5">Email atau Username</label>
                <input id="identifier" name="identifier" type="text" value="{{ old('identifier') }}" required autofocus
                       placeholder="budi@parkspot.id atau petugas"
                       class="w-full h-12 px-3.5 rounded-lg border-[1.5px] border-[#8A8A93] bg-white text-[15px] text-[#18181B] focus:outline-none focus:border-[#1B365D]">
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-[#18181B] mb-1.5">Kata Sandi</label>
                <input id="password" name="password" type="password" required
                       placeholder="••••••••"
                       class="w-full h-12 px-3.5 rounded-lg border-[1.5px] border-[#8A8A93] bg-white text-[15px] text-[#18181B] focus:outline-none focus:border-[#1B365D]">
            </div>

            <button type="submit"
                    class="w-full h-12 rounded-lg bg-[#1B365D] hover:bg-[#14294A] text-white font-bold text-[15px] transition-colors cursor-pointer">
                Masuk
            </button>
        </form>

        <div class="mt-8 pt-5 border-t border-[#E4E4E7]">
            <p class="text-xs font-semibold text-[#52525B] mb-2.5">Akun Uji Cepat (Demo UKK)</p>
            <div class="grid grid-cols-3 gap-2 text-xs">
                <button type="button" onclick="fillLogin('petugas', 'petugas123')"
                        class="py-2 px-2 rounded-lg border border-[#D4D4D8] hover:border-[#1B365D] hover:bg-[#EEF2F6] text-[#18181B] font-medium cursor-pointer">
                    Petugas POS
                </button>
                <button type="button" onclick="fillLogin('admin', 'admin123')"
                        class="py-2 px-2 rounded-lg border border-[#D4D4D8] hover:border-[#1B365D] hover:bg-[#EEF2F6] text-[#18181B] font-medium cursor-pointer">
                    Admin
                </button>
                <button type="button" onclick="fillLogin('owner', 'owner123')"
                        class="py-2 px-2 rounded-lg border border-[#D4D4D8] hover:border-[#1B365D] hover:bg-[#EEF2F6] text-[#18181B] font-medium cursor-pointer">
                    Owner
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function fillLogin(id, pass) {
        document.getElementById('identifier').value = id;
        document.getElementById('password').value = pass;
    }
</script>
@endpush
