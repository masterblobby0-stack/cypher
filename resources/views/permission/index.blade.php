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
            <li class="text-foreground font-medium">Permissions</li>
        </ol>
    </nav>

    {{-- Page Header Card --}}
    <x-card class="p-3">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="p-2 rounded-lg bg-primary/10">
                    <x-lucide-shield-check class="h-5 w-5 text-primary" />
                </div>
                <div>
                    <h1 class="text-base font-bold text-foreground">Permissions</h1>
                    <p class="text-[11px] text-muted-foreground">Manage system permissions and access controls</p>
                </div>
            </div>
            
            {{-- Header Actions --}}
            <div class="flex flex-wrap items-center gap-1.5">
                {{-- Search --}}
                <div class="relative">
                    <x-lucide-search class="absolute left-2.5 top-1/2 -translate-y-1/2 h-3 w-3 text-muted-foreground" />
                    <input type="text" id="searchPermission" 
                        class="h-7 w-48 pl-8 pr-3 text-[11px] rounded-md border border-input bg-background placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                        placeholder="Search permissions...">
                </div>

                @can('create permission')
                <x-dialog>
                    <x-dialog.trigger class="h-7 text-[11px] px-3 inline-flex items-center justify-center rounded-md bg-primary text-primary-foreground hover:bg-primary/90">
                        <x-lucide-plus class="h-3 w-3 mr-1" />
                        Add Permission
                    </x-dialog.trigger>
                    <x-dialog.content class="sm:max-w-md">
                        <x-dialog.header>
                            <x-dialog.title>Create Permission</x-dialog.title>
                            <x-dialog.description>Add a new system permission</x-dialog.description>
                        </x-dialog.header>
                        <div class="py-3">
                            @include('permission.create')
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
                <div class="p-1.5 rounded-md bg-primary/10">
                    <x-lucide-shield class="h-4 w-4 text-primary" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Total</p>
                    <p class="text-sm font-bold text-foreground">{{ $permissions->total() }}</p>
                </div>
            </div>
        </x-card>
        
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-emerald-500/10">
                    <x-lucide-eye class="h-4 w-4 text-emerald-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">View</p>
                    <p class="text-sm font-bold text-emerald-600">{{ $permissions->filter(fn($p) => str_contains($p->name, 'show') || str_contains($p->name, 'view'))->count() }}</p>
                </div>
            </div>
        </x-card>
        
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-blue-500/10">
                    <x-lucide-edit class="h-4 w-4 text-blue-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Modify</p>
                    <p class="text-sm font-bold text-blue-600">{{ $permissions->filter(fn($p) => str_contains($p->name, 'edit') || str_contains($p->name, 'create'))->count() }}</p>
                </div>
            </div>
        </x-card>
        
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-red-500/10">
                    <x-lucide-trash-2 class="h-4 w-4 text-red-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Delete</p>
                    <p class="text-sm font-bold text-red-600">{{ $permissions->filter(fn($p) => str_contains($p->name, 'delete'))->count() }}</p>
                </div>
            </div>
        </x-card>
    </div>

    {{-- Main Table Card --}}
    <x-card>
        {{-- Table Header --}}
        <div class="p-3 border-b border-border">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-2">
                <div class="flex items-center gap-2">
                    <h3 class="text-sm font-semibold text-foreground">All Permissions</h3>
                    <span class="text-[10px] px-2 py-0.5 rounded-full bg-muted text-muted-foreground">
                        {{ $permissions->total() }} total
                    </span>
                </div>
                
                {{-- Filter by type --}}
                <div class="flex items-center gap-1">
                    <a href="{{ url()->current() }}" class="text-[10px] px-2 py-1 rounded {{ !request('type') ? 'bg-primary text-primary-foreground' : 'bg-muted text-muted-foreground hover:bg-muted/80' }}">
                        All
                    </a>
                    <a href="{{ url()->current() }}?type=create" class="text-[10px] px-2 py-1 rounded {{ request('type') === 'create' ? 'bg-emerald-500 text-white' : 'bg-muted text-muted-foreground hover:bg-muted/80' }}">
                        Create
                    </a>
                    <a href="{{ url()->current() }}?type=edit" class="text-[10px] px-2 py-1 rounded {{ request('type') === 'edit' ? 'bg-blue-500 text-white' : 'bg-muted text-muted-foreground hover:bg-muted/80' }}">
                        Edit
                    </a>
                    <a href="{{ url()->current() }}?type=delete" class="text-[10px] px-2 py-1 rounded {{ request('type') === 'delete' ? 'bg-red-500 text-white' : 'bg-muted text-muted-foreground hover:bg-muted/80' }}">
                        Delete
                    </a>
                </div>
            </div>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="w-full text-[11px]" id="permissionsTable">
                <thead class="bg-muted/50">
                    <tr>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground w-16">
                            <button class="flex items-center gap-1 hover:text-foreground" onclick="sortTable(0)">
                                ID
                                <x-lucide-chevrons-up-down class="h-3 w-3" />
                            </button>
                        </th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">
                            <button class="flex items-center gap-1 hover:text-foreground" onclick="sortTable(1)">
                                {{ __('Permission') }}
                                <x-lucide-chevrons-up-down class="h-3 w-3" />
                            </button>
                        </th>
                        <th class="px-3 py-2 text-left font-medium text-muted-foreground">
                            <button class="flex items-center gap-1 hover:text-foreground" onclick="sortTable(2)">
                                {{ __('Guard') }}
                                <x-lucide-chevrons-up-down class="h-3 w-3" />
                            </button>
                        </th>
                        <th class="px-3 py-2 text-center font-medium text-muted-foreground">{{ __('Type') }}</th>
                        @if (\Auth::user()->type == 'super admin')
                        <th class="px-3 py-2 text-center font-medium text-muted-foreground">{{ __('Actions') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse ($permissions as $permission)
                    @php
                        $permType = 'other';
                        $permColor = 'gray';
                        if (str_contains($permission->name, 'create')) {
                            $permType = 'create';
                            $permColor = 'emerald';
                        } elseif (str_contains($permission->name, 'edit')) {
                            $permType = 'edit';
                            $permColor = 'blue';
                        } elseif (str_contains($permission->name, 'delete')) {
                            $permType = 'delete';
                            $permColor = 'red';
                        } elseif (str_contains($permission->name, 'show') || str_contains($permission->name, 'view')) {
                            $permType = 'view';
                            $permColor = 'purple';
                        } elseif (str_contains($permission->name, 'manage')) {
                            $permType = 'manage';
                            $permColor = 'amber';
                        }
                    @endphp
                    <tr class="hover:bg-muted/30 permission-row" data-name="{{ strtolower($permission->name) }}">
                        <td class="px-3 py-2">
                            <span class="text-muted-foreground font-mono text-[10px]">#{{ $permission->id }}</span>
                        </td>
                        <td class="px-3 py-2">
                            <div class="flex items-center gap-2">
                                <div class="h-7 w-7 rounded-lg bg-{{ $permColor }}-500/10 flex items-center justify-center">
                                    @if($permType === 'create')
                                        <x-lucide-plus class="h-3.5 w-3.5 text-emerald-500" />
                                    @elseif($permType === 'edit')
                                        <x-lucide-edit class="h-3.5 w-3.5 text-blue-500" />
                                    @elseif($permType === 'delete')
                                        <x-lucide-trash-2 class="h-3.5 w-3.5 text-red-500" />
                                    @elseif($permType === 'view')
                                        <x-lucide-eye class="h-3.5 w-3.5 text-purple-500" />
                                    @elseif($permType === 'manage')
                                        <x-lucide-settings class="h-3.5 w-3.5 text-amber-500" />
                                    @else
                                        <x-lucide-shield class="h-3.5 w-3.5 text-gray-500" />
                                    @endif
                                </div>
                                <span class="font-medium text-foreground">{{ $permission->name }}</span>
                            </div>
                        </td>
                        <td class="px-3 py-2">
                            <span class="inline-flex items-center text-[10px] px-2 py-0.5 rounded bg-muted text-muted-foreground font-mono">
                                {{ $permission->guard_name }}
                            </span>
                        </td>
                        <td class="px-3 py-2 text-center">
                            <span class="inline-flex items-center text-[10px] px-2 py-0.5 rounded bg-{{ $permColor }}-100 text-{{ $permColor }}-700 dark:bg-{{ $permColor }}-900/30 dark:text-{{ $permColor }}-400 font-medium capitalize">
                                {{ $permType }}
                            </span>
                        </td>
                        @if (\Auth::user()->type == 'super admin')
                        <td class="px-3 py-2">
                            <div class="flex items-center justify-center gap-1">
                                @can('edit permission')
                                <x-dialog>
                                    <x-dialog.trigger class="p-1.5 rounded text-blue-500 hover:bg-blue-500/10 transition-colors" title="Edit">
                                        <x-lucide-edit class="h-3.5 w-3.5" />
                                    </x-dialog.trigger>
                                    <x-dialog.content class="sm:max-w-md">
                                        <x-dialog.header>
                                            <x-dialog.title>Edit Permission</x-dialog.title>
                                            <x-dialog.description>Update {{ $permission->name }}</x-dialog.description>
                                        </x-dialog.header>
                                        <div class="py-3">
                                            @include('permission.edit', ['permission' => $permission])
                                        </div>
                                    </x-dialog.content>
                                </x-dialog>
                                @endcan

                                @can('delete permission')
                                <form action="{{ route('permissions.destroy', $permission->id) }}" method="POST" onsubmit="return confirm('Delete permission {{ $permission->name }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 rounded text-destructive hover:bg-destructive/10 transition-colors" title="Delete">
                                        <x-lucide-trash-2 class="h-3.5 w-3.5" />
                                    </button>
                                </form>
                                @endcan
                            </div>
                        </td>
                        @endif
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ \Auth::user()->type == 'super admin' ? 5 : 4 }}" class="px-3 py-8">
                            <div class="flex flex-col items-center justify-center text-center">
                                <div class="w-12 h-12 rounded-full bg-muted flex items-center justify-center mb-2">
                                    <x-lucide-shield class="h-6 w-6 text-muted-foreground" />
                                </div>
                                <h3 class="text-sm font-medium text-foreground mb-1">No permissions found</h3>
                                <p class="text-[11px] text-muted-foreground mb-3">Get started by creating your first permission</p>
                                @can('create permission')
                                <x-dialog>
                                    <x-dialog.trigger class="h-7 text-[11px] px-3 inline-flex items-center justify-center rounded-md bg-primary text-primary-foreground hover:bg-primary/90">
                                        <x-lucide-plus class="h-3 w-3 mr-1" />
                                        Add Permission
                                    </x-dialog.trigger>
                                    <x-dialog.content class="sm:max-w-md">
                                        <x-dialog.header>
                                            <x-dialog.title>Create Permission</x-dialog.title>
                                            <x-dialog.description>Add a new system permission</x-dialog.description>
                                        </x-dialog.header>
                                        <div class="py-3">
                                            @include('permission.create')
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

        {{-- Pagination --}}
        @if($permissions->hasPages())
        <div class="p-3 border-t border-border">
            {{ $permissions->links() }}
        </div>
        @endif
    </x-card>

    {{-- Info Card --}}
    <x-card class="p-3">
        <div class="flex items-start gap-3">
            <div class="p-1.5 rounded-md bg-blue-500/10">
                <x-lucide-info class="h-4 w-4 text-blue-500" />
            </div>
            <div class="flex-1">
                <h3 class="text-sm font-semibold text-foreground mb-1">About Permissions</h3>
                <p class="text-[11px] text-muted-foreground">
                    Permissions define what actions users can perform in the system. They are assigned to roles, 
                    which are then assigned to users. Common permission types include: 
                    <span class="text-emerald-600 font-medium">create</span>, 
                    <span class="text-blue-600 font-medium">edit</span>, 
                    <span class="text-purple-600 font-medium">view</span>, and 
                    <span class="text-red-600 font-medium">delete</span>.
                </p>
            </div>
        </div>
    </x-card>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Search functionality
    const searchInput = document.getElementById('searchPermission');
    const rows = document.querySelectorAll('.permission-row');

    searchInput.addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase().trim();

        rows.forEach(row => {
            const name = row.dataset.name || '';
            if (name.includes(searchTerm)) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    });
});

// Simple table sort
let sortDirection = {};
function sortTable(columnIndex) {
    const table = document.getElementById('permissionsTable');
    const tbody = table.querySelector('tbody');
    const rows = Array.from(tbody.querySelectorAll('tr.permission-row'));
    
    sortDirection[columnIndex] = !sortDirection[columnIndex];
    const direction = sortDirection[columnIndex] ? 1 : -1;
    
    rows.sort((a, b) => {
        const aValue = a.cells[columnIndex].textContent.trim();
        const bValue = b.cells[columnIndex].textContent.trim();
        
        if (columnIndex === 0) {
            return direction * (parseInt(aValue.replace('#', '')) - parseInt(bValue.replace('#', '')));
        }
        return direction * aValue.localeCompare(bValue);
    });
    
    rows.forEach(row => tbody.appendChild(row));
}
</script>
@endpush
@endsection