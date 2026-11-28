@extends('layouts.app', ['hideNav' => true, 'user' => []])

@section('title', 'Masuk')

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
                       placeholder="Masukkan email atau username"
                       class="w-full h-12 px-3.5 rounded-lg border-[1.5px] border-[#8A8A93] bg-white text-[15px] text-[#18181B] focus:outline-none focus:border-[#1B365D]">
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-[#18181B] mb-1.5">Kata Sandi</label>
                <input id="password" name="password" type="password" required
                       placeholder="Masukkan kata sandi"
                       class="w-full h-12 px-3.5 rounded-lg border-[1.5px] border-[#8A8A93] bg-white text-[15px] text-[#18181B] focus:outline-none focus:border-[#1B365D]">
            </div>

            <button type="submit"
                    class="w-full h-12 rounded-lg bg-[#1B365D] hover:bg-[#14294A] text-white font-bold text-[15px] transition-colors cursor-pointer">
                Masuk
            </button>
        </form>
    </div>
</div>
@endsection
