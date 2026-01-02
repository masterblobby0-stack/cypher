<x-form action="{{ route('customer.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
    @csrf
    
    {{-- Personal Information Section --}}
    <div class="space-y-1">
        <h4 class="text-[11px] font-semibold text-foreground flex items-center gap-1.5">
            <x-lucide-user class="h-3.5 w-3.5 text-primary" />
            Personal Information
        </h4>
        <p class="text-[9px] text-muted-foreground">Basic customer details and contact info</p>
    </div>
    
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
        <x-form.input 
            name="fullname" 
            label="Full Name" 
            placeholder="John Doe" 
            required
            description-trailing="Full name on official documents"
            class="h-8 text-[11px]"
        />
        
        <x-form.input 
            name="contact" 
            label="Phone Number" 
            placeholder="0712345678" 
            required
            description-trailing="M-Pesa number for payments"
            class="h-8 text-[11px]"
        />
    </div>

    <x-form.input 
        type="email"
        name="email" 
        label="Email" 
        value="{{ $email }}"
        placeholder="customer@example.com"
        description-trailing="For invoices and notifications"
        class="h-8 text-[11px]"
    />

    {{-- Account Credentials Section --}}
    <div class="space-y-1 pt-2 border-t border-border">
        <h4 class="text-[11px] font-semibold text-foreground flex items-center gap-1.5">
            <x-lucide-key class="h-3.5 w-3.5 text-amber-500" />
            Account Credentials
        </h4>
        <p class="text-[9px] text-muted-foreground">Login details for PPPoE/Hotspot authentication</p>
    </div>
    
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
        <x-form.input 
            name="account" 
            label="Account #" 
            value="{{ $customerN }}"
            readonly
            description-trailing="Auto-generated"
            class="h-8 text-[11px] bg-muted"
        />
        
        <x-form.input 
            name="username" 
            label="Username" 
            placeholder="Auto-generate"
            description-trailing="Leave blank to auto-generate"
            class="h-8 text-[11px]"
        />
        
        <x-form.input 
            name="password" 
            label="Password" 
            value="{{ $secret }}"
            required
            description-trailing="Router login password"
            class="h-8 text-[11px] font-mono"
        />
    </div>

    {{-- Location Section --}}
    <div class="space-y-1 pt-2 border-t border-border">
        <h4 class="text-[11px] font-semibold text-foreground flex items-center gap-1.5">
            <x-lucide-map-pin class="h-3.5 w-3.5 text-emerald-500" />
            Location Details
        </h4>
        <p class="text-[9px] text-muted-foreground">Physical address for installation and support</p>
    </div>
    
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
        <x-form.input 
            name="housenumber" 
            label="House #" 
            placeholder="B5"
            description-trailing="Unit number"
            class="h-8 text-[11px]"
        />
        
        <x-form.input 
            name="apartment" 
            label="Apartment" 
            placeholder="Sunrise Apartments"
            description-trailing="Building name"
            class="h-8 text-[11px]"
        />
        
        <x-form.input 
            name="location" 
            label="Area" 
            placeholder="Westlands"
            description-trailing="Location/Area"
            class="h-8 text-[11px]"
        />
    </div>

    {{-- Service Section --}}
    <div class="space-y-1 pt-2 border-t border-border">
        <h4 class="text-[11px] font-semibold text-foreground flex items-center gap-1.5">
            <x-lucide-wifi class="h-3.5 w-3.5 text-blue-500" />
            Service Configuration
        </h4>
        <p class="text-[9px] text-muted-foreground">Internet package and billing setup</p>
    </div>
    
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
        <x-form.item>
            <x-form.label class="text-[10px]">Service Type <span class="text-red-500">*</span></x-form.label>
            <select name="service" required class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2">
                @foreach ($arrType as $k => $v)
                    <option value="{{ $k }}">{{ $v }}</option>
                @endforeach
            </select>
            <x-form.description class="text-[9px]">PPPoE or Hotspot</x-form.description>
        </x-form.item>
        
        <x-form.item>
            <x-form.label class="text-[10px]">Package <span class="text-red-500">*</span></x-form.label>
            <select name="package" required class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2">
                @foreach ($arrPackage as $package)
                    <option value="{{ $package->id }}">{{ $package->name_plan }}</option>
                @endforeach
            </select>
            <x-form.description class="text-[9px]">Bandwidth plan</x-form.description>
        </x-form.item>
        
        <x-form.input 
            type="number"
            name="charges" 
            label="Install Fee" 
            placeholder="0"
            min="0"
            description-trailing="One-time charge"
            class="h-8 text-[11px]"
        />
    </div>

    {{-- Submit --}}
    <div class="pt-3 border-t border-border flex justify-end gap-2">
        <x-dialog.close variant="outline" class="h-8 text-[11px] px-3">Cancel</x-dialog.close>
        <x-button type="submit" class="h-8 text-[11px] px-4">
            <x-lucide-user-plus class="h-3.5 w-3.5 mr-1.5" />
            Create Customer
        </x-button>
    </div>
</x-form>