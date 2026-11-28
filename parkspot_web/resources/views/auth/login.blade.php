@extends('layouts.app', ['hideNav' => true, 'user' => []])

@section('title', 'Sign In')

@section('content')
<div class="flex-1 flex items-center justify-center px-6 py-12">
    <div class="w-full max-w-[380px]">
        <div class="mb-7">
            <h1 class="text-[28px] font-bold tracking-tight text-[#18181B]">Sign In</h1>
            <p class="mt-1.5 text-sm text-[#52525B]">Sign in with your staff account.</p>
        </div>

        <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
            @csrf
            <div>
                <label for="identifier" class="block text-sm font-medium text-[#18181B] mb-1.5">Email or Username</label>
                <input id="identifier" name="identifier" type="text" value="{{ old('identifier') }}" required autofocus
                       placeholder="Enter email or username"
                       class="w-full h-12 px-3.5 rounded-lg border-[1.5px] border-[#8A8A93] bg-white text-[15px] text-[#18181B] focus:outline-none focus:border-[#1B365D]">
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-[#18181B] mb-1.5">Password</label>
                <input id="password" name="password" type="password" required
                       placeholder="Enter password"
                       class="w-full h-12 px-3.5 rounded-lg border-[1.5px] border-[#8A8A93] bg-white text-[15px] text-[#18181B] focus:outline-none focus:border-[#1B365D]">
            </div>

            <button type="submit"
                    class="w-full h-12 rounded-lg bg-[#1B365D] hover:bg-[#14294A] text-white font-bold text-[15px] transition-colors cursor-pointer">
                Sign In
            </button>
        </form>
    </div>
</div>
@endsection
