{{-- resources/views/checkout/invalid.blade.php --}}
@extends('layouts.captive')

@section('content')
<div class="min-h-screen bg-gradient-to-br from-slate-100 to-slate-200 dark:from-slate-900 dark:to-slate-800 flex items-center justify-center p-4">
    <x-card class="max-w-sm w-full p-8 text-center">
        <div class="w-16 h-16 mx-auto mb-4 bg-red-100 dark:bg-red-900/30 rounded-full flex items-center justify-center">
            <x-lucide-link-2-off class="h-8 w-8 text-red-500" />
        </div>
        <h1 class="text-xl font-bold text-foreground mb-2">Invalid Link</h1>
        <p class="text-sm text-muted-foreground">This checkout link is not valid. Please contact your internet provider for assistance.</p>
    </x-card>
</div>
@endsection