@extends('layouts.app', ['hideNav' => true, 'user' => []])

@section('title', 'Sign In')

@section('content')
<div class="flex-1 flex items-center justify-center px-6 py-12">
    <div class="w-full max-w-[380px]">
        <div class="mb-10">
            <h1 class="text-[28px] font-bold tracking-tight text-[#18181B]">Sign In</h1>
            <p class="mt-1.5 text-sm text-[#52525B]">Sign in with your staff account.</p>
        </div>

        <form method="POST" action="{{ route('login.post') }}" class="space-y-6">
            @csrf
            <div>
                <label for="identifier" class="sr-only">Email or Username</label>
                <input id="identifier" name="identifier" type="text" value="{{ old('identifier') }}"
                       required autofocus autocomplete="username" spellcheck="false" autocapitalize="none" autocorrect="off" enterkeyhint="next"
                       placeholder="Email or Username"
                       class="w-full py-3 px-0.5 bg-transparent border-0 border-b border-[#D4D4D8] text-[15px] text-[#18181B] placeholder:text-[#71717A] focus:outline-none focus:border-b-2 focus:border-[#1B365D] transition-colors">
            </div>

            <div class="relative">
                <label for="password" class="sr-only">Password</label>
                <input id="password" name="password" type="password"
                       required autocomplete="current-password" enterkeyhint="done"
                       placeholder="Password"
                       class="w-full py-3 pl-0.5 pr-10 bg-transparent border-0 border-b border-[#D4D4D8] text-[15px] text-[#18181B] placeholder:text-[#71717A] focus:outline-none focus:border-b-2 focus:border-[#1B365D] transition-colors">
                <button type="button" id="toggle-password" aria-label="Show password" aria-pressed="false"
                        class="absolute right-0 top-1/2 -translate-y-1/2 p-1.5 text-[#52525B] hover:text-[#1B365D] transition-colors cursor-pointer">
                    <svg id="icon-eye-off" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.58 10.58a2 2 0 102.83 2.83M9.88 5.09A9.77 9.77 0 0112 4.8c5 0 9.27 3.11 11 7.5a11.8 11.8 0 01-4.17 5.26M6.61 6.61A11.77 11.77 0 001 12.3c1.73 4.39 6 7.5 11 7.5 1.56 0 3.05-.31 4.41-.87"/>
                    </svg>
                    <svg id="icon-eye-on" class="w-5 h-5 hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                </button>
            </div>

            <div class="pt-4">
                <button type="submit"
                        class="w-full h-12 rounded-[10px] bg-[#1B365D] hover:bg-[#14294A] text-white font-bold text-[15px] shadow-[0_6px_16px_rgba(27,54,93,0.20)] transition-colors cursor-pointer">
                    Sign In
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const btn = document.getElementById('toggle-password');
        const input = document.getElementById('password');
        const eyeOff = document.getElementById('icon-eye-off');
        const eyeOn = document.getElementById('icon-eye-on');
        if (!btn || !input) return;

        btn.addEventListener('click', () => {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-pressed', show ? 'true' : 'false');
            btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            eyeOff?.classList.toggle('hidden', show);
            eyeOn?.classList.toggle('hidden', !show);
        });
    })();
</script>
@endpush
