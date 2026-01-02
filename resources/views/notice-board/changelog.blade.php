@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto space-y-4">
    {{-- Header --}}
    <div class="text-center py-6">
        <div class="w-14 h-14 mx-auto mb-3 rounded-full bg-primary/10 flex items-center justify-center">
            <x-lucide-scroll-text class="h-6 w-6 text-primary" />
        </div>
        <h1 class="text-xl font-bold text-foreground mb-1">Changelog & Updates</h1>
        <p class="text-[11px] text-muted-foreground">Stay up to date with the latest improvements and fixes</p>
    </div>

    {{-- Filter Tabs --}}
    <div class="flex items-center justify-center gap-1.5 flex-wrap">
        <a href="{{ route('changelog') }}" class="px-3 py-1.5 text-[11px] font-medium rounded-md transition-colors {{ !request('type') ? 'bg-primary text-primary-foreground' : 'bg-muted text-muted-foreground hover:bg-muted/80' }}">
            All
        </a>
        @foreach(['changelog' => 'Updates', 'feature' => 'Features', 'resolved' => 'Fixes', 'bug_report' => 'Known Issues'] as $key => $label)
            <a href="{{ route('changelog', ['type' => $key]) }}" class="px-3 py-1.5 text-[11px] font-medium rounded-md transition-colors {{ request('type') == $key ? 'bg-primary text-primary-foreground' : 'bg-muted text-muted-foreground hover:bg-muted/80' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    {{-- Timeline --}}
    <div class="relative">
        {{-- Timeline Line --}}
        <div class="absolute left-5 top-0 bottom-0 w-0.5 bg-border"></div>

        <div class="space-y-4">
            @forelse($changelogs as $item)
                @php $typeConfig = $item->type_config; @endphp
                <div class="relative pl-12">
                    {{-- Timeline Dot --}}
                    <div class="absolute left-3 -translate-x-1/2 w-5 h-5 rounded-full {{ $typeConfig['bg'] }} border-4 border-background flex items-center justify-center">
                        <i class="{{ $typeConfig['icon'] }} {{ $typeConfig['text'] }} text-[8px]"></i>
                    </div>

                    {{-- Content Card --}}
                    <x-card class="overflow-hidden border-l-2 {{ $typeConfig['border'] ?? 'border-l-primary' }}">
                        <div class="p-3 border-b border-border bg-muted/30">
                            <div class="flex items-center justify-between flex-wrap gap-2">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <h3 class="text-[11px] font-semibold text-foreground">{{ $item->title }}</h3>
                                    @if($item->version)
                                        <span class="text-[8px] px-1.5 py-0.5 rounded-full bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400 font-medium">v{{ $item->version }}</span>
                                    @endif
                                    <span class="text-[8px] px-1.5 py-0.5 rounded-full {{ $typeConfig['bg'] }} {{ $typeConfig['text'] }} font-medium">{{ $typeConfig['label'] }}</span>
                                </div>
                                <span class="text-[9px] text-muted-foreground flex items-center">
                                    <x-lucide-calendar class="h-2.5 w-2.5 mr-1" />{{ $item->created_at->format('M d, Y') }}
                                </span>
                            </div>
                        </div>
                        <div class="p-3">
                            <div class="prose prose-sm dark:prose-invert max-w-none text-[11px] text-muted-foreground leading-relaxed">
                                {!! nl2br(e($item->content)) !!}
                            </div>
                        </div>
                    </x-card>
                </div>
            @empty
                {{-- Empty State --}}
                <div class="text-center py-12">
                    <div class="w-14 h-14 mx-auto mb-3 rounded-full bg-muted flex items-center justify-center">
                        <x-lucide-file-text class="h-6 w-6 text-muted-foreground" />
                    </div>
                    <h3 class="text-sm font-medium text-foreground mb-1">No entries found</h3>
                    <p class="text-[11px] text-muted-foreground">Check back later for updates</p>
                </div>
            @endforelse
        </div>
    </div>

    {{-- Pagination --}}
    @if($changelogs->hasPages())
        <div class="flex justify-center pt-4">
            {{ $changelogs->links() }}
        </div>
    @endif
</div>
@endsection