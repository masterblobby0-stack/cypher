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
            <li class="text-foreground font-medium">Roles</li>
        </ol>
    </nav>

    {{-- Page Header Card --}}
    <x-card class="p-3">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="p-2 rounded-lg bg-primary/10">
                    <x-lucide-users-round class="h-5 w-5 text-primary" />
                </div>
                <div>
                    <h1 class="text-base font-bold text-foreground">Roles</h1>
                    <p class="text-[11px] text-muted-foreground">Manage user roles and their permissions</p>
                </div>
            </div>
            
            {{-- Header Actions --}}
            <div class="flex flex-wrap items-center gap-1.5">
                {{-- Search --}}
                <div class="relative">
                    <x-lucide-search class="absolute left-2.5 top-1/2 -translate-y-1/2 h-3 w-3 text-muted-foreground" />
                    <input type="text" id="searchRole" 
                        class="h-7 w-48 pl-8 pr-3 text-[11px] rounded-md border border-input bg-background placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                        placeholder="Search roles...">
                </div>

                @can('create role')
                <x-dialog>
                    <x-dialog.trigger class="h-7 text-[11px] px-3 inline-flex items-center justify-center rounded-md bg-primary text-primary-foreground hover:bg-primary/90">
                        <x-lucide-plus class="h-3 w-3 mr-1" />
                        Add Role
                    </x-dialog.trigger>
                    <x-dialog.content class="sm:max-w-2xl">
                        <x-dialog.header>
                            <x-dialog.title>Create Role</x-dialog.title>
                            <x-dialog.description>Create a new role and assign permissions</x-dialog.description>
                        </x-dialog.header>
                        <div class="py-3">
                            @include('role.create')
                        </div>
                    </x-dialog.content>
                </x-dialog>
                @endcan
            </div>
        </div>
    </x-card>

    {{-- Stats Cards --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
        @php
            $totalRoles = $roles->filter(fn($r) => $r->name != 'client')->count();
            $totalPermissions = \Spatie\Permission\Models\Permission::count();
        @endphp
        
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-primary/10">
                    <x-lucide-users-round class="h-4 w-4 text-primary" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Total Roles</p>
                    <p class="text-sm font-bold text-foreground">{{ $totalRoles }}</p>
                </div>
            </div>
        </x-card>
        
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-emerald-500/10">
                    <x-lucide-shield-check class="h-4 w-4 text-emerald-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Permissions</p>
                    <p class="text-sm font-bold text-emerald-600">{{ $totalPermissions }}</p>
                </div>
            </div>
        </x-card>
        
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-blue-500/10">
                    <x-lucide-user-check class="h-4 w-4 text-blue-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Admin Roles</p>
                    <p class="text-sm font-bold text-blue-600">{{ $roles->filter(fn($r) => str_contains(strtolower($r->name), 'admin'))->count() }}</p>
                </div>
            </div>
        </x-card>
        
        <x-card class="p-3">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-md bg-purple-500/10">
                    <x-lucide-users class="h-4 w-4 text-purple-500" />
                </div>
                <div>
                    <p class="text-[9px] text-muted-foreground uppercase">Staff Roles</p>
                    <p class="text-sm font-bold text-purple-600">{{ $roles->filter(fn($r) => !str_contains(strtolower($r->name), 'admin') && $r->name != 'client')->count() }}</p>
                </div>
            </div>
        </x-card>
    </div>

    {{-- Roles Grid --}}
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3" id="rolesGrid">
        @forelse ($roles as $role)
            @if ($role->name != 'client')
            @php
                $permissions = $role->permissions()->pluck('name');
                $permissionCount = $permissions->count();
                $isAdmin = str_contains(strtolower($role->name), 'admin') || str_contains(strtolower($role->name), 'owner');
            @endphp
            <x-card class="role-card overflow-hidden" data-name="{{ strtolower($role->name) }}">
                {{-- Card Header --}}
                <div class="p-3 border-b border-border bg-muted/30">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <div class="h-9 w-9 rounded-lg {{ $isAdmin ? 'bg-amber-500/10' : 'bg-primary/10' }} flex items-center justify-center">
                                @if($isAdmin)
                                    <x-lucide-crown class="h-4 w-4 text-amber-500" />
                                @else
                                    <x-lucide-user class="h-4 w-4 text-primary" />
                                @endif
                            </div>
                            <div>
                                <h3 class="text-sm font-semibold text-foreground">{{ $role->name }}</h3>
                                <p class="text-[10px] text-muted-foreground">{{ $permissionCount }} permission{{ $permissionCount != 1 ? 's' : '' }}</p>
                            </div>
                        </div>
                        
                        {{-- Actions Dropdown --}}
                        @if (Gate::check('edit role') || Gate::check('delete role'))
                        <x-dropdown-menu>
                            <x-dropdown-menu.trigger class="p-1.5 rounded hover:bg-muted text-muted-foreground hover:text-foreground transition-colors">
                                <x-lucide-more-vertical class="h-4 w-4" />
                            </x-dropdown-menu.trigger>
                            <x-dropdown-menu.content class="w-40">
                                @can('edit role')
                                <x-dropdown-menu.item>
                                    <a href="#" class="flex items-center w-full" onclick="document.getElementById('edit-role-{{ $role->id }}').click(); return false;">
                                        <x-lucide-edit class="h-3 w-3 mr-2" />
                                        Edit Role
                                    </a>
                                </x-dropdown-menu.item>
                                @endcan
                                
                                @can('delete role')
                                <x-dropdown-menu.separator />
                                <x-dropdown-menu.item>
                                    <form action="{{ route('roles.destroy', $role->id) }}" method="POST" class="w-full" onsubmit="return confirm('Delete role {{ $role->name }}? This cannot be undone.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="flex items-center w-full text-red-600">
                                            <x-lucide-trash-2 class="h-3 w-3 mr-2" />
                                            Delete Role
                                        </button>
                                    </form>
                                </x-dropdown-menu.item>
                                @endcan
                            </x-dropdown-menu.content>
                        </x-dropdown-menu>
                        @endif
                    </div>
                </div>
                
                {{-- Permissions List --}}
                <div class="p-3">
                    <p class="text-[10px] text-muted-foreground uppercase font-medium mb-2">Permissions</p>
                    
                    @if($permissionCount > 0)
                    <div class="flex flex-wrap gap-1 max-h-32 overflow-y-auto">
                        @foreach ($permissions->take(12) as $permissionName)
                            @php
                                $permColor = 'gray';
                                if (str_contains($permissionName, 'create')) $permColor = 'emerald';
                                elseif (str_contains($permissionName, 'edit')) $permColor = 'blue';
                                elseif (str_contains($permissionName, 'delete')) $permColor = 'red';
                                elseif (str_contains($permissionName, 'show') || str_contains($permissionName, 'view')) $permColor = 'purple';
                                elseif (str_contains($permissionName, 'manage')) $permColor = 'amber';
                            @endphp
                            <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-{{ $permColor }}-100 text-{{ $permColor }}-700 dark:bg-{{ $permColor }}-900/30 dark:text-{{ $permColor }}-400 font-medium">
                                {{ $permissionName }}
                            </span>
                        @endforeach
                        
                        @if($permissionCount > 12)
                            <span class="inline-flex items-center text-[9px] px-1.5 py-0.5 rounded bg-muted text-muted-foreground font-medium">
                                +{{ $permissionCount - 12 }} more
                            </span>
                        @endif
                    </div>
                    @else
                    <div class="text-center py-4">
                        <x-lucide-shield-off class="h-6 w-6 text-muted-foreground mx-auto mb-1" />
                        <p class="text-[10px] text-muted-foreground">No permissions assigned</p>
                    </div>
                    @endif
                </div>
                
                {{-- Card Footer --}}
                <div class="p-3 pt-0">
                    @can('edit role')
                    <x-dialog>
                        <x-dialog.trigger id="edit-role-{{ $role->id }}" class="w-full h-7 text-[10px] px-3 inline-flex items-center justify-center rounded-md border border-input bg-background hover:bg-accent transition-colors">
                            <x-lucide-settings class="h-3 w-3 mr-1" />
                            Manage Permissions
                        </x-dialog.trigger>
                        <x-dialog.content class="sm:max-w-2xl">
                            <x-dialog.header>
                                <x-dialog.title>Edit Role: {{ $role->name }}</x-dialog.title>
                                <x-dialog.description>Update role name and permissions</x-dialog.description>
                            </x-dialog.header>
                            <div class="py-3">
                                @include('role.edit', ['role' => $role])
                            </div>
                        </x-dialog.content>
                    </x-dialog>
                    @endcan
                </div>
            </x-card>
            @endif
        @empty
        <div class="col-span-full">
            <x-card class="p-8">
                <div class="flex flex-col items-center justify-center text-center">
                    <div class="w-16 h-16 rounded-full bg-muted flex items-center justify-center mb-3">
                        <x-lucide-users-round class="h-8 w-8 text-muted-foreground" />
                    </div>
                    <h3 class="text-sm font-medium text-foreground mb-1">No roles found</h3>
                    <p class="text-[11px] text-muted-foreground mb-4">Get started by creating your first role</p>
                    @can('create role')
                    <x-dialog>
                        <x-dialog.trigger class="h-8 text-[11px] px-4 inline-flex items-center justify-center rounded-md bg-primary text-primary-foreground hover:bg-primary/90">
                            <x-lucide-plus class="h-3.5 w-3.5 mr-1.5" />
                            Add Role
                        </x-dialog.trigger>
                        <x-dialog.content class="sm:max-w-2xl">
                            <x-dialog.header>
                                <x-dialog.title>Create Role</x-dialog.title>
                                <x-dialog.description>Create a new role and assign permissions</x-dialog.description>
                            </x-dialog.header>
                            <div class="py-3">
                                @include('role.create')
                            </div>
                        </x-dialog.content>
                    </x-dialog>
                    @endcan
                </div>
            </x-card>
        </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    @if($roles->hasPages())
    <div class="flex justify-center">
        {{ $roles->links() }}
    </div>
    @endif

    {{-- Info Card --}}
    <x-card class="p-3">
        <div class="flex items-start gap-3">
            <div class="p-1.5 rounded-md bg-blue-500/10">
                <x-lucide-info class="h-4 w-4 text-blue-500" />
            </div>
            <div class="flex-1">
                <h3 class="text-sm font-semibold text-foreground mb-1">About Roles</h3>
                <p class="text-[11px] text-muted-foreground">
                    Roles group permissions together for easy user management. Assign roles to users to grant them 
                    multiple permissions at once. Permission colors indicate type: 
                    <span class="text-emerald-600 font-medium">create</span>, 
                    <span class="text-blue-600 font-medium">edit</span>, 
                    <span class="text-purple-600 font-medium">view</span>, 
                    <span class="text-red-600 font-medium">delete</span>, 
                    <span class="text-amber-600 font-medium">manage</span>.
                </p>
            </div>
        </div>
    </x-card>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchRole');
    const roleCards = document.querySelectorAll('.role-card');

    searchInput.addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase().trim();

        roleCards.forEach(card => {
            const name = card.dataset.name || '';
            if (name.includes(searchTerm)) {
                card.style.display = '';
            } else {
                card.style.display = 'none'; 
            }
        });
    });
});
</script>
@endpush
@endsection