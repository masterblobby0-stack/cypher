@extends('layouts.app')

@section('content')
<div class="space-y-3">
    {{-- Breadcrumb --}}
    <nav class="flex text-[11px]" aria-label="Breadcrumb">
        <ol class="inline-flex items-center space-x-1">
            <li>
                <a href="{{ route('home') }}" class="text-muted-foreground hover:text-foreground">
                    <x-lucide-home class="h-3 w-3" />
                </a>
            </li>
            <li><x-lucide-chevron-right class="h-3 w-3 text-muted-foreground" /></li>
            <li class="text-foreground font-medium">{{ __('Captive Ads') }}</li>
        </ol>
    </nav>

    {{-- Validation Errors --}}
    @if ($errors->any())
    <div class="p-3 rounded-lg bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800">
        <div class="flex items-start gap-2">
            <x-lucide-alert-circle class="h-4 w-4 text-red-500 mt-0.5 flex-shrink-0" />
            <div>
                <p class="text-sm font-medium text-red-800 dark:text-red-400">{{ __('Please fix the following errors:') }}</p>
                <ul class="mt-1 text-[11px] text-red-700 dark:text-red-300 list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
    @endif

    {{-- Header Card --}}
    <x-card class="p-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-full bg-primary/10 flex items-center justify-center flex-shrink-0">
                    <x-lucide-megaphone class="h-6 w-6 text-primary" />
                </div>
                <div>
                    <h1 class="text-base font-bold text-foreground">{{ __('Captive Portal Advertisements') }}</h1>
                    <p class="text-[11px] text-muted-foreground">{{ __('Manage ads displayed on your hotspot login page') }}</p>
                </div>
            </div>
            
            <button type="button" onclick="openCreateModal()" class="h-9 px-4 inline-flex items-center justify-center rounded-md bg-primary text-primary-foreground text-sm font-medium hover:bg-primary/90 gap-2">
                <x-lucide-plus class="h-4 w-4" />
                <span>{{ __('Add New Ad') }}</span>
            </button>
        </div>
    </x-card>

    {{-- Stats Cards --}}
    @php
        $totalAds = $ads->count();
        $activeAds = $ads->where('is_active', true)->count();
        $bannerAds = $ads->where('type', 'banner')->count();
        $alertAds = $ads->where('type', 'alert')->count();
    @endphp
    
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2">
        <x-card class="p-3">
            <div class="flex items-center gap-3">
                <div class="p-2 rounded-lg bg-primary/10">
                    <x-lucide-layers class="h-5 w-5 text-primary" />
                </div>
                <div>
                    <p class="text-lg font-bold text-foreground">{{ $totalAds }}</p>
                    <p class="text-[10px] text-muted-foreground">Total Ads</p>
                </div>
            </div>
        </x-card>
        <x-card class="p-3">
            <div class="flex items-center gap-3">
                <div class="p-2 rounded-lg bg-emerald-500/10">
                    <x-lucide-check-circle class="h-5 w-5 text-emerald-500" />
                </div>
                <div>
                    <p class="text-lg font-bold text-foreground">{{ $activeAds }}</p>
                    <p class="text-[10px] text-muted-foreground">Active</p>
                </div>
            </div>
        </x-card>
        <x-card class="p-3">
            <div class="flex items-center gap-3">
                <div class="p-2 rounded-lg bg-blue-500/10">
                    <x-lucide-image class="h-5 w-5 text-blue-500" />
                </div>
                <div>
                    <p class="text-lg font-bold text-foreground">{{ $bannerAds }}</p>
                    <p class="text-[10px] text-muted-foreground">Banners</p>
                </div>
            </div>
        </x-card>
        <x-card class="p-3">
            <div class="flex items-center gap-3">
                <div class="p-2 rounded-lg bg-amber-500/10">
                    <x-lucide-bell class="h-5 w-5 text-amber-500" />
                </div>
                <div>
                    <p class="text-lg font-bold text-foreground">{{ $alertAds }}</p>
                    <p class="text-[10px] text-muted-foreground">Alerts</p>
                </div>
            </div>
        </x-card>
    </div>

    {{-- Ads Table Card --}}
    <x-card>
        <div class="p-3 border-b border-border">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-primary/10">
                    <x-lucide-list class="h-4 w-4 text-primary" />
                </div>
                <div>
                    <h5 class="text-sm font-semibold text-foreground">{{ __('All Advertisements') }}</h5>
                    <p class="text-[10px] text-muted-foreground">{{ __('Manage your captive portal ads') }}</p>
                </div>
            </div>
        </div>

        <div class="p-3">
            @if($ads->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-[11px]">
                    <thead class="bg-muted/50">
                        <tr>
                            <th class="px-3 py-2 text-left font-medium text-muted-foreground uppercase text-[10px]">{{ __('Order') }}</th>
                            <th class="px-3 py-2 text-left font-medium text-muted-foreground uppercase text-[10px]">{{ __('Type') }}</th>
                            <th class="px-3 py-2 text-left font-medium text-muted-foreground uppercase text-[10px]">{{ __('Title') }}</th>
                            <th class="px-3 py-2 text-left font-medium text-muted-foreground uppercase text-[10px] hidden sm:table-cell">{{ __('Preview') }}</th>
                            <th class="px-3 py-2 text-left font-medium text-muted-foreground uppercase text-[10px]">{{ __('Status') }}</th>
                            <th class="px-3 py-2 text-left font-medium text-muted-foreground uppercase text-[10px] hidden md:table-cell">{{ __('Duration') }}</th>
                            <th class="px-3 py-2 text-right font-medium text-muted-foreground uppercase text-[10px]">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach($ads as $ad)
                        <tr class="hover:bg-muted/30">
                            <td class="px-3 py-2">
                                <span class="w-7 h-7 rounded-full bg-muted inline-flex items-center justify-center text-[11px] font-medium text-foreground">
                                    {{ $ad->display_order }}
                                </span>
                            </td>
                            <td class="px-3 py-2">
                                @if($ad->type === 'video')
                                    <span class="inline-flex items-center gap-1 px-2 py-1 rounded-md bg-red-500/10 text-red-600 dark:text-red-400 text-[10px] font-medium">
                                        <x-lucide-video class="h-3 w-3" /> Video
                                    </span>
                                @elseif($ad->type === 'banner')
                                    <span class="inline-flex items-center gap-1 px-2 py-1 rounded-md bg-blue-500/10 text-blue-600 dark:text-blue-400 text-[10px] font-medium">
                                        <x-lucide-image class="h-3 w-3" /> Banner
                                    </span>
                                @elseif($ad->type === 'alert')
                                    <span class="inline-flex items-center gap-1 px-2 py-1 rounded-md bg-amber-500/10 text-amber-600 dark:text-amber-400 text-[10px] font-medium">
                                        <x-lucide-bell class="h-3 w-3" /> Alert
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-1 rounded-md bg-purple-500/10 text-purple-600 dark:text-purple-400 text-[10px] font-medium">
                                        <x-lucide-file-text class="h-3 w-3" /> Text
                                    </span>
                                @endif
                            </td>
                            <td class="px-3 py-2">
                                <span class="text-[11px] text-foreground font-medium">{{ $ad->title ?? '-' }}</span>
                            </td>
                            <td class="px-3 py-2 hidden sm:table-cell">
                                @if($ad->type === 'banner' && $ad->media_url)
                                    <img src="{{ $ad->media_url }}" alt="" class="h-8 w-14 object-cover rounded">
                                @elseif($ad->type === 'video' && $ad->media_url)
                                    <div class="w-14 h-8 bg-slate-900 rounded flex items-center justify-center">
                                        <x-lucide-play-circle class="h-4 w-4 text-white" />
                                    </div>
                                @elseif($ad->type === 'alert')
                                    <span class="px-2 py-0.5 rounded text-[9px] 
                                        @if($ad->alert_type === 'info') bg-blue-100 text-blue-600 dark:bg-blue-900/20 dark:text-blue-400
                                        @elseif($ad->alert_type === 'warning') bg-amber-100 text-amber-600 dark:bg-amber-900/20 dark:text-amber-400
                                        @elseif($ad->alert_type === 'success') bg-emerald-100 text-emerald-600 dark:bg-emerald-900/20 dark:text-emerald-400
                                        @else bg-red-100 text-red-600 dark:bg-red-900/20 dark:text-red-400
                                        @endif">
                                        {{ ucfirst($ad->alert_type ?? 'info') }}
                                    </span>
                                @else
                                    <span class="text-muted-foreground text-[10px]">{{ Str::limit($ad->content, 20) ?: '-' }}</span>
                                @endif
                            </td>
                            <td class="px-3 py-2">
                                <button type="button" 
                                        onclick="toggleAdStatus({{ $ad->id }}, this)" 
                                        class="relative inline-flex h-5 w-9 items-center rounded-full transition-colors focus:outline-none {{ $ad->is_active ? 'bg-primary' : 'bg-muted' }}"
                                        data-active="{{ $ad->is_active ? 'true' : 'false' }}">
                                    <span class="inline-block h-3.5 w-3.5 transform rounded-full bg-white shadow transition-transform {{ $ad->is_active ? 'translate-x-5' : 'translate-x-1' }}"></span>
                                </button>
                            </td>
                            <td class="px-3 py-2 hidden md:table-cell">
                                @if($ad->start_date || $ad->end_date)
                                    <span class="text-[10px] text-muted-foreground">
                                        {{ $ad->start_date?->format('M d') ?? 'Now' }} - {{ $ad->end_date?->format('M d') ?? '8' }}
                                    </span>
                                @else
                                    <span class="text-[10px] text-muted-foreground">{{ __('Always') }}</span>
                                @endif
                            </td>
                            <td class="px-3 py-2 text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <button type="button" 
                                            onclick='openEditModal(@json($ad), @json($ad->routers->pluck("id")))'
                                            class="w-7 h-7 rounded-md bg-blue-500/10 text-blue-500 inline-flex items-center justify-center hover:bg-blue-500/20 transition-colors">
                                        <x-lucide-pencil class="h-3.5 w-3.5" />
                                    </button>
                                    
                                    <form action="{{ route('captive-ads.destroy', $ad) }}" method="POST" class="inline delete-form">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="w-7 h-7 rounded-md bg-red-500/10 text-red-500 inline-flex items-center justify-center hover:bg-red-500/20 transition-colors">
                                            <x-lucide-trash-2 class="h-3.5 w-3.5" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
            {{-- Empty State --}}
            <div class="text-center py-12">
                <div class="w-16 h-16 rounded-full bg-muted flex items-center justify-center mx-auto mb-4">
                    <x-lucide-megaphone class="h-8 w-8 text-muted-foreground" />
                </div>
                <h5 class="text-foreground font-semibold mb-1">{{ __('No advertisements yet') }}</h5>
                <p class="text-muted-foreground text-[11px] mb-4 max-w-sm mx-auto">{{ __('Create your first ad to display on your captive portal login page') }}</p>
                
                <button type="button" onclick="openCreateModal()" class="h-9 px-4 inline-flex items-center justify-center rounded-md bg-primary text-primary-foreground text-sm font-medium hover:bg-primary/90 gap-2">
                    <x-lucide-plus class="h-4 w-4" />
                    {{ __('Create First Ad') }}
                </button>
            </div>
            @endif
        </div>
    </x-card>
</div>

{{-- Create Modal --}}
<div id="createModal" class="fixed inset-0 z-50 hidden">
    <div class="fixed inset-0 bg-black/50" onclick="closeCreateModal()"></div>
    <div class="fixed inset-0 flex items-center justify-center p-4 overflow-y-auto">
        <div class="bg-background rounded-lg shadow-xl border border-border w-full max-w-2xl relative my-8" onclick="event.stopPropagation()">
            <form action="{{ route('captive-ads.store') }}" method="POST" enctype="multipart/form-data" id="createForm">
                @csrf
                
                {{-- Modal Header --}}
                <div class="p-4 border-b border-border flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="p-2 rounded-lg bg-primary/10">
                            <x-lucide-megaphone class="h-5 w-5 text-primary" />
                        </div>
                        <div>
                            <h3 class="text-sm font-semibold text-foreground">{{ __('Create Advertisement') }}</h3>
                            <p class="text-[10px] text-muted-foreground">{{ __('Add a new ad to your captive portal') }}</p>
                        </div>
                    </div>
                    <button type="button" onclick="closeCreateModal()" class="w-8 h-8 rounded-md hover:bg-muted flex items-center justify-center transition-colors">
                        <x-lucide-x class="h-5 w-5 text-muted-foreground" />
                    </button>
                </div>

                {{-- Modal Body --}}
                <div class="p-4 max-h-[60vh] overflow-y-auto">
                    <div class="space-y-4">
                        
                        {{-- Ad Type Selection using native SELECT --}}
                        <div class="space-y-1">
                            <label class="text-[10px] font-medium text-foreground">{{ __('Ad Type') }} <span class="text-destructive">*</span></label>
                            <select name="type" id="createType" required class="w-full h-9 text-[11px] rounded-md border border-input bg-background px-3 focus:outline-none focus:ring-2 focus:ring-ring">
                                <option value="banner" selected>??? Banner Image</option>
                                <option value="video">?? Video</option>
                                <option value="alert">?? Alert/Notice</option>
                                <option value="text">?? Text Promo</option>
                            </select>
                        </div>

                        {{-- Title --}}
                        <div class="space-y-1">
                            <label class="text-[10px] font-medium text-foreground">{{ __('Title') }}</label>
                            <input type="text" name="title" placeholder="{{ __('Optional title for the ad') }}" class="w-full h-9 text-[11px] rounded-md border border-input bg-background px-3 focus:outline-none focus:ring-2 focus:ring-ring" />
                        </div>

                        {{-- Media Field (for banner/video) --}}
                        <div id="createMediaField" class="space-y-1">
                            <label class="text-[10px] font-medium text-foreground">{{ __('Media File') }} <span class="text-destructive">*</span></label>
                            <input type="file" name="media" accept="image/*,video/mp4,video/webm" class="w-full h-9 text-[11px] rounded-md border border-input bg-background px-3 py-1.5 focus:outline-none focus:ring-2 focus:ring-ring file:mr-2 file:py-1 file:px-2 file:rounded file:border-0 file:text-[10px] file:bg-muted file:text-foreground" />
                            <p class="text-[10px] text-muted-foreground">{{ __('Max 20MB. Images: JPG, PNG, GIF. Videos: MP4, WebM') }}</p>
                        </div>

                        {{-- Content Field (for alert/text) --}}
                        <div id="createContentField" class="space-y-1" style="display: none;">
                            <label class="text-[10px] font-medium text-foreground">{{ __('Content') }} <span class="text-destructive">*</span></label>
                            <textarea name="content" id="createContent" rows="3" placeholder="{{ __('Enter your message here...') }}" class="w-full text-[11px] rounded-md border border-input bg-background px-3 py-2 resize-none focus:outline-none focus:ring-2 focus:ring-ring"></textarea>
                        </div>

                        {{-- Alert Type Field --}}
                        <div id="createAlertTypeField" class="space-y-1" style="display: none;">
                            <label class="text-[10px] font-medium text-foreground">{{ __('Alert Style') }}</label>
                            <select name="alert_type" id="createAlertType" class="w-full h-9 text-[11px] rounded-md border border-input bg-background px-3 focus:outline-none focus:ring-2 focus:ring-ring">
                                <option value="info" selected>?? Info (Blue)</option>
                                <option value="warning">?? Warning (Yellow)</option>
                                <option value="success">? Success (Green)</option>
                                <option value="danger">? Danger (Red)</option>
                            </select>
                        </div>

                        {{-- Dates --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="space-y-1">
                                <label class="text-[10px] font-medium text-foreground">{{ __('Start Date') }} <span class="text-muted-foreground">(optional)</span></label>
                                <input type="datetime-local" name="start_date" class="w-full h-9 text-[11px] rounded-md border border-input bg-background px-3 focus:outline-none focus:ring-2 focus:ring-ring" />
                            </div>
                            <div class="space-y-1">
                                <label class="text-[10px] font-medium text-foreground">{{ __('End Date') }} <span class="text-muted-foreground">(optional)</span></label>
                                <input type="datetime-local" name="end_date" class="w-full h-9 text-[11px] rounded-md border border-input bg-background px-3 focus:outline-none focus:ring-2 focus:ring-ring" />
                            </div>
                        </div>

                        {{-- Order & Routers --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="space-y-1">
                                <label class="text-[10px] font-medium text-foreground">{{ __('Display Order') }}</label>
                                <input type="number" name="display_order" value="0" min="0" class="w-full h-9 text-[11px] rounded-md border border-input bg-background px-3 focus:outline-none focus:ring-2 focus:ring-ring" />
                                <p class="text-[9px] text-muted-foreground">{{ __('Lower numbers appear first') }}</p>
                            </div>
                            <div class="space-y-1">
                                <label class="text-[10px] font-medium text-foreground">{{ __('Target Routers') }}</label>
                                <select name="routers[]" multiple class="w-full h-20 text-[11px] rounded-md border border-input bg-background px-3 py-2 focus:outline-none focus:ring-2 focus:ring-ring">
                                    @foreach($routers as $router)
                                    <option value="{{ $router->id }}">{{ $router->name }}</option>
                                    @endforeach
                                </select>
                                <p class="text-[9px] text-muted-foreground">{{ __('Leave empty for all routers') }}</p>
                            </div>
                        </div>

                        {{-- Active Toggle --}}
                        <div class="flex items-center gap-3 p-3 rounded-lg bg-muted/50">
                            <input type="checkbox" name="is_active" id="createIsActive" value="1" checked class="w-4 h-4 rounded border-input text-primary focus:ring-primary">
                            <label for="createIsActive" class="text-[11px] font-medium text-foreground cursor-pointer">{{ __('Active - Show this ad on captive portal') }}</label>
                        </div>
                    </div>
                </div>

                {{-- Modal Footer --}}
                <div class="p-4 border-t border-border flex justify-end gap-2">
                    <button type="button" onclick="closeCreateModal()" class="h-9 px-4 text-[11px] rounded-md border border-input bg-background hover:bg-muted font-medium">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" class="h-9 px-4 text-[11px] rounded-md bg-primary text-primary-foreground hover:bg-primary/90 font-medium inline-flex items-center gap-1">
                        <x-lucide-check class="h-4 w-4" />
                        {{ __('Create Ad') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Edit Modal --}}
<div id="editModal" class="fixed inset-0 z-50 hidden">
    <div class="fixed inset-0 bg-black/50" onclick="closeEditModal()"></div>
    <div class="fixed inset-0 flex items-center justify-center p-4 overflow-y-auto">
        <div class="bg-background rounded-lg shadow-xl border border-border w-full max-w-2xl relative my-8" onclick="event.stopPropagation()">
            <form id="editForm" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                
                {{-- Modal Header --}}
                <div class="p-4 border-b border-border flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="p-2 rounded-lg bg-blue-500/10">
                            <x-lucide-pencil class="h-5 w-5 text-blue-500" />
                        </div>
                        <div>
                            <h3 class="text-sm font-semibold text-foreground">{{ __('Edit Advertisement') }}</h3>
                            <p class="text-[10px] text-muted-foreground">{{ __('Update ad settings') }}</p>
                        </div>
                    </div>
                    <button type="button" onclick="closeEditModal()" class="w-8 h-8 rounded-md hover:bg-muted flex items-center justify-center transition-colors">
                        <x-lucide-x class="h-5 w-5 text-muted-foreground" />
                    </button>
                </div>

                {{-- Modal Body --}}
                <div class="p-4 max-h-[60vh] overflow-y-auto">
                    <div class="space-y-4">
                        
                        {{-- Ad Type Selection --}}
                        <div class="space-y-1">
                            <label class="text-[10px] font-medium text-foreground">{{ __('Ad Type') }} <span class="text-destructive">*</span></label>
                            <select name="type" id="editType" required class="w-full h-9 text-[11px] rounded-md border border-input bg-background px-3 focus:outline-none focus:ring-2 focus:ring-ring">
                                <option value="banner">??? Banner Image</option>
                                <option value="video">?? Video</option>
                                <option value="alert">?? Alert/Notice</option>
                                <option value="text">?? Text Promo</option>
                            </select>
                        </div>

                        {{-- Title --}}
                        <div class="space-y-1">
                            <label class="text-[10px] font-medium text-foreground">{{ __('Title') }}</label>
                            <input type="text" name="title" id="editTitle" placeholder="{{ __('Optional title') }}" class="w-full h-9 text-[11px] rounded-md border border-input bg-background px-3 focus:outline-none focus:ring-2 focus:ring-ring" />
                        </div>

                        {{-- Media Field --}}
                        <div id="editMediaField" class="space-y-1">
                            <label class="text-[10px] font-medium text-foreground">{{ __('Media File') }}</label>
                            <div id="editCurrentMedia" class="mb-2"></div>
                            <input type="file" name="media" accept="image/*,video/mp4,video/webm" class="w-full h-9 text-[11px] rounded-md border border-input bg-background px-3 py-1.5 focus:outline-none focus:ring-2 focus:ring-ring file:mr-2 file:py-1 file:px-2 file:rounded file:border-0 file:text-[10px] file:bg-muted file:text-foreground" />
                            <p class="text-[10px] text-muted-foreground">{{ __('Leave empty to keep current file') }}</p>
                        </div>

                        {{-- Content Field --}}
                        <div id="editContentField" class="space-y-1" style="display: none;">
                            <label class="text-[10px] font-medium text-foreground">{{ __('Content') }} <span class="text-destructive">*</span></label>
                            <textarea name="content" id="editContent" rows="3" placeholder="{{ __('Enter your message') }}" class="w-full text-[11px] rounded-md border border-input bg-background px-3 py-2 resize-none focus:outline-none focus:ring-2 focus:ring-ring"></textarea>
                        </div>

                        {{-- Alert Type Field --}}
                        <div id="editAlertTypeField" class="space-y-1" style="display: none;">
                            <label class="text-[10px] font-medium text-foreground">{{ __('Alert Style') }}</label>
                            <select name="alert_type" id="editAlertType" class="w-full h-9 text-[11px] rounded-md border border-input bg-background px-3 focus:outline-none focus:ring-2 focus:ring-ring">
                                <option value="info">?? Info (Blue)</option>
                                <option value="warning">?? Warning (Yellow)</option>
                                <option value="success">? Success (Green)</option>
                                <option value="danger">? Danger (Red)</option>
                            </select>
                        </div>

                        {{-- Dates --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="space-y-1">
                                <label class="text-[10px] font-medium text-foreground">{{ __('Start Date') }}</label>
                                <input type="datetime-local" name="start_date" id="editStartDate" class="w-full h-9 text-[11px] rounded-md border border-input bg-background px-3 focus:outline-none focus:ring-2 focus:ring-ring" />
                            </div>
                            <div class="space-y-1">
                                <label class="text-[10px] font-medium text-foreground">{{ __('End Date') }}</label>
                                <input type="datetime-local" name="end_date" id="editEndDate" class="w-full h-9 text-[11px] rounded-md border border-input bg-background px-3 focus:outline-none focus:ring-2 focus:ring-ring" />
                            </div>
                        </div>

                        {{-- Order & Routers --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="space-y-1">
                                <label class="text-[10px] font-medium text-foreground">{{ __('Display Order') }}</label>
                                <input type="number" name="display_order" id="editDisplayOrder" value="0" min="0" class="w-full h-9 text-[11px] rounded-md border border-input bg-background px-3 focus:outline-none focus:ring-2 focus:ring-ring" />
                            </div>
                            <div class="space-y-1">
                                <label class="text-[10px] font-medium text-foreground">{{ __('Target Routers') }}</label>
                                <select name="routers[]" id="editRouters" multiple class="w-full h-20 text-[11px] rounded-md border border-input bg-background px-3 py-2 focus:outline-none focus:ring-2 focus:ring-ring">
                                    @foreach($routers as $router)
                                    <option value="{{ $router->id }}">{{ $router->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        {{-- Active Toggle --}}
                        <div class="flex items-center gap-3 p-3 rounded-lg bg-muted/50">
                            <input type="checkbox" name="is_active" id="editIsActive" value="1" class="w-4 h-4 rounded border-input text-primary focus:ring-primary">
                            <label for="editIsActive" class="text-[11px] font-medium text-foreground cursor-pointer">{{ __('Active') }}</label>
                        </div>
                    </div>
                </div>

                {{-- Modal Footer --}}
                <div class="p-4 border-t border-border flex justify-end gap-2">
                    <button type="button" onclick="closeEditModal()" class="h-9 px-4 text-[11px] rounded-md border border-input bg-background hover:bg-muted font-medium">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" class="h-9 px-4 text-[11px] rounded-md bg-primary text-primary-foreground hover:bg-primary/90 font-medium inline-flex items-center gap-1">
                        <x-lucide-check class="h-4 w-4" />
                        {{ __('Update Ad') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function() {
    'use strict';
    
    const csrfToken = '{{ csrf_token() }}';

    // ========== CREATE MODAL ==========
    window.openCreateModal = function() {
        const form = document.getElementById('createForm');
        if (form) form.reset();
        
        // Ensure banner is selected by default
        const typeSelect = document.getElementById('createType');
        if (typeSelect) {
            typeSelect.value = 'banner';
        }
        
        // Toggle fields for banner
        toggleCreateFields('banner');
        
        document.getElementById('createModal').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    };

    window.closeCreateModal = function() {
        document.getElementById('createModal').classList.add('hidden');
        document.body.style.overflow = '';
    };

    function toggleCreateFields(type) {
        const mediaField = document.getElementById('createMediaField');
        const contentField = document.getElementById('createContentField');
        const alertTypeField = document.getElementById('createAlertTypeField');
        
        const showMedia = (type === 'banner' || type === 'video');
        const showContent = (type === 'alert' || type === 'text');
        const showAlertType = (type === 'alert');
        
        if (mediaField) mediaField.style.display = showMedia ? 'block' : 'none';
        if (contentField) contentField.style.display = showContent ? 'block' : 'none';
        if (alertTypeField) alertTypeField.style.display = showAlertType ? 'block' : 'none';
    }

    // ========== EDIT MODAL ==========
    window.openEditModal = function(ad, routerIds) {
        const form = document.getElementById('editForm');
        form.action = '/captive-ads/' + ad.id;
        
        // Set type
        const typeSelect = document.getElementById('editType');
        if (typeSelect) {
            typeSelect.value = ad.type || 'banner';
        }
        
        // Set other fields
        document.getElementById('editTitle').value = ad.title || '';
        document.getElementById('editContent').value = ad.content || '';
        document.getElementById('editDisplayOrder').value = ad.display_order || 0;
        document.getElementById('editIsActive').checked = ad.is_active;
        
        // Set alert type
        const alertTypeSelect = document.getElementById('editAlertType');
        if (alertTypeSelect) {
            alertTypeSelect.value = ad.alert_type || 'info';
        }
        
        // Format and set dates
        if (ad.start_date) {
            try {
                document.getElementById('editStartDate').value = new Date(ad.start_date).toISOString().slice(0, 16);
            } catch (e) {
                document.getElementById('editStartDate').value = '';
            }
        } else {
            document.getElementById('editStartDate').value = '';
        }
        
        if (ad.end_date) {
            try {
                document.getElementById('editEndDate').value = new Date(ad.end_date).toISOString().slice(0, 16);
            } catch (e) {
                document.getElementById('editEndDate').value = '';
            }
        } else {
            document.getElementById('editEndDate').value = '';
        }
        
        // Set routers
        const routerSelect = document.getElementById('editRouters');
        if (routerSelect && routerIds) {
            Array.from(routerSelect.options).forEach(function(option) {
                option.selected = routerIds.includes(parseInt(option.value));
            });
        }
        
        // Show current media preview
        const currentMedia = document.getElementById('editCurrentMedia');
        if (currentMedia) {
            const type = ad.type || 'banner';
            if (ad.media_url && (type === 'banner' || type === 'video')) {
                if (type === 'banner') {
                    currentMedia.innerHTML = '<div class="flex items-center gap-2 p-2 bg-muted rounded-lg"><img src="' + ad.media_url + '" class="h-10 w-16 object-cover rounded"><span class="text-[10px] text-muted-foreground">Current banner</span></div>';
                } else {
                    currentMedia.innerHTML = '<div class="flex items-center gap-2 p-2 bg-muted rounded-lg"><div class="h-10 w-16 bg-slate-800 rounded flex items-center justify-center"><svg class="h-5 w-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="5 3 19 12 5 21 5 3"/></svg></div><span class="text-[10px] text-muted-foreground">Current video</span></div>';
                }
            } else {
                currentMedia.innerHTML = '';
            }
        }
        
        // Toggle fields
        toggleEditFields(ad.type || 'banner');
        
        document.getElementById('editModal').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    };

    window.closeEditModal = function() {
        document.getElementById('editModal').classList.add('hidden');
        document.body.style.overflow = '';
    };

    function toggleEditFields(type) {
        const mediaField = document.getElementById('editMediaField');
        const contentField = document.getElementById('editContentField');
        const alertTypeField = document.getElementById('editAlertTypeField');
        
        const showMedia = (type === 'banner' || type === 'video');
        const showContent = (type === 'alert' || type === 'text');
        const showAlertType = (type === 'alert');
        
        if (mediaField) mediaField.style.display = showMedia ? 'block' : 'none';
        if (contentField) contentField.style.display = showContent ? 'block' : 'none';
        if (alertTypeField) alertTypeField.style.display = showAlertType ? 'block' : 'none';
    }

    // ========== TOGGLE AD STATUS ==========
    window.toggleAdStatus = function(id, btn) {
        const isActive = btn.dataset.active === 'true';
        const newStatus = !isActive;
        
        // Optimistic UI update
        btn.dataset.active = newStatus.toString();
        if (newStatus) {
            btn.classList.remove('bg-muted');
            btn.classList.add('bg-primary');
            btn.querySelector('span').classList.remove('translate-x-1');
            btn.querySelector('span').classList.add('translate-x-5');
        } else {
            btn.classList.remove('bg-primary');
            btn.classList.add('bg-muted');
            btn.querySelector('span').classList.remove('translate-x-5');
            btn.querySelector('span').classList.add('translate-x-1');
        }
        
        fetch('/captive-ads/' + id + '/toggle-status', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            }
        })
        .then(function(response) { return response.json(); })
        .then(function(data) {
            if (!data.success) {
                // Revert on failure
                btn.dataset.active = isActive.toString();
                if (isActive) {
                    btn.classList.remove('bg-muted');
                    btn.classList.add('bg-primary');
                    btn.querySelector('span').classList.remove('translate-x-1');
                    btn.querySelector('span').classList.add('translate-x-5');
                } else {
                    btn.classList.remove('bg-primary');
                    btn.classList.add('bg-muted');
                    btn.querySelector('span').classList.remove('translate-x-5');
                    btn.querySelector('span').classList.add('translate-x-1');
                }
                alert('Failed to update status');
            }
        })
        .catch(function(error) {
            console.error('Error:', error);
            alert('Error updating status');
        });
    };

    // ========== INITIALIZATION ==========
    document.addEventListener('DOMContentLoaded', function() {
        // Create form type change handler
        var createTypeSelect = document.getElementById('createType');
        if (createTypeSelect) {
            createTypeSelect.addEventListener('change', function() {
                toggleCreateFields(this.value);
            });
        }
        
        // Edit form type change handler
        var editTypeSelect = document.getElementById('editType');
        if (editTypeSelect) {
            editTypeSelect.addEventListener('change', function() {
                toggleEditFields(this.value);
            });
        }
        
        // Delete confirmation
        var deleteForms = document.querySelectorAll('.delete-form');
        deleteForms.forEach(function(form) {
            form.addEventListener('submit', function(e) {
                if (!confirm('Are you sure you want to delete this advertisement?')) {
                    e.preventDefault();
                }
            });
        });
        
        // Close modals on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeCreateModal();
                closeEditModal();
            }
        });
        
        // Debug: Log form data on submit
        var createForm = document.getElementById('createForm');
        if (createForm) {
            createForm.addEventListener('submit', function(e) {
                var typeSelect = document.getElementById('createType');
                console.log('=== FORM SUBMIT DEBUG ===');
                console.log('Type select element:', typeSelect);
                console.log('Type value:', typeSelect ? typeSelect.value : 'NOT FOUND');
                console.log('Form data:', new FormData(this));
                
                // Log all form inputs
                var inputs = this.querySelectorAll('input, select, textarea');
                inputs.forEach(function(input) {
                    console.log(input.name + ':', input.value);
                });
            });
        }
    });
})();
</script>
@endpush