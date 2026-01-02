<form action="{{ route('users.store') }}" method="POST">
    @csrf
    
    @if (\Auth::user()->type == 'super admin')
    {{-- Super Admin: Create Company Form --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        {{-- Company Name --}}
        <div class="space-y-1.5 sm:col-span-2">
            <x-label for="name" class="text-[11px]">Company Name</x-label>
            <x-input type="text" name="name" id="name" required 
                value="{{ old('name') }}"
                class="h-8 text-[11px]" 
                placeholder="e.g. PALSTAR NETWORKS" />
            @error('name')
                <p class="text-[10px] text-destructive">{{ $message }}</p>
            @enderror
        </div>

        {{-- Owner Fullname --}}
        <div class="space-y-1.5 sm:col-span-2">
            <x-label for="owner" class="text-[11px]">Owner Full Name</x-label>
            <x-input type="text" name="owner" id="owner" required 
                value="{{ old('owner') }}"
                class="h-8 text-[11px]" 
                placeholder="e.g. John Doe" />
            @error('owner')
                <p class="text-[10px] text-destructive">{{ $message }}</p>
            @enderror
        </div>

        {{-- Email --}}
        <div class="space-y-1.5">
            <x-label for="email" class="text-[11px]">Email Address</x-label>
            <div class="relative">
                <x-lucide-mail class="absolute left-2.5 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-muted-foreground" />
                <x-input type="email" name="email" id="email" required 
                    value="{{ old('email') }}"
                    class="h-8 text-[11px] pl-8" 
                    placeholder="info@company.com" />
            </div>
            @error('email')
                <p class="text-[10px] text-destructive">{{ $message }}</p>
            @enderror
        </div>

        {{-- Password --}}
        <div class="space-y-1.5" x-data="{ show: false }">
            <x-label for="password" class="text-[11px]">Password</x-label>
            <div class="relative">
                <x-lucide-lock class="absolute left-2.5 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-muted-foreground" />
                <input 
                    :type="show ? 'text' : 'password'" 
                    name="password" 
                    id="password" 
                    required
                    class="h-8 w-full rounded-md border border-input bg-background pl-8 pr-8 text-[11px] text-foreground placeholder:text-muted-foreground outline-none ring-offset-background focus:ring-2 focus:ring-ring focus:ring-offset-2"
                    placeholder="••••••••" 
                />
                <button 
                    type="button" 
                    @click="show = !show" 
                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground"
                >
                    <x-lucide-eye x-show="!show" class="h-3.5 w-3.5" />
                    <x-lucide-eye-off x-show="show" x-cloak class="h-3.5 w-3.5" />
                </button>
            </div>
            @error('password')
                <p class="text-[10px] text-destructive">{{ $message }}</p>
            @enderror
        </div>

        {{-- Phone Number --}}
        <div class="space-y-1.5">
            <x-label for="phone" class="text-[11px]">Phone Number</x-label>
            <div class="relative">
                <x-lucide-phone class="absolute left-2.5 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-muted-foreground" />
                <x-input type="tel" name="phone" id="phone" required 
                    value="{{ old('phone') }}"
                    class="h-8 text-[11px] pl-8" 
                    placeholder="0712345678" />
            </div>
            @error('phone')
                <p class="text-[10px] text-destructive">{{ $message }}</p>
            @enderror
        </div>

        {{-- Location --}}
        <div class="space-y-1.5">
            <x-label for="location" class="text-[11px]">Location</x-label>
            <div class="relative">
                <x-lucide-map-pin class="absolute left-2.5 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-muted-foreground" />
                <x-input type="text" name="location" id="location" required 
                    value="{{ old('location') }}"
                    class="h-8 text-[11px] pl-8" 
                    placeholder="e.g. Nairobi" />
            </div>
            @error('location')
                <p class="text-[10px] text-destructive">{{ $message }}</p>
            @enderror
        </div>
    </div>

    {{-- Info Note for Super Admin --}}
    <div class="mt-3 p-2.5 rounded-lg bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800">
        <div class="flex items-start gap-2">
            <x-lucide-info class="h-4 w-4 text-blue-500 flex-shrink-0 mt-0.5" />
            <div class="text-[10px] text-blue-700 dark:text-blue-400">
                <p class="font-medium">Creating a new company account</p>
                <p class="mt-0.5 text-blue-600/80 dark:text-blue-400/80">This will create a new ISP company with admin access. The owner will be able to manage their own users, customers, and settings.</p>
            </div>
        </div>
    </div>

    @else
    {{-- Regular Admin: Create User Form --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        {{-- Name --}}
        <div class="space-y-1.5 sm:col-span-2">
            <x-label for="name" class="text-[11px]">Full Name</x-label>
            <div class="relative">
                <x-lucide-user class="absolute left-2.5 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-muted-foreground" />
                <x-input type="text" name="name" id="name" required 
                    value="{{ old('name') }}"
                    class="h-8 text-[11px] pl-8" 
                    placeholder="e.g. John Doe" />
            </div>
            @error('name')
                <p class="text-[10px] text-destructive">{{ $message }}</p>
            @enderror
        </div>

        {{-- Email --}}
        <div class="space-y-1.5">
            <x-label for="email" class="text-[11px]">Email Address</x-label>
            <div class="relative">
                <x-lucide-mail class="absolute left-2.5 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-muted-foreground" />
                <x-input type="email" name="email" id="email" required 
                    value="{{ old('email') }}"
                    class="h-8 text-[11px] pl-8" 
                    placeholder="user@company.com" />
            </div>
            @error('email')
                <p class="text-[10px] text-destructive">{{ $message }}</p>
            @enderror
        </div>

        {{-- Password --}}
        <div class="space-y-1.5" x-data="{ show: false }">
            <x-label for="password" class="text-[11px]">Password</x-label>
            <div class="relative">
                <x-lucide-lock class="absolute left-2.5 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-muted-foreground" />
                <input 
                    :type="show ? 'text' : 'password'" 
                    name="password" 
                    id="password" 
                    required
                    class="h-8 w-full rounded-md border border-input bg-background pl-8 pr-8 text-[11px] text-foreground placeholder:text-muted-foreground outline-none ring-offset-background focus:ring-2 focus:ring-ring focus:ring-offset-2"
                    placeholder="••••••••" 
                />
                <button 
                    type="button" 
                    @click="show = !show" 
                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground"
                >
                    <x-lucide-eye x-show="!show" class="h-3.5 w-3.5" />
                    <x-lucide-eye-off x-show="show" x-cloak class="h-3.5 w-3.5" />
                </button>
            </div>
            @error('password')
                <p class="text-[10px] text-destructive">{{ $message }}</p>
            @enderror
        </div>

        {{-- Phone Number --}}
        <div class="space-y-1.5">
            <x-label for="phone" class="text-[11px]">Phone Number <span class="text-muted-foreground">(Optional)</span></x-label>
            <div class="relative">
                <x-lucide-phone class="absolute left-2.5 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-muted-foreground" />
                <x-input type="tel" name="phone" id="phone"
                    value="{{ old('phone') }}"
                    class="h-8 text-[11px] pl-8" 
                    placeholder="0712345678" />
            </div>
            @error('phone')
                <p class="text-[10px] text-destructive">{{ $message }}</p>
            @enderror
        </div>

        {{-- Role --}}
        <div class="space-y-1.5">
            <x-label for="role" class="text-[11px]">Assign Role</x-label>
            <div class="relative">
                <x-lucide-shield class="absolute left-2.5 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-muted-foreground z-10" />
                <select name="role" id="role" required
                    class="h-8 w-full rounded-md border border-input bg-background pl-8 pr-3 text-[11px] text-foreground outline-none ring-offset-background focus:ring-2 focus:ring-ring focus:ring-offset-2 appearance-none cursor-pointer">
                    <option value="">Select a role...</option>
                    @foreach ($roles as $id => $name)
                        <option value="{{ $id }}" {{ old('role') == $id ? 'selected' : '' }}>{{ $name }}</option>
                    @endforeach
                </select>
                <x-lucide-chevron-down class="absolute right-2.5 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-muted-foreground pointer-events-none" />
            </div>
            @error('role')
                <p class="text-[10px] text-destructive">{{ $message }}</p>
            @enderror
        </div>
    </div>

    {{-- Role Permissions Info --}}
    <div class="mt-3 p-2.5 rounded-lg bg-muted/50 border border-border">
        <div class="flex items-start gap-2">
            <x-lucide-shield-check class="h-4 w-4 text-muted-foreground flex-shrink-0 mt-0.5" />
            <div class="text-[10px] text-muted-foreground">
                <p class="font-medium text-foreground">About User Roles</p>
                <p class="mt-0.5">The selected role determines what actions this user can perform. You can manage roles and their permissions from the <a href="{{ route('roles.index') }}" class="text-primary hover:underline">Roles & Permissions</a> page.</p>
            </div>
        </div>
    </div>
    @endif

    {{-- Form Actions --}}
    <div class="flex items-center justify-end gap-2 mt-4 pt-4 border-t border-border">
        <x-button type="button" variant="outline" class="h-8 text-[11px] px-4" onclick="history.back()">
            <x-lucide-x class="h-3.5 w-3.5 mr-1.5" />
            Cancel
        </x-button>
        <x-button type="submit" class="h-8 text-[11px] px-4">
            <x-lucide-plus class="h-3.5 w-3.5 mr-1.5" />
            {{ \Auth::user()->type == 'super admin' ? __('Create Company') : __('Create User') }}
        </x-button>
    </div>
</form>