@extends('layouts.app')

@section('content')
<div x-data="{ search: '' }" class="space-y-3">
    
    {{-- Breadcrumb --}}
    <nav class="flex text-[11px]" aria-label="Breadcrumb">
        <ol class="inline-flex items-center space-x-1">
            <li>
                <a href="{{ route('home') }}" class="text-muted-foreground hover:text-foreground">
                    <x-lucide-home class="h-3 w-3" />
                </a>
            </li>
            <li><x-lucide-chevron-right class="h-3 w-3 text-muted-foreground" /></li>
            <li class="text-foreground font-medium">SMS Templates</li>
        </ol>
    </nav>

    {{-- Page Header --}}
    <x-card class="p-3">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="p-2 rounded-lg bg-primary/10">
                    <x-lucide-message-square-text class="h-5 w-5 text-primary" />
                </div>
                <div>
                    <h1 class="text-base font-bold text-foreground">SMS Templates</h1>
                    <p class="text-[11px] text-muted-foreground">Manage SMS notification templates</p>
                </div>
            </div>
            
            <div class="flex flex-wrap items-center gap-2">
                {{-- Search --}}
                <div class="relative">
                    <x-lucide-search class="absolute left-2.5 top-1/2 -translate-y-1/2 h-3 w-3 text-muted-foreground" />
                    <input 
                        type="text" 
                        x-model="search"
                        placeholder="Search templates..."
                        class="h-8 w-48 pl-8 pr-3 text-[11px] rounded-md border border-input bg-background placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                    >
                </div>
                
                @can('send bulk sms')
                <x-dialog>
                    <x-dialog.trigger class="h-8 text-[11px] px-3 inline-flex items-center justify-center rounded-md border border-input bg-background hover:bg-accent transition-colors">
                        <x-lucide-send class="h-3 w-3 mr-1.5" />
                        Bulk SMS
                    </x-dialog.trigger>
                    <x-dialog.content class="sm:max-w-lg">
                        <x-dialog.header>
                            <x-dialog.title>Send Bulk SMS</x-dialog.title>
                            <x-dialog.description>Send SMS to multiple customers at once</x-dialog.description>
                        </x-dialog.header>
                        <div class="py-3">
                            @include('sms.bulk')
                        </div>
                    </x-dialog.content>
                </x-dialog>
                @endcan
                
                @can('create sms template')
                <x-dialog>
                    <x-dialog.trigger class="h-8 text-[11px] px-3 inline-flex items-center justify-center rounded-md bg-primary text-primary-foreground hover:bg-primary/90">
                        <x-lucide-plus class="h-3 w-3 mr-1.5" />
                        Create Template
                    </x-dialog.trigger>
                    <x-dialog.content class="sm:max-w-lg">
                        <x-dialog.header>
                            <x-dialog.title>Create SMS Template</x-dialog.title>
                            <x-dialog.description>Add a new SMS notification template</x-dialog.description>
                        </x-dialog.header>
                        <div class="py-3">
                            @include('sms.create')
                        </div>
                    </x-dialog.content>
                </x-dialog>
                @endcan
            </div>
        </div>
    </x-card>

    {{-- Stats Cards --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-blue-500/10">
                    <x-lucide-file-text class="h-4 w-4 text-blue-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Total Templates</p>
                    <p class="text-sm font-bold text-foreground">{{ $smsTemplates->total() }}</p>
                </div>
            </div>
        </x-card>
        
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-emerald-500/10">
                    <x-lucide-check-circle class="h-4 w-4 text-emerald-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Active</p>
                    <p class="text-sm font-bold text-emerald-600">{{ $smsTemplates->where('status', '1')->count() }}</p>
                </div>
            </div>
        </x-card>
        
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-purple-500/10">
                    <x-lucide-settings class="h-4 w-4 text-purple-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">System</p>
                    <p class="text-sm font-bold text-purple-600">{{ $smsTemplates->where('is_system', '1')->count() }}</p>
                </div>
            </div>
        </x-card>
        
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-amber-500/10">
                    <x-lucide-pen-tool class="h-4 w-4 text-amber-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Custom</p>
                    <p class="text-sm font-bold text-amber-600">{{ $smsTemplates->where('is_system', '0')->count() }}</p>
                </div>
            </div>
        </x-card>
    </div>

    {{-- Templates Table --}}
    <x-card>
        <div class="overflow-x-auto">
            <table class="w-full text-[11px]">
                <thead class="bg-muted/50">
                    <tr>
                        <th class="px-3 py-2.5 text-left font-medium text-muted-foreground">{{ __('Name') }}</th>
                        <th class="px-3 py-2.5 text-left font-medium text-muted-foreground min-w-[300px]">{{ __('Template') }}</th>
                        <th class="px-3 py-2.5 text-center font-medium text-muted-foreground">{{ __('Status') }}</th>
                        <th class="px-3 py-2.5 text-center font-medium text-muted-foreground">{{ __('Type') }}</th>
                        @if (Gate::check('edit sms template') || Gate::check('delete sms template') || Gate::check('show sms template'))
                        <th class="px-3 py-2.5 text-center font-medium text-muted-foreground">{{ __('Actions') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse ($smsTemplates as $sms)
                    <tr 
                        class="hover:bg-muted/30 transition-colors"
                        x-show="search === '' || '{{ strtolower($sms->type) }}'.includes(search.toLowerCase()) || '{{ strtolower($sms->template) }}'.includes(search.toLowerCase())"
                    >
                        <td class="px-3 py-3">
                            <div class="flex items-center gap-2">
                                <div class="p-1.5 rounded-md {{ $sms->is_system == '1' ? 'bg-purple-500/10' : 'bg-blue-500/10' }}">
                                    @if($sms->is_system == '1')
                                        <x-lucide-cog class="h-3.5 w-3.5 text-purple-500" />
                                    @else
                                        <x-lucide-message-square class="h-3.5 w-3.5 text-blue-500" />
                                    @endif
                                </div>
                                <div>
                                    <p class="font-semibold text-foreground">{{ $sms->type }}</p>
                                    <p class="text-[10px] text-muted-foreground">{{ $sms->name ?? 'Template' }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-3 py-3">
                            <div class="max-w-md">
                                <p class="text-muted-foreground text-[11px] leading-relaxed line-clamp-2">{{ $sms->template }}</p>
                                @if(strlen($sms->template) > 100)
                                <button 
                                    type="button" 
                                    class="text-[10px] text-primary hover:underline mt-1"
                                    x-data
                                    x-on:click="$dispatch('open-modal', { id: 'preview-{{ $sms->id }}' })"
                                >
                                    View full template
                                </button>
                                @endif
                            </div>
                        </td>
                        <td class="px-3 py-3 text-center">
                            @if($sms->status == '1')
                                <span class="inline-flex items-center text-[10px] px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400 font-medium">
                                    <x-lucide-check class="h-3 w-3 mr-1" />
                                    Active
                                </span>
                            @else
                                <span class="inline-flex items-center text-[10px] px-2 py-0.5 rounded bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400 font-medium">
                                    <x-lucide-pause class="h-3 w-3 mr-1" />
                                    Inactive
                                </span>
                            @endif
                        </td>
                        <td class="px-3 py-3 text-center">
                            @if($sms->is_system == '1')
                                <span class="inline-flex items-center text-[10px] px-2 py-0.5 rounded bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400 font-medium">
                                    <x-lucide-lock class="h-3 w-3 mr-1" />
                                    System
                                </span>
                            @else
                                <span class="inline-flex items-center text-[10px] px-2 py-0.5 rounded bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400 font-medium">
                                    <x-lucide-pen class="h-3 w-3 mr-1" />
                                    Custom
                                </span>
                            @endif
                        </td>
                        @if (Gate::check('edit sms template') || Gate::check('delete sms template') || Gate::check('show sms template'))
                        <td class="px-3 py-3">
                            <div class="flex items-center justify-center gap-1">
                                {{-- View/Preview --}}
                                <x-dialog>
                                    <x-dialog.trigger class="h-7 w-7 inline-flex items-center justify-center rounded bg-muted text-muted-foreground hover:bg-muted/80 transition-colors" title="Preview">
                                        <x-lucide-eye class="h-3.5 w-3.5" />
                                    </x-dialog.trigger>
                                    <x-dialog.content class="sm:max-w-lg">
                                        <x-dialog.header>
                                            <x-dialog.title>{{ $sms->type }}</x-dialog.title>
                                            <x-dialog.description>SMS Template Preview</x-dialog.description>
                                        </x-dialog.header>
                                        <div class="py-3">
                                            <div class="p-4 rounded-lg bg-muted/50 border border-border">
                                                <p class="text-sm text-foreground whitespace-pre-wrap">{{ $sms->template }}</p>
                                            </div>
                                            <div class="mt-4 p-3 rounded-lg bg-blue-500/10 border border-blue-500/20">
                                                <h4 class="text-[11px] font-semibold text-blue-700 dark:text-blue-400 mb-2">Available Variables:</h4>
                                                <div class="flex flex-wrap gap-1">
                                                    <code class="text-[10px] px-1.5 py-0.5 rounded bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400">{name}</code>
                                                    <code class="text-[10px] px-1.5 py-0.5 rounded bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400">{account}</code>
                                                    <code class="text-[10px] px-1.5 py-0.5 rounded bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400">{package}</code>
                                                    <code class="text-[10px] px-1.5 py-0.5 rounded bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400">{expiry}</code>
                                                    <code class="text-[10px] px-1.5 py-0.5 rounded bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400">{amount}</code>
                                                    <code class="text-[10px] px-1.5 py-0.5 rounded bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400">{company}</code>
                                                </div>
                                            </div>
                                        </div>
                                    </x-dialog.content>
                                </x-dialog>
                                
                                {{-- Edit --}}
                                @can('edit sms template')
                                <x-dialog>
                                    <x-dialog.trigger class="h-7 w-7 inline-flex items-center justify-center rounded bg-primary/10 text-primary hover:bg-primary/20 transition-colors" title="Edit">
                                        <x-lucide-pencil class="h-3.5 w-3.5" />
                                    </x-dialog.trigger>
                                    <x-dialog.content class="sm:max-w-lg">
                                        <x-dialog.header>
                                            <x-dialog.title>Edit Template</x-dialog.title>
                                            <x-dialog.description>Update {{ $sms->type }} template</x-dialog.description>
                                        </x-dialog.header>
                                        <div class="py-3">
                                            @include('sms.edit', ['sms' => $sms])
                                        </div>
                                    </x-dialog.content>
                                </x-dialog>
                                @endcan
                                
                                {{-- Delete --}}
                                @can('delete sms template')
                                    @if ($sms->is_system != '1')
                                    <form action="{{ route('sms.destroy', $sms->id) }}" method="POST" class="inline" onsubmit="return confirm('Delete this template?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="h-7 w-7 inline-flex items-center justify-center rounded bg-red-500/10 text-red-600 hover:bg-red-500/20 transition-colors" title="Delete">
                                            <x-lucide-trash-2 class="h-3.5 w-3.5" />
                                        </button>
                                    </form>
                                    @else
                                    <span class="h-7 w-7 inline-flex items-center justify-center rounded bg-muted/50 text-muted-foreground/50 cursor-not-allowed" title="System templates cannot be deleted">
                                        <x-lucide-lock class="h-3.5 w-3.5" />
                                    </span>
                                    @endif
                                @endcan
                            </div>
                        </td>
                        @endif
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ Gate::check('edit sms template') || Gate::check('delete sms template') || Gate::check('show sms template') ? 5 : 4 }}" class="px-3 py-12 text-center">
                            <div class="flex flex-col items-center justify-center">
                                <div class="w-12 h-12 rounded-full bg-muted flex items-center justify-center mb-3">
                                    <x-lucide-message-square-off class="h-6 w-6 text-muted-foreground" />
                                </div>
                                <p class="text-sm font-medium text-foreground mb-1">No SMS templates found</p>
                                <p class="text-[11px] text-muted-foreground mb-3">Create your first SMS template to get started</p>
                                @can('create sms template')
                                <x-dialog>
                                    <x-dialog.trigger class="h-8 text-[11px] px-3 inline-flex items-center justify-center rounded-md bg-primary text-primary-foreground hover:bg-primary/90">
                                        <x-lucide-plus class="h-3 w-3 mr-1.5" />
                                        Create Template
                                    </x-dialog.trigger>
                                    <x-dialog.content class="sm:max-w-lg">
                                        <x-dialog.header>
                                            <x-dialog.title>Create SMS Template</x-dialog.title>
                                            <x-dialog.description>Add a new SMS notification template</x-dialog.description>
                                        </x-dialog.header>
                                        <div class="py-3">
                                            @include('sms.create')
                                        </div>
                                    </x-dialog.content>
                                </x-dialog>
                                @endcan
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    {{-- Pagination --}}
    @if($smsTemplates->hasPages())
    <div class="flex justify-center">
        {{ $smsTemplates->links() }}
    </div>
    @endif

    {{-- Help Card --}}
    <x-card class="p-4">
        <div class="flex items-start gap-3">
            <div class="p-2 rounded-lg bg-blue-500/10">
                <x-lucide-help-circle class="h-5 w-5 text-blue-500" />
            </div>
            <div class="flex-1">
                <h3 class="text-sm font-semibold text-foreground mb-2">Template Variables</h3>
                <p class="text-[11px] text-muted-foreground mb-3">Use these variables in your templates to personalize messages:</p>
                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-2">
                    <div class="p-2 rounded-lg bg-muted/50 border border-border">
                        <code class="text-[10px] font-mono text-primary">{name}</code>
                        <p class="text-[9px] text-muted-foreground mt-0.5">Customer name</p>
                    </div>
                    <div class="p-2 rounded-lg bg-muted/50 border border-border">
                        <code class="text-[10px] font-mono text-primary">{account}</code>
                        <p class="text-[9px] text-muted-foreground mt-0.5">Account number</p>
                    </div>
                    <div class="p-2 rounded-lg bg-muted/50 border border-border">
                        <code class="text-[10px] font-mono text-primary">{package}</code>
                        <p class="text-[9px] text-muted-foreground mt-0.5">Package name</p>
                    </div>
                    <div class="p-2 rounded-lg bg-muted/50 border border-border">
                        <code class="text-[10px] font-mono text-primary">{expiry}</code>
                        <p class="text-[9px] text-muted-foreground mt-0.5">Expiry date</p>
                    </div>
                    <div class="p-2 rounded-lg bg-muted/50 border border-border">
                        <code class="text-[10px] font-mono text-primary">{amount}</code>
                        <p class="text-[9px] text-muted-foreground mt-0.5">Amount due</p>
                    </div>
                    <div class="p-2 rounded-lg bg-muted/50 border border-border">
                        <code class="text-[10px] font-mono text-primary">{company}</code>
                        <p class="text-[9px] text-muted-foreground mt-0.5">Company name</p>
                    </div>
                </div>
            </div>
        </div>
    </x-card>
</div>
@endsection