@extends('layouts.app')

@section('content')
<div class="space-y-3" x-data="accountSettings()" x-cloak>
    {{-- Breadcrumb --}}
    <nav class="flex text-[11px]" aria-label="Breadcrumb">
        <ol class="inline-flex items-center space-x-1">
            <li>
                <a href="{{ route('home') }}" class="text-muted-foreground hover:text-foreground">
                    <x-lucide-home class="h-3 w-3" />
                </a>
            </li>
            <li><x-lucide-chevron-right class="h-3 w-3 text-muted-foreground" /></li>
            <li class="text-foreground font-medium">Account Settings</li>
        </ol>
    </nav>

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-foreground">Account Settings</h1>
            <p class="text-[11px] text-muted-foreground">Manage your profile and account security</p>
        </div>
    </div>

    {{-- Success/Error Messages --}}
    @if (session('success'))
    <div class="p-3 rounded-lg bg-green-500/10 border border-green-500/20">
        <div class="flex items-center gap-2">
            <x-lucide-check-circle class="h-4 w-4 text-green-500" />
            <span class="text-sm text-green-600 dark:text-green-400">{{ session('success') }}</span>
        </div>
    </div>
    @endif

    @if (session('error'))
    <div class="p-3 rounded-lg bg-red-500/10 border border-red-500/20">
        <div class="flex items-center gap-2">
            <x-lucide-alert-circle class="h-4 w-4 text-red-500" />
            <span class="text-sm text-red-600 dark:text-red-400">{{ session('error') }}</span>
        </div>
    </div>
    @endif

    {{-- Main Grid --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-3">
        {{-- Profile Card --}}
        <div class="lg:col-span-1">
            <x-card class="overflow-hidden">
                {{-- Header Banner --}}
                <div class="h-20 bg-gradient-to-r from-primary to-primary/70 relative">
                    <div class="absolute inset-0 opacity-20">
                        <svg class="w-full h-full" viewBox="0 0 100 100" preserveAspectRatio="none">
                            <defs>
                                <pattern id="dots" x="0" y="0" width="10" height="10" patternUnits="userSpaceOnUse">
                                    <circle cx="2" cy="2" r="1" fill="white"/>
                                </pattern>
                            </defs>
                            <rect fill="url(#dots)" width="100" height="100"/>
                        </svg>
                    </div>
                </div>

                {{-- Profile Content --}}
                <div class="px-4 pb-4 text-center -mt-10">
                    {{-- Avatar with Initials --}}
                    <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-background border-4 border-background shadow-lg mb-3">
                        <div class="w-full h-full rounded-full bg-primary/10 flex items-center justify-center">
                            <span class="text-2xl font-bold text-primary">
                                {{ strtoupper(substr($userDetail->name, 0, 2)) }}
                            </span>
                        </div>
                    </div>

                    {{-- Name & Email --}}
                    <h3 class="text-base font-bold text-foreground">{{ $userDetail->name }}</h3>
                    <p class="text-[11px] text-muted-foreground">{{ $userDetail->email }}</p>

                    {{-- Role Badge --}}
                    <div class="mt-2">
                        <span class="inline-flex items-center text-[9px] px-2 py-0.5 rounded-full bg-primary/10 text-primary font-medium">
                            <x-lucide-shield class="h-2.5 w-2.5 mr-1" />
                            {{ ucfirst($userDetail->type ?? 'User') }}
                        </span>
                    </div>

                    {{-- Divider --}}
                    <div class="my-4 border-t border-border"></div>

                    {{-- User Details --}}
                    <div class="space-y-2.5 text-left">
                        <div class="flex items-center justify-between p-2 rounded-lg bg-muted/50">
                            <div class="flex items-center gap-2">
                                <x-lucide-building class="h-3.5 w-3.5 text-muted-foreground" />
                                <span class="text-[10px] text-muted-foreground">Company</span>
                            </div>
                            <span class="text-[11px] font-medium text-foreground">{{ $userDetail->name }}</span>
                        </div>

                        <div class="flex items-center justify-between p-2 rounded-lg bg-muted/50">
                            <div class="flex items-center gap-2">
                                <x-lucide-phone class="h-3.5 w-3.5 text-muted-foreground" />
                                <span class="text-[10px] text-muted-foreground">Phone</span>
                            </div>
                            <span class="text-[11px] font-medium text-foreground">{{ $userDetail->phone_number ?? 'Not set' }}</span>
                        </div>

                        <div class="flex items-center justify-between p-2 rounded-lg bg-muted/50">
                            <div class="flex items-center gap-2">
                                <x-lucide-map-pin class="h-3.5 w-3.5 text-muted-foreground" />
                                <span class="text-[10px] text-muted-foreground">Location</span>
                            </div>
                            <span class="text-[11px] font-medium text-foreground">{{ $userDetail->location ?? 'Not set' }}</span>
                        </div>

                        <div class="flex items-center justify-between p-2 rounded-lg bg-muted/50">
                            <div class="flex items-center gap-2">
                                <x-lucide-ticket class="h-3.5 w-3.5 text-muted-foreground" />
                                <span class="text-[10px] text-muted-foreground">Referral Code</span>
                            </div>
                            <span class="text-[11px] font-mono font-medium text-primary">{{ $userDetail->referral_code ?? 'N/A' }}</span>
                        </div>

                        <div class="flex items-center justify-between p-2 rounded-lg bg-muted/50">
                            <div class="flex items-center gap-2">
                                <x-lucide-calendar class="h-3 w-3.5 text-muted-foreground" />
                                <span class="text-[10px] text-muted-foreground">Member Since</span>
                            </div>
                            <span class="text-[11px] font-medium text-foreground">{{ $userDetail->created_at->format('M d, Y') }}</span>
                        </div>
                    </div>
                </div>
            </x-card>
        </div>

        {{-- Right Column --}}
        <div class="lg:col-span-2 space-y-3">
            {{-- Edit Profile Card --}}
            <x-card>
                <div class="p-3 border-b border-border">
                    <div class="flex items-center gap-2">
                        <div class="p-1.5 rounded-md bg-primary/10">
                            <x-lucide-user-cog class="h-4 w-4 text-primary" />
                        </div>
                        <div>
                            <h5 class="text-sm font-semibold text-foreground">Edit Profile</h5>
                            <p class="text-[9px] text-muted-foreground">Update your basic information</p>
                        </div>
                    </div>
                </div>

                <form method="POST" action="{{ route('update.account') }}" class="p-3">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        {{-- Name --}}
                        <div class="space-y-1">
                            <x-label class="text-[10px]">{{ __('Full Name') }} <span class="text-red-500">*</span></x-label>
                            <x-input 
                                type="text" 
                                name="name" 
                                value="{{ $userDetail->name }}" 
                                placeholder="{{ __('Enter Your Name') }}"
                                class="h-8 text-[11px]" 
                                required 
                            />
                            @error('name')
                                <p class="text-[9px] text-red-500">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Phone Number --}}
                        <div class="space-y-1">
                            <x-label class="text-[10px]">{{ __('Phone Number') }}</x-label>
                            <x-input 
                                type="tel" 
                                name="phone_number" 
                                value="{{ $userDetail->phone_number }}" 
                                placeholder="{{ __('Enter Your Phone Number') }}"
                                class="h-8 text-[11px]" 
                            />
                        </div>

                        {{-- Location --}}
                        <div class="space-y-1 sm:col-span-2">
                            <x-label class="text-[10px]">{{ __('Location') }}</x-label>
                            <x-input 
                                type="text" 
                                name="location" 
                                value="{{ $userDetail->location }}" 
                                placeholder="{{ __('Enter Your Location') }}"
                                class="h-8 text-[11px]" 
                            />
                        </div>
                    </div>

                    <div class="mt-4 flex justify-end">
                        <x-button type="submit" size="sm" class="h-8 text-[11px]">
                            <x-lucide-save class="h-3.5 w-3.5 mr-1.5" />
                            Save Changes
                        </x-button>
                    </div>
                </form>
            </x-card>

            {{-- Change Email Card --}}
            <x-card>
                <div class="p-3 border-b border-border">
                    <div class="flex items-center gap-2">
                        <div class="p-1.5 rounded-md bg-blue-500/10">
                            <x-lucide-mail class="h-4 w-4 text-blue-500" />
                        </div>
                        <div>
                            <h5 class="text-sm font-semibold text-foreground">Change Email</h5>
                            <p class="text-[9px] text-muted-foreground">Update your email address with verification</p>
                        </div>
                    </div>
                </div>

                <div class="p-3">
                    {{-- Current Email --}}
                    <div class="flex items-center justify-between p-3 rounded-lg bg-muted/50 border border-border mb-3">
                        <div class="flex items-center gap-3">
                            <div class="p-2 rounded-md bg-background border border-border">
                                <x-lucide-mail class="h-4 w-4 text-muted-foreground" />
                            </div>
                            <div>
                                <p class="text-[11px] font-medium text-foreground">Current Email</p>
                                <p class="text-[10px] text-muted-foreground">{{ $userDetail->email }}</p>
                            </div>
                        </div>
                        @if($userDetail->email_verified_at)
                            <span class="inline-flex items-center text-[9px] px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400 font-medium">
                                <x-lucide-check-circle class="h-2.5 w-2.5 mr-1" />
                                Verified
                            </span>
                        @endif
                    </div>

                    {{-- Change Email Form - Step 1 --}}
                    <div x-show="!emailChangeStep" class="space-y-3">
                        <div class="space-y-1">
                            <x-label class="text-[10px]">New Email Address</x-label>
                            <input 
                                type="email" 
                                x-model="newEmail"
                                placeholder="Enter new email address"
                                class="flex h-8 w-full rounded-md border border-input bg-background px-3 py-2 text-[11px] ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                            />
                        </div>
                        <div class="space-y-1">
                            <x-label class="text-[10px]">Current Password (to confirm)</x-label>
                            <input 
                                type="password" 
                                x-model="emailChangePassword"
                                placeholder="Enter your current password"
                                class="flex h-8 w-full rounded-md border border-input bg-background px-3 py-2 text-[11px] ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                            />
                        </div>
                        <button 
                            type="button"
                            class="inline-flex items-center justify-center whitespace-nowrap rounded-md text-[11px] font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 bg-primary text-primary-foreground hover:bg-primary/90 h-8 px-3"
                            @click="sendEmailChangeOtp()"
                            x-bind:disabled="emailLoading"
                        >
                            <span x-show="!emailLoading" class="flex items-center">
                                <x-lucide-send class="h-3.5 w-3.5 mr-1.5" />
                                Send Verification Code
                            </span>
                            <span x-show="emailLoading" class="flex items-center">
                                <x-lucide-loader-2 class="h-3.5 w-3.5 mr-1.5 animate-spin" />
                                Sending...
                            </span>
                        </button>
                    </div>

                    {{-- OTP Verification Step --}}
                    <div x-show="emailChangeStep === 'otp'" x-cloak class="space-y-3">
                        <div class="p-3 rounded-lg bg-blue-500/10 border border-blue-500/20">
                            <p class="text-[11px] text-blue-600 dark:text-blue-400">
                                <x-lucide-info class="h-3 w-3 inline mr-1" />
                                Verification code sent to <strong x-text="newEmail"></strong>
                            </p>
                        </div>
                        <div class="space-y-1">
                            <x-label class="text-[10px]">Enter 6-Digit Code</x-label>
                            <input 
                                type="text" 
                                x-model="emailOtp"
                                placeholder="000000"
                                maxlength="6"
                                class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-center text-lg font-mono tracking-widest ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                                @input="emailOtp = $event.target.value.replace(/\D/g, '').substring(0, 6)"
                            />
                        </div>
                        <div class="flex gap-2">
                            <button 
                                type="button"
                                class="inline-flex items-center justify-center whitespace-nowrap rounded-md text-[11px] font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 border border-input bg-background hover:bg-accent hover:text-accent-foreground h-8 px-3"
                                @click="emailChangeStep = null; emailOtp = ''"
                            >
                                <x-lucide-arrow-left class="h-3.5 w-3.5 mr-1" />
                                Back
                            </button>
                            <button 
                                type="button"
                                class="flex-1 inline-flex items-center justify-center whitespace-nowrap rounded-md text-[11px] font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 bg-primary text-primary-foreground hover:bg-primary/90 h-8 px-3"
                                @click="verifyEmailChange()"
                                x-bind:disabled="emailLoading || emailOtp.length < 6"
                            >
                                <span x-show="!emailLoading" class="flex items-center justify-center">
                                    <x-lucide-check class="h-3.5 w-3.5 mr-1.5" />
                                    Verify & Change Email
                                </span>
                                <span x-show="emailLoading" class="flex items-center justify-center">
                                    <x-lucide-loader-2 class="h-3.5 w-3.5 mr-1.5 animate-spin" />
                                    Verifying...
                                </span>
                            </button>
                        </div>
                        <div class="text-center">
                            <button 
                                type="button" 
                                class="text-[10px] text-primary hover:underline disabled:opacity-50"
                                @click="resendEmailOtp()"
                                x-bind:disabled="emailResendCooldown > 0"
                            >
                                <span x-show="emailResendCooldown <= 0">Resend Code</span>
                                <span x-show="emailResendCooldown > 0">Resend in <span x-text="emailResendCooldown"></span>s</span>
                            </button>
                        </div>
                    </div>

                    {{-- Success Step --}}
                    <div x-show="emailChangeStep === 'success'" x-cloak class="text-center py-4">
                        <div class="w-12 h-12 mx-auto mb-3 rounded-full bg-green-500/10 flex items-center justify-center">
                            <x-lucide-check-circle class="h-6 w-6 text-green-500" />
                        </div>
                        <h4 class="text-sm font-semibold text-foreground mb-1">Email Changed Successfully!</h4>
                        <p class="text-[11px] text-muted-foreground mb-3">Your email has been updated to <strong x-text="newEmail"></strong></p>
                        <button 
                            type="button" 
                            class="inline-flex items-center justify-center whitespace-nowrap rounded-md text-[11px] font-medium bg-primary text-primary-foreground hover:bg-primary/90 h-8 px-3"
                            @click="window.location.reload()"
                        >
                            Done
                        </button>
                    </div>

                    {{-- Error Display --}}
                    <div x-show="emailError" x-cloak class="mt-3 p-2 rounded-lg bg-red-500/10 border border-red-500/20">
                        <p class="text-[11px] text-red-600 dark:text-red-400" x-text="emailError"></p>
                    </div>
                </div>
            </x-card>

            {{-- Change Password Card --}}
            <x-card>
                <div class="p-3 border-b border-border">
                    <div class="flex items-center gap-2">
                        <div class="p-1.5 rounded-md bg-amber-500/10">
                            <x-lucide-key class="h-4 w-4 text-amber-500" />
                        </div>
                        <div>
                            <h5 class="text-sm font-semibold text-foreground">Change Password</h5>
                            <p class="text-[9px] text-muted-foreground">Update your account password</p>
                        </div>
                    </div>
                </div>

                <div class="p-3">
                    <form @submit.prevent="changePassword()">
                        <div class="space-y-3">
                            {{-- Current Password --}}
                            <div class="space-y-1">
                                <x-label class="text-[10px]">Current Password <span class="text-red-500">*</span></x-label>
                                <div class="relative">
                                    <input 
                                        x-model="currentPassword"
                                        x-bind:type="showCurrentPassword ? 'text' : 'password'"
                                        placeholder="Enter current password"
                                        class="flex h-8 w-full rounded-md border border-input bg-background px-3 py-2 text-[11px] pr-10 ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2" 
                                        required
                                    />
                                    <button 
                                        type="button" 
                                        class="absolute right-2 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground"
                                        @click="showCurrentPassword = !showCurrentPassword"
                                    >
                                        <x-lucide-eye x-show="!showCurrentPassword" class="h-3.5 w-3.5" />
                                        <x-lucide-eye-off x-show="showCurrentPassword" x-cloak class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </div>

                            {{-- New Password --}}
                            <div class="space-y-1">
                                <x-label class="text-[10px]">New Password <span class="text-red-500">*</span></x-label>
                                <div class="relative">
                                    <input 
                                        x-model="newPassword"
                                        x-bind:type="showNewPassword ? 'text' : 'password'"
                                        placeholder="Enter new password"
                                        class="flex h-8 w-full rounded-md border border-input bg-background px-3 py-2 text-[11px] pr-10 ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2" 
                                        required
                                    />
                                    <button 
                                        type="button" 
                                        class="absolute right-2 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground"
                                        @click="showNewPassword = !showNewPassword"
                                    >
                                        <x-lucide-eye x-show="!showNewPassword" class="h-3.5 w-3.5" />
                                        <x-lucide-eye-off x-show="showNewPassword" x-cloak class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                                
                                {{-- Password Strength --}}
                                <div x-show="newPassword.length > 0" x-cloak class="mt-2 space-y-1">
                                    <div class="flex gap-1">
                                        <template x-for="i in 4" :key="i">
                                            <div class="h-1 flex-1 rounded-full bg-muted overflow-hidden">
                                                <div 
                                                    class="h-full transition-all duration-300"
                                                    x-bind:class="{
                                                        'bg-red-500': passwordStrength.score >= i && passwordStrength.score === 1,
                                                        'bg-yellow-500': passwordStrength.score >= i && passwordStrength.score === 2,
                                                        'bg-blue-500': passwordStrength.score >= i && passwordStrength.score === 3,
                                                        'bg-green-500': passwordStrength.score >= i && passwordStrength.score === 4,
                                                    }"
                                                    x-bind:style="'width: ' + (passwordStrength.score >= i ? '100%' : '0%')"
                                                ></div>
                                            </div>
                                        </template>
                                    </div>
                                    <p class="text-[9px]" x-bind:class="{
                                        'text-red-500': passwordStrength.score === 1,
                                        'text-yellow-500': passwordStrength.score === 2,
                                        'text-blue-500': passwordStrength.score === 3,
                                        'text-green-500': passwordStrength.score === 4,
                                    }">
                                        Password strength: <span x-text="passwordStrength.label"></span>
                                    </p>
                                </div>
                            </div>

                            {{-- Confirm Password --}}
                            <div class="space-y-1">
                                <x-label class="text-[10px]">Confirm New Password <span class="text-red-500">*</span></x-label>
                                <div class="relative">
                                    <input 
                                        x-model="confirmPassword"
                                        x-bind:type="showConfirmPassword ? 'text' : 'password'"
                                        placeholder="Confirm new password"
                                        class="flex h-8 w-full rounded-md border border-input bg-background px-3 py-2 text-[11px] pr-10 ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2" 
                                        required
                                    />
                                    <button 
                                        type="button" 
                                        class="absolute right-2 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground"
                                        @click="showConfirmPassword = !showConfirmPassword"
                                    >
                                        <x-lucide-eye x-show="!showConfirmPassword" class="h-3.5 w-3.5" />
                                        <x-lucide-eye-off x-show="showConfirmPassword" x-cloak class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                                <div x-show="confirmPassword.length > 0" x-cloak>
                                    <p x-show="passwordsMatch" class="text-[9px] text-green-500 flex items-center gap-1">
                                        <x-lucide-check class="h-2.5 w-2.5" /> Passwords match
                                    </p>
                                    <p x-show="!passwordsMatch" class="text-[9px] text-red-500 flex items-center gap-1">
                                        <x-lucide-x class="h-2.5 w-2.5" /> Passwords do not match
                                    </p>
                                </div>
                            </div>

                            {{-- Password Requirements --}}
                            <div class="p-2 rounded-lg bg-muted/50 border border-border">
                                <p class="text-[9px] font-medium text-foreground mb-1.5">Password requirements:</p>
                                <ul class="space-y-0.5">
                                    <li class="text-[9px] flex items-center gap-1.5" x-bind:class="hasMinLength ? 'text-green-500' : 'text-muted-foreground'">
                                        <x-lucide-check x-show="hasMinLength" class="h-2.5 w-2.5" />
                                        <x-lucide-circle x-show="!hasMinLength" class="h-2.5 w-2.5" />
                                        At least 8 characters
                                    </li>
                                    <li class="text-[9px] flex items-center gap-1.5" x-bind:class="hasUppercase ? 'text-green-500' : 'text-muted-foreground'">
                                        <x-lucide-check x-show="hasUppercase" class="h-2.5 w-2.5" />
                                        <x-lucide-circle x-show="!hasUppercase" class="h-2.5 w-2.5" />
                                        One uppercase letter (A-Z)
                                    </li>
                                    <li class="text-[9px] flex items-center gap-1.5" x-bind:class="hasLowercase ? 'text-green-500' : 'text-muted-foreground'">
                                        <x-lucide-check x-show="hasLowercase" class="h-2.5 w-2.5" />
                                        <x-lucide-circle x-show="!hasLowercase" class="h-2.5 w-2.5" />
                                        One lowercase letter (a-z)
                                    </li>
                                    <li class="text-[9px] flex items-center gap-1.5" x-bind:class="hasNumber ? 'text-green-500' : 'text-muted-foreground'">
                                        <x-lucide-check x-show="hasNumber" class="h-2.5 w-2.5" />
                                        <x-lucide-circle x-show="!hasNumber" class="h-2.5 w-2.5" />
                                        One number (0-9)
                                    </li>
                                    <li class="text-[9px] flex items-center gap-1.5" x-bind:class="hasSpecial ? 'text-green-500' : 'text-muted-foreground'">
                                        <x-lucide-check x-show="hasSpecial" class="h-2.5 w-2.5" />
                                        <x-lucide-circle x-show="!hasSpecial" class="h-2.5 w-2.5" />
                                        One special character (@$!%*?&#)
                                    </li>
                                </ul>
                            </div>

                            {{-- Error Display --}}
                            <div x-show="passwordError" x-cloak class="p-2 rounded-lg bg-red-500/10 border border-red-500/20">
                                <p class="text-[11px] text-red-600 dark:text-red-400" x-text="passwordError"></p>
                            </div>

                            {{-- Success Display --}}
                            <div x-show="passwordSuccess" x-cloak class="p-2 rounded-lg bg-green-500/10 border border-green-500/20">
                                <p class="text-[11px] text-green-600 dark:text-green-400" x-text="passwordSuccess"></p>
                            </div>

                            <button 
                                type="submit"
                                class="inline-flex items-center justify-center whitespace-nowrap rounded-md text-[11px] font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 bg-primary text-primary-foreground hover:bg-primary/90 h-8 px-3"
                                x-bind:disabled="passwordLoading || !canSubmitPassword"
                            >
                                <span x-show="!passwordLoading" class="flex items-center">
                                    <x-lucide-lock class="h-3.5 w-3.5 mr-1.5" />
                                    Update Password
                                </span>
                                <span x-show="passwordLoading" class="flex items-center">
                                    <x-lucide-loader-2 class="h-3.5 w-3.5 mr-1.5 animate-spin" />
                                    Updating...
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </x-card>

            {{-- Security Info Card --}}
            <x-card>
                <div class="p-3 border-b border-border">
                    <div class="flex items-center gap-2">
                        <div class="p-1.5 rounded-md bg-purple-500/10">
                            <x-lucide-shield-check class="h-4 w-4 text-purple-500" />
                        </div>
                        <div>
                            <h5 class="text-sm font-semibold text-foreground">Security</h5>
                            <p class="text-[9px] text-muted-foreground">Account security information</p>
                        </div>
                    </div>
                </div>

                <div class="p-3 space-y-2">
                    {{-- Two Factor --}}
                    <div class="flex items-center justify-between p-3 rounded-lg bg-muted/50 border border-border">
                        <div class="flex items-center gap-3">
                            <div class="p-2 rounded-md bg-background border border-border">
                                <x-lucide-smartphone class="h-4 w-4 text-muted-foreground" />
                            </div>
                            <div>
                                <p class="text-[11px] font-medium text-foreground">Two-Factor Authentication</p>
                                <p class="text-[9px] text-muted-foreground">Add extra security to your account</p>
                            </div>
                        </div>
                        <span class="inline-flex items-center text-[9px] px-2 py-0.5 rounded bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400 font-medium">
                            Coming Soon
                        </span>
                    </div>

                    {{-- Account Status --}}
                    <div class="flex items-center justify-between p-3 rounded-lg bg-muted/50 border border-border">
                        <div class="flex items-center gap-3">
                            <div class="p-2 rounded-md bg-background border border-border">
                                <x-lucide-user-check class="h-4 w-4 text-muted-foreground" />
                            </div>
                            <div>
                                <p class="text-[11px] font-medium text-foreground">Account Status</p>
                                <p class="text-[9px] text-muted-foreground">Your account verification status</p>
                            </div>
                        </div>
                        @if($userDetail->email_verified_at)
                            <span class="inline-flex items-center text-[9px] px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800 font-medium">
                                <x-lucide-check-circle class="h-2.5 w-2.5 mr-1" />
                                Verified
                            </span>
                        @else
                            <span class="inline-flex items-center text-[9px] px-2 py-0.5 rounded bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400 border border-amber-200 dark:border-amber-800 font-medium">
                                <x-lucide-alert-circle class="h-2.5 w-2.5 mr-1" />
                                Unverified
                            </span>
                        @endif
                    </div>

                    {{-- Last Password Change --}}
                    <div class="flex items-center justify-between p-3 rounded-lg bg-muted/50 border border-border">
                        <div class="flex items-center gap-3">
                            <div class="p-2 rounded-md bg-background border border-border">
                                <x-lucide-clock class="h-4 w-4 text-muted-foreground" />
                            </div>
                            <div>
                                <p class="text-[11px] font-medium text-foreground">Last Password Change</p>
                                <p class="text-[9px] text-muted-foreground">When you last updated your password</p>
                            </div>
                        </div>
                        <span class="text-[10px] text-foreground font-medium">
                            {{ $userDetail->password_changed_at ? \Carbon\Carbon::parse($userDetail->password_changed_at)->diffForHumans() : 'Never' }}
                        </span>
                    </div>
                </div>
            </x-card>

            {{-- Danger Zone --}}
            <x-card class="border-red-200 dark:border-red-900">
                <div class="p-3 border-b border-red-200 dark:border-red-900 bg-red-50/50 dark:bg-red-900/10">
                    <div class="flex items-center gap-2">
                        <div class="p-1.5 rounded-md bg-red-500/10">
                            <x-lucide-alert-triangle class="h-4 w-4 text-red-500" />
                        </div>
                        <div>
                            <h5 class="text-sm font-semibold text-red-700 dark:text-red-400">Danger Zone</h5>
                            <p class="text-[9px] text-red-600/70 dark:text-red-400/70">Irreversible account actions</p>
                        </div>
                    </div>
                </div>

                <div class="p-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-[11px] font-medium text-foreground">Delete Account</p>
                            <p class="text-[9px] text-muted-foreground">Permanently delete your account and all data</p>
                        </div>
                        <button 
                            type="button" 
                            class="inline-flex items-center gap-1.5 h-7 px-3 text-[10px] font-medium rounded-md border border-red-300 dark:border-red-800 text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors"
                            onclick="alert('Please contact support to delete your account')"
                        >
                            <x-lucide-trash-2 class="h-3 w-3" />
                            Delete Account
                        </button>
                    </div>
                </div>
            </x-card>
        </div>
    </div>
</div>

@push('scripts')
<script>
function accountSettings() {
    return {
        // Email Change
        newEmail: '',
        emailChangePassword: '',
        emailOtp: '',
        emailChangeStep: null,
        emailLoading: false,
        emailError: '',
        emailResendCooldown: 0,
        
        // Password Change
        currentPassword: '',
        newPassword: '',
        confirmPassword: '',
        showCurrentPassword: false,
        showNewPassword: false,
        showConfirmPassword: false,
        passwordLoading: false,
        passwordError: '',
        passwordSuccess: '',
        
        // Computed properties
        get passwordStrength() {
            const p = this.newPassword;
            if (!p) return { score: 0, label: '' };
            let score = 0;
            if (p.length >= 8) score++;
            if (p.length >= 12) score++;
            if (/[a-z]/.test(p)) score++;
            if (/[A-Z]/.test(p)) score++;
            if (/[0-9]/.test(p)) score++;
            if (/[^a-zA-Z0-9]/.test(p)) score++;
            if (score <= 2) return { score: 1, label: 'Weak' };
            if (score <= 4) return { score: 2, label: 'Fair' };
            if (score <= 5) return { score: 3, label: 'Good' };
            return { score: 4, label: 'Strong' };
        },
        
        get passwordsMatch() {
            return this.newPassword && this.confirmPassword && this.newPassword === this.confirmPassword;
        },
        
        get hasMinLength() { return this.newPassword.length >= 8; },
        get hasUppercase() { return /[A-Z]/.test(this.newPassword); },
        get hasLowercase() { return /[a-z]/.test(this.newPassword); },
        get hasNumber() { return /[0-9]/.test(this.newPassword); },
        get hasSpecial() { return /[^a-zA-Z0-9]/.test(this.newPassword); },
        
        get canSubmitPassword() {
            return this.currentPassword && 
                   this.passwordsMatch && 
                   this.hasMinLength && 
                   this.hasUppercase && 
                   this.hasLowercase && 
                   this.hasNumber && 
                   this.hasSpecial;
        },
        
        // Email Change Methods
        async sendEmailChangeOtp() {
            if (!this.newEmail || !this.emailChangePassword) {
                this.emailError = 'Please enter new email and current password';
                return;
            }
            
            if (this.newEmail === '{{ $userDetail->email }}') {
                this.emailError = 'New email must be different from current email';
                return;
            }
            
            this.emailLoading = true;
            this.emailError = '';
            
            try {
                const response = await fetch('{{ route("account.email.send-otp") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        new_email: this.newEmail,
                        password: this.emailChangePassword
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    this.emailChangeStep = 'otp';
                    this.startEmailResendCooldown();
                } else {
                    this.emailError = data.message || 'Failed to send verification code';
                }
            } catch (error) {
                this.emailError = 'An error occurred. Please try again.';
            } finally {
                this.emailLoading = false;
            }
        },
        
        async verifyEmailChange() {
            if (this.emailOtp.length < 6) return;
            
            this.emailLoading = true;
            this.emailError = '';
            
            try {
                const response = await fetch('{{ route("account.email.verify-otp") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        new_email: this.newEmail,
                        otp: this.emailOtp
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    this.emailChangeStep = 'success';
                } else {
                    this.emailError = data.message || 'Invalid verification code';
                }
            } catch (error) {
                this.emailError = 'An error occurred. Please try again.';
            } finally {
                this.emailLoading = false;
            }
        },
        
        async resendEmailOtp() {
            if (this.emailResendCooldown > 0) return;
            
            this.emailLoading = true;
            
            try {
                const response = await fetch('{{ route("account.email.resend-otp") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        new_email: this.newEmail
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    this.startEmailResendCooldown();
                } else {
                    this.emailError = data.message || 'Failed to resend code';
                }
            } catch (error) {
                this.emailError = 'An error occurred';
            } finally {
                this.emailLoading = false;
            }
        },
        
        startEmailResendCooldown() {
            this.emailResendCooldown = 60;
            const interval = setInterval(() => {
                this.emailResendCooldown--;
                if (this.emailResendCooldown <= 0) {
                    clearInterval(interval);
                }
            }, 1000);
        },
        
        // Password Change Method
        async changePassword() {
            if (!this.canSubmitPassword) return;
            
            this.passwordLoading = true;
            this.passwordError = '';
            this.passwordSuccess = '';
            
            try {
                const response = await fetch('{{ route("account.password.change") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        current_password: this.currentPassword,
                        password: this.newPassword,
                        password_confirmation: this.confirmPassword
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    this.passwordSuccess = data.message || 'Password changed successfully!';
                    this.currentPassword = '';
                    this.newPassword = '';
                    this.confirmPassword = '';
                } else {
                    this.passwordError = data.message || 'Failed to change password';
                }
            } catch (error) {
                this.passwordError = 'An error occurred. Please try again.';
            } finally {
                this.passwordLoading = false;
            }
        }
    }
}
</script>
@endpush
@endsection