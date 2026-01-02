{{-- resources/views/checkout/inactive.blade.php --}}
@extends('layouts.captive')

@section('content')
<div class="min-h-screen bg-gradient-to-br from-slate-100 to-slate-200 dark:from-slate-900 dark:to-slate-800 flex items-center justify-center p-4">
    <x-card class="max-w-sm w-full p-8 text-center">
        <div class="w-16 h-16 mx-auto mb-4 bg-amber-100 dark:bg-amber-900/30 rounded-full flex items-center justify-center">
            <x-lucide-user-x class="h-8 w-8 text-amber-500" />
        </div>
        <h1 class="text-xl font-bold text-foreground mb-2">Account Inactive</h1>
        <p class="text-sm text-muted-foreground">This account is currently inactive. Please contact your internet provider.</p>
    </x-card>
</div>
@endsection