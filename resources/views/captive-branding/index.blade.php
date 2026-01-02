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
            <li class="text-foreground font-medium">Captive Portal Branding</li>
        </ol>
    </nav>

    <div class="grid grid-cols-1 xl:grid-cols-5 gap-3">
        {{-- Settings Panel --}}
        <div class="xl:col-span-2">
            <form action="{{ route('captive-branding.store') }}" method="POST" enctype="multipart/form-data" id="brandingForm" class="space-y-3">
                @csrf
                
                {{-- Header Card --}}
                <x-card class="p-3">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <div class="p-1.5 rounded-md bg-primary/10">
                                <x-lucide-palette class="h-4 w-4 text-primary" />
                            </div>
                            <div>
                                <h5 class="text-sm font-semibold text-foreground">Captive Portal Branding</h5>
                                <p class="text-[9px] text-muted-foreground">Customize your WiFi login page</p>
                            </div>
                        </div>
                        <div class="flex gap-1.5">
                            <button type="button" onclick="resetToDefaults()" class="h-8 px-3 text-[11px] inline-flex items-center justify-center rounded-md border border-input bg-background hover:bg-muted transition-colors">
                                <x-lucide-rotate-ccw class="h-3 w-3 mr-1" />
                                Reset
                            </button>
                            <x-button type="submit" size="sm" class="h-8 text-[11px]">
                                <x-lucide-save class="h-3 w-3 mr-1" />
                                Save
                            </x-button>
                        </div>
                    </div>
                </x-card>

                {{-- Tabs Card --}}
                <x-card class="overflow-hidden">
                    {{-- Tab Buttons --}}
                    <div class="flex border-b border-border overflow-x-auto">
                        @foreach(['general' => ['icon' => 'settings', 'label' => 'General'], 'colors' => ['icon' => 'palette', 'label' => 'Colors'], 'sections' => ['icon' => 'layout', 'label' => 'Sections'], 'advanced' => ['icon' => 'code', 'label' => 'Advanced']] as $tab => $config)
                        <button type="button" onclick="switchTab('{{ $tab }}')" 
                                class="tab-btn flex-1 min-w-[70px] px-3 py-2.5 text-[10px] font-medium transition-colors inline-flex items-center justify-center gap-1.5 {{ $tab === 'general' ? 'text-primary border-b-2 border-primary bg-primary/5' : 'text-muted-foreground hover:text-foreground' }}"
                                data-tab="{{ $tab }}">
                            <x-dynamic-component :component="'lucide-' . $config['icon']" class="h-3 w-3" />
                            {{ $config['label'] }}
                        </button>
                        @endforeach
                    </div>

                    <div class="p-3 max-h-[calc(100vh-320px)] overflow-y-auto">
                        {{-- General Tab --}}
                        <div class="tab-content space-y-3" id="tab-general">
                            {{-- Logo Upload --}}
                            <div class="space-y-1.5">
                                <x-label class="text-[10px]">Logo</x-label>
                                <div class="flex items-center gap-3">
                                    <div class="w-14 h-14 rounded-lg bg-muted flex items-center justify-center overflow-hidden border border-border" id="logoPreviewContainer">
                                        @if($branding->logo_url)
                                            <img src="{{ $branding->logo_url }}" class="w-full h-full object-contain" id="logoPreviewImg">
                                        @else
                                            <x-lucide-image-plus class="h-5 w-5 text-muted-foreground" id="logoPlaceholder" />
                                        @endif
                                    </div>
                                    <div class="flex-1">
                                        <input type="file" name="logo" id="logoInput" accept="image/*" class="hidden" onchange="previewLogo(this)">
                                        <label for="logoInput" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-[10px] font-medium rounded-md border border-input bg-background hover:bg-muted cursor-pointer transition-colors">
                                            <x-lucide-upload class="h-3 w-3" />
                                            Upload Logo
                                        </label>
                                        @if($branding->logo_url)
                                        <button type="button" onclick="removeLogo()" class="ml-2 text-[10px] text-red-500 hover:underline">Remove</button>
                                        @endif
                                        <p class="text-[9px] text-muted-foreground mt-1">PNG, JPG, SVG. Max 2MB</p>
                                    </div>
                                </div>
                            </div>

                            {{-- Portal Title --}}
                            <div class="space-y-1">
                                <x-label class="text-[10px]">Portal Title</x-label>
                                <x-input type="text" name="portal_title" value="{{ $branding->portal_title }}" 
                                       class="h-8 text-[11px]"
                                       onchange="updatePreview()" placeholder="WIFI" />
                            </div>

                            {{-- Portal Subtitle --}}
                            <div class="space-y-1">
                                <x-label class="text-[10px]">Portal Subtitle</x-label>
                                <x-input type="text" name="portal_subtitle" value="{{ $branding->portal_subtitle }}" 
                                       class="h-8 text-[11px]"
                                       onchange="updatePreview()" placeholder="HOTSPOT" />
                            </div>

                            {{-- Support Phone --}}
                            <div class="space-y-1">
                                <x-label class="text-[10px]">Support Phone</x-label>
                                <x-input type="text" name="support_phone" value="{{ $branding->support_phone }}" 
                                       class="h-8 text-[11px]"
                                       onchange="updatePreview()" placeholder="+254700000000" />
                            </div>

                            {{-- Currency --}}
                            <div class="grid grid-cols-2 gap-2">
                                <div class="space-y-1">
                                    <x-label class="text-[10px]">Currency Symbol</x-label>
                                    <x-input type="text" name="currency_symbol" value="{{ $branding->currency_symbol }}" 
                                           class="h-8 text-[11px]"
                                           onchange="updatePreview()" placeholder="KES" />
                                </div>
                                <div class="space-y-1">
                                    <x-label class="text-[10px]">Position</x-label>
                                    <select name="currency_position" class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2" onchange="updatePreview()">
                                        <option value="before" {{ $branding->currency_position === 'before' ? 'selected' : '' }}>Before ($ 100)</option>
                                        <option value="after" {{ $branding->currency_position === 'after' ? 'selected' : '' }}>After (100 KES)</option>
                                    </select>
                                </div>
                            </div>

                            {{-- Packages Per Row --}}
                            <div class="space-y-1">
                                <x-label class="text-[10px]">Packages Per Row</x-label>
                                <select name="packages_per_row" class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2" onchange="updatePreview()">
                                    <option value="2" {{ $branding->packages_per_row == 2 ? 'selected' : '' }}>2 Packages</option>
                                    <option value="3" {{ $branding->packages_per_row == 3 ? 'selected' : '' }}>3 Packages</option>
                                    <option value="4" {{ $branding->packages_per_row == 4 ? 'selected' : '' }}>4 Packages</option>
                                </select>
                            </div>
                        </div>

                        {{-- Colors Tab --}}
                        <div class="tab-content hidden space-y-3" id="tab-colors">
                            {{-- Primary Color --}}
                            <div class="space-y-1">
                                <x-label class="text-[10px]">Primary Color</x-label>
                                <div class="flex items-center gap-2">
                                    <input type="color" name="primary_color" value="{{ $branding->primary_color }}" 
                                           class="w-8 h-8 rounded-md border-0 cursor-pointer p-0" onchange="updatePreview(); this.nextElementSibling.value = this.value">
                                    <x-input type="text" value="{{ $branding->primary_color }}" 
                                           class="flex-1 h-8 text-[11px] font-mono"
                                           onchange="this.previousElementSibling.value = this.value; updatePreview()" />
                                </div>
                            </div>

                            {{-- Secondary Color --}}
                            <div class="space-y-1">
                                <x-label class="text-[10px]">Secondary Color</x-label>
                                <div class="flex items-center gap-2">
                                    <input type="color" name="secondary_color" value="{{ $branding->secondary_color }}" 
                                           class="w-8 h-8 rounded-md border-0 cursor-pointer p-0" onchange="updatePreview(); this.nextElementSibling.value = this.value">
                                    <x-input type="text" value="{{ $branding->secondary_color }}" 
                                           class="flex-1 h-8 text-[11px] font-mono"
                                           onchange="this.previousElementSibling.value = this.value; updatePreview()" />
                                </div>
                            </div>

                            {{-- Background Color --}}
                            <div class="space-y-1">
                                <x-label class="text-[10px]">Background Color</x-label>
                                <div class="flex items-center gap-2">
                                    <input type="color" name="background_color" value="{{ $branding->background_color }}" 
                                           class="w-8 h-8 rounded-md border-0 cursor-pointer p-0" onchange="updatePreview(); this.nextElementSibling.value = this.value">
                                    <x-input type="text" value="{{ $branding->background_color }}" 
                                           class="flex-1 h-8 text-[11px] font-mono"
                                           onchange="this.previousElementSibling.value = this.value; updatePreview()" />
                                </div>
                            </div>

                            {{-- Text Color --}}
                            <div class="space-y-1">
                                <x-label class="text-[10px]">Text Color</x-label>
                                <div class="flex items-center gap-2">
                                    <input type="color" name="text_color" value="{{ $branding->text_color }}" 
                                           class="w-8 h-8 rounded-md border-0 cursor-pointer p-0" onchange="updatePreview(); this.nextElementSibling.value = this.value">
                                    <x-input type="text" value="{{ $branding->text_color }}" 
                                           class="flex-1 h-8 text-[11px] font-mono"
                                           onchange="this.previousElementSibling.value = this.value; updatePreview()" />
                                </div>
                            </div>

                            {{-- Background Type --}}
                            <div class="space-y-1">
                                <x-label class="text-[10px]">Background Type</x-label>
                                <select name="background_type" id="backgroundType" class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2" onchange="toggleBackgroundOptions(); updatePreview()">
                                    <option value="solid" {{ $branding->background_type === 'solid' ? 'selected' : '' }}>Solid Color</option>
                                    <option value="gradient" {{ $branding->background_type === 'gradient' ? 'selected' : '' }}>Gradient</option>
                                    <option value="pattern" {{ $branding->background_type === 'pattern' ? 'selected' : '' }}>Pattern</option>
                                    <option value="image" {{ $branding->background_type === 'image' ? 'selected' : '' }}>Image</option>
                                </select>
                            </div>

                            {{-- Gradient Options --}}
                            <div id="gradientOptions" class="{{ $branding->background_type === 'gradient' ? '' : 'hidden' }} space-y-2">
                                <div class="grid grid-cols-2 gap-2">
                                    <div class="space-y-1">
                                        <x-label class="text-[10px]">Start Color</x-label>
                                        <input type="color" name="gradient_start" value="{{ $branding->gradient_start }}" 
                                               class="w-full h-8 rounded-md border-0 cursor-pointer" onchange="updatePreview()">
                                    </div>
                                    <div class="space-y-1">
                                        <x-label class="text-[10px]">End Color</x-label>
                                        <input type="color" name="gradient_end" value="{{ $branding->gradient_end }}" 
                                               class="w-full h-8 rounded-md border-0 cursor-pointer" onchange="updatePreview()">
                                    </div>
                                </div>
                                <div class="space-y-1">
                                    <x-label class="text-[10px]">Direction</x-label>
                                    <select name="gradient_direction" class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2" onchange="updatePreview()">
                                        <option value="180deg" {{ $branding->gradient_direction === '180deg' ? 'selected' : '' }}>Top to Bottom</option>
                                        <option value="0deg" {{ $branding->gradient_direction === '0deg' ? 'selected' : '' }}>Bottom to Top</option>
                                        <option value="90deg" {{ $branding->gradient_direction === '90deg' ? 'selected' : '' }}>Left to Right</option>
                                        <option value="270deg" {{ $branding->gradient_direction === '270deg' ? 'selected' : '' }}>Right to Left</option>
                                        <option value="135deg" {{ $branding->gradient_direction === '135deg' ? 'selected' : '' }}>Diagonal ?</option>
                                        <option value="45deg" {{ $branding->gradient_direction === '45deg' ? 'selected' : '' }}>Diagonal ?</option>
                                    </select>
                                </div>
                            </div>

                            {{-- Background Image --}}
                            <div id="imageOptions" class="{{ $branding->background_type === 'image' ? '' : 'hidden' }} space-y-1.5">
                                <x-label class="text-[10px]">Background Image</x-label>
                                <input type="file" name="background_image" accept="image/*" 
                                    class="w-full text-[10px] text-muted-foreground file:mr-2 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-[10px] file:bg-muted file:text-foreground hover:file:bg-muted/80 cursor-pointer">
                                @if($branding->background_image_url)
                                <div class="mt-1.5 flex items-center gap-2">
                                    <img src="{{ $branding->background_image_url }}" class="h-8 rounded">
                                    <button type="button" onclick="removeBackground()" class="text-[10px] text-red-500 hover:underline">Remove</button>
                                </div>
                                @endif
                            </div>

                            {{-- Animated Nodes Toggle --}}
                            <div class="flex items-center justify-between p-2.5 bg-muted/50 rounded-lg">
                                <div>
                                    <span class="text-[11px] font-medium text-foreground">Animated Nodes</span>
                                    <p class="text-[9px] text-muted-foreground">Floating background dots</p>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="show_animated_nodes" {{ $branding->show_animated_nodes ? 'checked' : '' }} class="sr-only peer" onchange="updatePreview()">
                                    <div class="w-8 h-4 bg-muted rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-background after:border after:border-border after:rounded-full after:h-3 after:w-3 after:transition-all peer-checked:bg-primary"></div>
                                </label>
                            </div>
                        </div>

                        {{-- Sections Tab --}}
                        <div class="tab-content hidden space-y-2" id="tab-sections">
                            @foreach([
                                ['name' => 'show_logo', 'label' => 'Show Logo', 'desc' => 'Display company logo', 'checked' => $branding->show_logo],
                                ['name' => 'show_title', 'label' => 'Show Title', 'desc' => 'Display portal title', 'checked' => $branding->show_title],
                                ['name' => 'show_steps', 'label' => 'Show Steps', 'desc' => 'Step indicators', 'checked' => $branding->show_steps],
                                ['name' => 'show_support_button', 'label' => 'Support Button', 'desc' => 'Phone support link', 'checked' => $branding->show_support_button],
                                ['name' => 'show_package_type_badge', 'label' => 'Package Badge', 'desc' => 'Unlimited/Limited badge', 'checked' => $branding->show_package_type_badge],
                                ['name' => 'show_package_validity', 'label' => 'Show Validity', 'desc' => 'Package duration', 'checked' => $branding->show_package_validity],
                                ['name' => 'show_voucher_section', 'label' => 'Voucher Section', 'desc' => 'Voucher redemption', 'checked' => $branding->show_voucher_section],
                                ['name' => 'show_login_section', 'label' => 'Login Section', 'desc' => 'Username/password login', 'checked' => $branding->show_login_section],
                                ['name' => 'show_footer', 'label' => 'Show Footer', 'desc' => 'Copyright & links', 'checked' => $branding->show_footer],
                                ['name' => 'glass_effect', 'label' => 'Glass Effect', 'desc' => 'Frosted glass cards', 'checked' => $branding->glass_effect],
                            ] as $toggle)
                            <div class="flex items-center justify-between p-2.5 bg-muted/50 rounded-lg">
                                <div>
                                    <span class="text-[11px] font-medium text-foreground">{{ $toggle['label'] }}</span>
                                    <p class="text-[9px] text-muted-foreground">{{ $toggle['desc'] }}</p>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="{{ $toggle['name'] }}" {{ $toggle['checked'] ? 'checked' : '' }} class="sr-only peer" onchange="updatePreview()">
                                    <div class="w-8 h-4 bg-muted rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-background after:border after:border-border after:rounded-full after:h-3 after:w-3 after:transition-all peer-checked:bg-primary"></div>
                                </label>
                            </div>
                            @endforeach
                        </div>

                        {{-- Advanced Tab --}}
                        <div class="tab-content hidden space-y-3" id="tab-advanced">
                            {{-- Button Style --}}
                            <div class="space-y-1">
                                <x-label class="text-[10px]">Button Style</x-label>
                                <select name="button_style" class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2" onchange="updatePreview()">
                                    <option value="gradient" {{ $branding->button_style === 'gradient' ? 'selected' : '' }}>Gradient</option>
                                    <option value="solid" {{ $branding->button_style === 'solid' ? 'selected' : '' }}>Solid</option>
                                    <option value="outline" {{ $branding->button_style === 'outline' ? 'selected' : '' }}>Outline</option>
                                </select>
                            </div>

                            {{-- Border Radius --}}
                            <div class="grid grid-cols-2 gap-2">
                                <div class="space-y-1">
                                    <x-label class="text-[10px]">Card Radius</x-label>
                                    <select name="card_border_radius" class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2" onchange="updatePreview()">
                                        <option value="0px" {{ $branding->card_border_radius === '0px' ? 'selected' : '' }}>None</option>
                                        <option value="8px" {{ $branding->card_border_radius === '8px' ? 'selected' : '' }}>Small</option>
                                        <option value="12px" {{ $branding->card_border_radius === '12px' ? 'selected' : '' }}>Medium</option>
                                        <option value="20px" {{ $branding->card_border_radius === '20px' ? 'selected' : '' }}>Large</option>
                                        <option value="28px" {{ $branding->card_border_radius === '28px' ? 'selected' : '' }}>Extra Large</option>
                                    </select>
                                </div>
                                <div class="space-y-1">
                                    <x-label class="text-[10px]">Button Radius</x-label>
                                    <select name="button_border_radius" class="w-full h-8 text-[11px] rounded-md border border-input bg-background px-2" onchange="updatePreview()">
                                        <option value="0px" {{ $branding->button_border_radius === '0px' ? 'selected' : '' }}>None</option>
                                        <option value="6px" {{ $branding->button_border_radius === '6px' ? 'selected' : '' }}>Small</option>
                                        <option value="12px" {{ $branding->button_border_radius === '12px' ? 'selected' : '' }}>Medium</option>
                                        <option value="20px" {{ $branding->button_border_radius === '20px' ? 'selected' : '' }}>Large</option>
                                        <option value="50px" {{ $branding->button_border_radius === '50px' ? 'selected' : '' }}>Pill</option>
                                    </select>
                                </div>
                            </div>

                            {{-- Custom Labels --}}
                            <div class="space-y-1">
                                <x-label class="text-[10px]">Packages Title</x-label>
                                <x-input type="text" name="packages_title" value="{{ $branding->packages_title }}" 
                                       class="h-8 text-[11px]"
                                       onchange="updatePreview()" placeholder="Internet Packages" />
                            </div>

                            <div class="space-y-1">
                                <x-label class="text-[10px]">Login Button Text</x-label>
                                <x-input type="text" name="login_button_text" value="{{ $branding->login_button_text }}" 
                                       class="h-8 text-[11px]"
                                       onchange="updatePreview()" placeholder="Connect Now" />
                            </div>

                            <div class="space-y-1">
                                <x-label class="text-[10px]">Voucher Button Text</x-label>
                                <x-input type="text" name="voucher_button_text" value="{{ $branding->voucher_button_text }}" 
                                       class="h-8 text-[11px]"
                                       onchange="updatePreview()" placeholder="Redeem Voucher Code" />
                            </div>

                            {{-- Custom CSS --}}
                            <div class="space-y-1">
                                <x-label class="text-[10px]">Custom CSS</x-label>
                                <textarea name="custom_css" rows="4" 
                                    class="w-full rounded-md text-[10px] border border-input bg-background px-3 py-2 resize-none font-mono focus:ring-2 focus:ring-ring focus:border-ring"
                                    placeholder="/* Your custom CSS */">{{ $branding->custom_css }}</textarea>
                            </div>
                        </div>
                    </div>
                </x-card>
            </form>
        </div>

        {{-- Live Preview Panel --}}
        <div class="xl:col-span-3">
            <x-card class="p-3 sticky top-3">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center gap-2">
                        <div class="p-1.5 rounded-md bg-emerald-500/10">
                            <x-lucide-eye class="h-4 w-4 text-emerald-500" />
                        </div>
                        <div>
                            <h5 class="text-sm font-semibold text-foreground">Live Preview</h5>
                            <p class="text-[9px] text-muted-foreground">See changes in real-time</p>
                        </div>
                    </div>
                    <div class="flex gap-1">
                        <button type="button" onclick="setPreviewDevice('mobile')" class="device-btn p-1.5 text-[10px] rounded-md bg-primary text-primary-foreground" data-device="mobile">
                            <x-lucide-smartphone class="h-4 w-4" />
                        </button>
                        <button type="button" onclick="setPreviewDevice('tablet')" class="device-btn p-1.5 text-[10px] rounded-md bg-muted text-muted-foreground hover:bg-muted/80" data-device="tablet">
                            <x-lucide-tablet class="h-4 w-4" />
                        </button>
                    </div>
                </div>
                
                {{-- Preview Frame --}}
                <div class="flex justify-center bg-muted/50 rounded-lg p-4 min-h-[550px]">
                    <div id="previewFrame" class="bg-background rounded-[20px] shadow-xl overflow-hidden transition-all duration-300 border border-border" style="width: 320px; height: 580px;">
                        <iframe id="previewIframe" src="about:blank" class="w-full h-full border-0"></iframe>
                    </div>
                </div>
            </x-card>
        </div>
    </div>
</div>

{{-- Reset Confirmation Modal --}}
<div id="resetModal" class="fixed inset-0 z-50 hidden">
    <div class="fixed inset-0 bg-black/50" onclick="closeResetModal()"></div>
    <div class="fixed inset-0 flex items-center justify-center p-4">
        <div class="bg-background rounded-lg shadow-xl border border-border w-full max-w-sm relative">
            <div class="p-6 text-center">
                <div class="w-14 h-14 rounded-full bg-red-100 dark:bg-red-900/30 flex items-center justify-center mx-auto mb-4">
                    <x-lucide-rotate-ccw class="h-6 w-6 text-red-600" />
                </div>
                <h5 class="text-foreground font-semibold mb-2">Reset to Defaults?</h5>
                <p class="text-muted-foreground text-[11px] mb-4">This will remove all customizations including uploaded logo and background.</p>
                <div class="flex gap-2">
                    <button onclick="closeResetModal()" class="flex-1 h-9 px-4 text-[11px] border border-input rounded-md bg-background hover:bg-muted transition-colors">Cancel</button>
                    <form action="{{ route('captive-branding.reset') }}" method="POST" class="flex-1">
                        @csrf
                        <button type="submit" class="w-full h-9 px-4 text-[11px] bg-red-500 text-white rounded-md hover:bg-red-600 transition-colors">Reset</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const samplePackages = @json($samplePackages);
    const currentBranding = @json($branding);
    
    // Tab switching
    function switchTab(tab) {
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.classList.remove('text-primary', 'border-b-2', 'border-primary', 'bg-primary/5');
            btn.classList.add('text-muted-foreground');
        });
        document.querySelector(`[data-tab="${tab}"]`).classList.add('text-primary', 'border-b-2', 'border-primary', 'bg-primary/5');
        document.querySelector(`[data-tab="${tab}"]`).classList.remove('text-muted-foreground');
        
        document.querySelectorAll('.tab-content').forEach(content => content.classList.add('hidden'));
        document.getElementById(`tab-${tab}`).classList.remove('hidden');
    }

    // Toggle background options
    function toggleBackgroundOptions() {
        const type = document.getElementById('backgroundType').value;
        document.getElementById('gradientOptions').classList.toggle('hidden', type !== 'gradient');
        document.getElementById('imageOptions').classList.toggle('hidden', type !== 'image');
    }

    // Preview device switching
    function setPreviewDevice(device) {
        const frame = document.getElementById('previewFrame');
        document.querySelectorAll('.device-btn').forEach(btn => {
            btn.classList.remove('bg-primary', 'text-primary-foreground');
            btn.classList.add('bg-muted', 'text-muted-foreground');
        });
        document.querySelector(`[data-device="${device}"]`).classList.add('bg-primary', 'text-primary-foreground');
        document.querySelector(`[data-device="${device}"]`).classList.remove('bg-muted', 'text-muted-foreground');
        
        if (device === 'mobile') {
            frame.style.width = '320px';
            frame.style.height = '580px';
        } else if (device === 'tablet') {
            frame.style.width = '600px';
            frame.style.height = '500px';
        }
    }

    // Logo preview
    function previewLogo(input) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const container = document.getElementById('logoPreviewContainer');
                container.innerHTML = `<img src="${e.target.result}" class="w-full h-full object-contain" id="logoPreviewImg">`;
                updatePreview();
            };
            reader.readAsDataURL(input.files[0]);
        }
    }

    // Get form data
    function getFormData() {
        const form = document.getElementById('brandingForm');
        const formData = new FormData(form);
        const data = {};
        
        formData.forEach((value, key) => {
            if (key !== 'logo' && key !== 'background_image' && key !== 'favicon' && key !== '_token') {
                data[key] = value;
            }
        });

        // Handle checkboxes
        const checkboxes = form.querySelectorAll('input[type="checkbox"]');
        checkboxes.forEach(cb => {
            data[cb.name] = cb.checked;
        });

        // Handle logo preview
        const logoImg = document.getElementById('logoPreviewImg');
        if (logoImg) {
            data.logo_url = logoImg.src;
        }

        return data;
    }

    // Update preview
    function updatePreview() {
        const data = getFormData();
        const iframe = document.getElementById('previewIframe');
        const previewHTML = generatePreviewHTML(data);
        iframe.srcdoc = previewHTML;
    }

    // Generate preview HTML
    function generatePreviewHTML(b) {
        const primaryColor = b.primary_color || '#f97316';
        const secondaryColor = b.secondary_color || '#ea580c';
        const bgColor = b.background_color || '#f8fafc';
        const textColor = b.text_color || '#1e293b';
        const cardRadius = b.card_border_radius || '16px';
        const btnRadius = b.button_border_radius || '8px';
        const glassEffect = b.glass_effect !== false;
        const showNodes = b.show_animated_nodes !== false;
        const currency = b.currency_symbol || 'KES';
        const currencyPos = b.currency_position || 'after';
        const packagesPerRow = b.packages_per_row || 3;

        let bgStyle = `background: ${bgColor};`;
        if (b.background_type === 'gradient') {
            bgStyle = `background: linear-gradient(${b.gradient_direction || '180deg'}, ${b.gradient_start || '#fff'}, ${b.gradient_end || '#f8fafc'});`;
        } else if (b.background_type === 'image' && b.background_image_url) {
            bgStyle = `background: url('${b.background_image_url}') center/cover no-repeat;`;
        }

        const cardBg = glassEffect ? 'rgba(255,255,255,0.85)' : '#ffffff';
        const cardStyle = `background: ${cardBg}; border-radius: ${cardRadius}; ${glassEffect ? 'backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px);' : ''} border: 1px solid rgba(0,0,0,0.08); box-shadow: 0 2px 12px rgba(0,0,0,0.04);`;

        let btnStyle = '';
        if (b.button_style === 'gradient') {
            btnStyle = `background: linear-gradient(135deg, ${primaryColor}, ${secondaryColor}); color: white; border: none;`;
        } else if (b.button_style === 'solid') {
            btnStyle = `background: ${primaryColor}; color: white; border: none;`;
        } else {
            btnStyle = `background: transparent; border: 2px solid ${primaryColor}; color: ${primaryColor};`;
        }

        const formatPrice = (price) => {
            return currencyPos === 'before' ? `${currency} ${price}` : `${price} <span style="font-size:9px;opacity:0.7;">${currency}</span>`;
        };

        const nodesHTML = showNodes ? `
            <div class="node" style="top:10%;left:6%;animation-delay:0s;"></div>
            <div class="node" style="top:18%;left:90%;animation-delay:1s;"></div>
            <div class="node" style="top:45%;left:3%;animation-delay:2s;"></div>
            <div class="node" style="top:70%;left:94%;animation-delay:3s;"></div>
        ` : '';

        const stepsHTML = b.show_steps !== false ? `
            <div style="display:flex;justify-content:center;gap:10px;margin-bottom:12px;">
                <div style="display:flex;flex-direction:column;align-items:center;gap:3px;">
                    <div style="width:22px;height:22px;border-radius:50%;background:${primaryColor};color:white;font-size:9px;font-weight:700;display:flex;align-items:center;justify-content:center;">1</div>
                    <span style="font-size:8px;color:#64748b;">Select</span>
                </div>
                <div style="width:16px;height:1px;background:#e2e8f0;margin-top:10px;"></div>
                <div style="display:flex;flex-direction:column;align-items:center;gap:3px;">
                    <div style="width:22px;height:22px;border-radius:50%;background:#e2e8f0;color:#64748b;font-size:9px;font-weight:700;display:flex;align-items:center;justify-content:center;">2</div>
                    <span style="font-size:8px;color:#64748b;">Pay</span>
                </div>
                <div style="width:16px;height:1px;background:#e2e8f0;margin-top:10px;"></div>
                <div style="display:flex;flex-direction:column;align-items:center;gap:3px;">
                    <div style="width:22px;height:22px;border-radius:50%;background:#e2e8f0;color:#64748b;font-size:9px;font-weight:700;display:flex;align-items:center;justify-content:center;">3</div>
                    <span style="font-size:8px;color:#64748b;">Connect</span>
                </div>
            </div>
        ` : '';

        const supportHTML = b.show_support_button !== false ? `
            <a href="#" style="display:inline-flex;align-items:center;gap:6px;padding:8px 14px;background:${primaryColor}10;border:1px solid ${primaryColor}30;border-radius:${btnRadius};color:${secondaryColor};font-size:10px;font-weight:600;text-decoration:none;">
                ?? ${b.support_button_text || 'Support'}: ${b.support_phone || 'Call Us'}
            </a>
        ` : '';

        const logoHTML = b.show_logo !== false && b.logo_url ? `
            <img src="${b.logo_url}" style="height:40px;margin:0 auto 8px;display:block;object-fit:contain;">
        ` : '';

        const titleHTML = b.show_title !== false ? `
            <h1 style="color:${textColor};font-size:15px;font-weight:700;margin-bottom:10px;">
                ${b.portal_title || 'WIFI'} <span style="color:${primaryColor};">${b.portal_subtitle || 'HOTSPOT'}</span>
            </h1>
        ` : '';

        let packagesHTML = '';
        samplePackages.forEach((pkg, i) => {
            const badgeHTML = b.show_package_type_badge !== false ? `
                <div style="display:inline-block;padding:2px 6px;background:${primaryColor}15;color:${secondaryColor};font-size:8px;font-weight:700;border-radius:12px;margin-bottom:4px;">
                    ${pkg.typebp || 'Unlimited'}
                </div>
            ` : '';
            
            const validityHTML = b.show_package_validity !== false ? `
                <div style="color:#64748b;font-size:9px;margin-top:2px;">${pkg.validity} ${pkg.validity_unit}</div>
            ` : '';

            packagesHTML += `
                <div style="background:rgba(255,255,255,0.9);border:1px solid #e2e8f0;border-radius:10px;padding:10px 6px;text-align:center;cursor:pointer;transition:all 0.2s;">
                    ${badgeHTML}
                    <div style="color:${textColor};font-size:10px;font-weight:600;margin-bottom:3px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${pkg.name_plan}</div>
                    <div style="color:${primaryColor};font-size:18px;font-weight:700;">${formatPrice(parseInt(pkg.price))}</div>
                    ${validityHTML}
                </div>
            `;
        });

        const voucherHTML = b.show_voucher_section !== false ? `
            <div style="display:flex;align-items:center;gap:8px;margin:14px 0;color:#94a3b8;font-size:10px;">
                <div style="flex:1;height:1px;background:#e2e8f0;"></div>
                or use voucher
                <div style="flex:1;height:1px;background:#e2e8f0;"></div>
            </div>
            <button style="width:100%;padding:10px;background:rgba(255,255,255,0.7);border:1px dashed ${primaryColor}60;border-radius:${btnRadius};color:${secondaryColor};font-size:11px;font-weight:600;cursor:pointer;">
                ??? ${b.voucher_button_text || 'Redeem Voucher'}
            </button>
        ` : '';

        const loginHTML = b.show_login_section !== false ? `
            <div style="${cardStyle}padding:14px;margin-bottom:10px;">
                <div style="color:#334155;font-size:11px;font-weight:600;margin-bottom:10px;display:flex;align-items:center;gap:6px;">
                    <span style="color:${primaryColor};">??</span> ${b.login_title || 'Account Login'}
                </div>
                <div style="margin-bottom:8px;">
                    <input type="text" placeholder="${b.username_placeholder || 'Username'}" style="width:100%;padding:9px;border:1px solid #e2e8f0;border-radius:8px;font-size:12px;box-sizing:border-box;">
                </div>
                <div style="margin-bottom:10px;">
                    <input type="password" placeholder="${b.password_placeholder || 'Password'}" style="width:100%;padding:9px;border:1px solid #e2e8f0;border-radius:8px;font-size:12px;box-sizing:border-box;">
                </div>
                <button style="width:100%;padding:10px;${btnStyle}border-radius:${btnRadius};font-size:12px;font-weight:600;cursor:pointer;">
                    ${b.login_button_text || 'Connect Now'}
                </button>
            </div>
        ` : '';

        const footerHTML = b.show_footer !== false ? `
            <div style="text-align:center;padding:10px;color:#94a3b8;font-size:9px;">
                © ${new Date().getFullYear()} ${b.portal_title || 'WiFi Portal'}
            </div>
        ` : '';

        return `
            <!DOCTYPE html>
            <html>
            <head>
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <style>
                    * { box-sizing: border-box; margin: 0; padding: 0; }
                    body { 
                        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                        ${bgStyle}
                        min-height: 100vh;
                        position: relative;
                    }
                    .node {
                        position: absolute;
                        width: 5px;
                        height: 5px;
                        background: ${b.node_color || primaryColor + '60'};
                        border-radius: 50%;
                        animation: float 5s ease-in-out infinite;
                    }
                    @keyframes float {
                        0%, 100% { transform: translateY(0) scale(1); opacity: 0.4; }
                        50% { transform: translateY(-12px) scale(1.2); opacity: 0.7; }
                    }
                    .container { max-width: 400px; margin: 0 auto; padding: 12px; position: relative; z-index: 10; }
                    ${b.custom_css || ''}
                </style>
            </head>
            <body>
                ${nodesHTML}
                <div class="container">
                    <div style="${cardStyle}text-align:center;padding:18px 14px;margin-bottom:10px;">
                        ${logoHTML}
                        ${titleHTML}
                        ${stepsHTML}
                        ${supportHTML}
                    </div>
                    <div style="${cardStyle}padding:14px;margin-bottom:10px;">
                        <div style="color:#334155;font-size:11px;font-weight:600;margin-bottom:10px;display:flex;align-items:center;gap:6px;">
                            <span style="color:${primaryColor};">??</span> ${b.packages_title || 'Internet Packages'}
                        </div>
                        <div style="display:grid;grid-template-columns:repeat(${packagesPerRow},1fr);gap:8px;">
                            ${packagesHTML}
                        </div>
                        ${voucherHTML}
                    </div>
                    ${loginHTML}
                    ${footerHTML}
                </div>
            </body>
            </html>
        `;
    }

    // Reset modal
    function resetToDefaults() {
        document.getElementById('resetModal').classList.remove('hidden');
    }

    function closeResetModal() {
        document.getElementById('resetModal').classList.add('hidden');
    }

    // Remove logo
    function removeLogo() {
        fetch('{{ route("captive-branding.remove-logo") }}', {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            }
        }).then(() => {
            document.getElementById('logoPreviewContainer').innerHTML = '<svg class="h-5 w-5 text-muted-foreground" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>';
            updatePreview();
        });
    }

    // Remove background
    function removeBackground() {
        fetch('{{ route("captive-branding.remove-background") }}', {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            }
        }).then(() => location.reload());
    }

    // Initialize
    document.addEventListener('DOMContentLoaded', function() {
        toggleBackgroundOptions();
        updatePreview();
    });
</script>
@endpush