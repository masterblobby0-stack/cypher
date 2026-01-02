@php
    $dashboardNotices = collect([]);
    
    try {
        if (\Schema::hasTable('notice_boards')) {
            $user = auth()->user();
            
            $query = \App\Models\NoticeBoard::where('status', 'active')
                ->where('show_on_dashboard', true);
            
            // Handle start_date - include if NULL, 0000-00-00, or <= now
            $query->where(function ($q) {
                $q->whereNull('start_date')
                    ->orWhere('start_date', '0000-00-00')
                    ->orWhere('start_date', '0000-00-00 00:00:00')
                    ->orWhere('start_date', '<=', now());
            });
            
            // Handle end_date - include if NULL, 0000-00-00, or >= now
            $query->where(function ($q) {
                $q->whereNull('end_date')
                    ->orWhere('end_date', '0000-00-00')
                    ->orWhere('end_date', '0000-00-00 00:00:00')
                    ->orWhere('end_date', '>=', now());
            });
            
            // Filter superadmin_only notices
            if (!$user || $user->type !== 'super admin') {
                $query->where('superadmin_only', false);
            }
            
            // Exclude dismissed notices
            if ($user && \Schema::hasTable('notice_board_dismissals')) {
                $dismissedIds = \DB::table('notice_board_dismissals')
                    ->where('user_id', $user->id)
                    ->pluck('notice_board_id')
                    ->toArray();
                
                if (!empty($dismissedIds)) {
                    $query->whereNotIn('id', $dismissedIds);
                }
            }
            
            $dashboardNotices = $query->orderByDesc('is_pinned')
                ->orderByDesc('created_at')
                ->limit(5)
                ->get();
        }
    } catch (\Exception $e) {
        \Log::error('Notice Board Widget Error: ' . $e->getMessage());
        $dashboardNotices = collect([]);
    }
@endphp

<x-card class="overflow-hidden">
    {{-- Header --}}
    <div class="flex items-center justify-between p-3 border-b border-border">
        <div class="flex items-center gap-2">
            <div class="p-1.5 rounded-md bg-primary/10">
                <x-lucide-bell class="h-4 w-4 text-primary" />
            </div>
            <div>
                <h5 class="text-[11px] font-semibold text-foreground">Notices & Updates</h5>
                <p class="text-[9px] text-muted-foreground">
                    @if($dashboardNotices->count() > 0)
                        {{ $dashboardNotices->count() }} active
                    @else
                        System announcements
                    @endif
                </p>
            </div>
        </div>
        @if(Route::has('changelog'))
            <a href="{{ route('changelog') }}" class="text-[10px] text-primary hover:text-primary/80 font-medium inline-flex items-center">
                View All
                <x-lucide-chevron-right class="h-3 w-3 ml-0.5" />
            </a>
        @endif
    </div>
    
    {{-- Notices List --}}
    @if($dashboardNotices->count() > 0)
        <div class="divide-y divide-border max-h-80 overflow-y-auto">
            @foreach($dashboardNotices as $notice)
                @php 
                    $typeConfig = $notice->type_config ?? \App\Models\NoticeBoard::getTypes()[$notice->type] ?? [
                        'label' => ucfirst($notice->type),
                        'icon' => 'ri-information-line',
                        'bg' => 'bg-primary/10',
                        'text' => 'text-primary',
                    ];
                @endphp
                <div class="p-3 hover:bg-muted/30 transition-colors group" x-data="{ show: true }" x-show="show">
                    <div class="flex items-start gap-2.5">
                        {{-- Icon --}}
                        <div class="w-7 h-7 rounded-md {{ $typeConfig['bg'] ?? 'bg-primary/10' }} flex items-center justify-center flex-shrink-0">
                            @if(isset($typeConfig['icon']))
                                <i class="{{ $typeConfig['icon'] }} {{ $typeConfig['text'] ?? 'text-primary' }} text-xs"></i>
                            @else
                                <x-lucide-megaphone class="h-3.5 w-3.5 text-primary" />
                            @endif
                        </div>
                        
                        {{-- Content --}}
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-1.5 mb-0.5 flex-wrap">
                                <span class="text-[10px] font-semibold text-foreground">{{ $notice->title }}</span>
                                @if($notice->is_pinned)
                                    <x-lucide-pin class="h-2.5 w-2.5 text-amber-500" />
                                @endif
                                @if($notice->version)
                                    <span class="text-[8px] px-1 py-0.5 rounded bg-purple-100 text-purple-600 dark:bg-purple-900/30 dark:text-purple-400 font-medium">v{{ $notice->version }}</span>
                                @endif
                                <span class="text-[8px] px-1 py-0.5 rounded {{ $typeConfig['bg'] ?? 'bg-muted' }} {{ $typeConfig['text'] ?? 'text-muted-foreground' }} font-medium">
                                    {{ $typeConfig['label'] ?? ucfirst($notice->type) }}
                                </span>
                            </div>
                            <p class="text-[9px] text-muted-foreground line-clamp-2">{{ Str::limit(strip_tags($notice->content), 100) }}</p>
                            <p class="text-[8px] text-muted-foreground mt-1 flex items-center">
                                <x-lucide-clock class="h-2 w-2 mr-1" />{{ $notice->created_at->diffForHumans() }}
                            </p>
                        </div>
                        
                        {{-- Dismiss Button --}}
                        @if($notice->is_dismissible && Route::has('notice-board.dismiss'))
                            <button 
                                @click="fetch('{{ route('notice-board.dismiss', $notice) }}', { method: 'POST', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' } }).then(() => show = false)"
                                class="p-1 text-muted-foreground hover:text-foreground opacity-0 group-hover:opacity-100 transition-opacity rounded hover:bg-muted"
                                title="Dismiss">
                                <x-lucide-x class="h-3 w-3" />
                            </button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @else
        {{-- Empty State --}}
        <div class="p-6 text-center">
            <div class="w-12 h-12 mx-auto mb-3 rounded-full bg-muted flex items-center justify-center">
                <x-lucide-bell-off class="h-5 w-5 text-muted-foreground" />
            </div>
            <h3 class="text-[11px] font-medium text-foreground mb-1">No Active Notices</h3>
            <p class="text-[9px] text-muted-foreground mb-3">All caught up! Check back later for updates.</p>
            @if(auth()->user() && auth()->user()->type === 'super admin' && Route::has('notice-board.create'))
                <a href="{{ route('notice-board.create') }}" class="inline-flex items-center gap-1 px-2.5 py-1.5 text-[10px] font-medium rounded-md bg-primary text-primary-foreground hover:bg-primary/90 transition-colors">
                    <x-lucide-plus class="h-3 w-3" />
                    Create Notice
                </a>
            @endif
        </div>
    @endif
</x-card>