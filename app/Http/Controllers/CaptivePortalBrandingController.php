<?php

namespace App\Http\Controllers;

use App\Models\CaptivePortalBranding;
use App\Models\Package;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Devrabiul\ToastMagic\Facades\ToastMagic;

class CaptivePortalBrandingController extends Controller
{
    public function index()
    {
        $branding = CaptivePortalBranding::where('created_by', Auth::user()->creatorId())->first()
            ?? CaptivePortalBranding::getDefaults(Auth::user()->creatorId());
        
        // Get sample packages for preview
        $samplePackages = Package::where('created_by', Auth::user()->creatorId())
            ->where('type', 'Hotspot')
            ->take(6)
            ->get();
        
        if ($samplePackages->isEmpty()) {
            $samplePackages = collect([
                (object)['id' => 1, 'name_plan' => '1 Hour', 'price' => 20, 'validity' => 1, 'validity_unit' => 'Hours', 'typebp' => 'Unlimited'],
                (object)['id' => 2, 'name_plan' => 'Daily', 'price' => 50, 'validity' => 24, 'validity_unit' => 'Hours', 'typebp' => 'Unlimited'],
                (object)['id' => 3, 'name_plan' => 'Weekly', 'price' => 300, 'validity' => 7, 'validity_unit' => 'Days', 'typebp' => 'Unlimited'],
            ]);
        }

        return view('captive-branding.index', compact('branding', 'samplePackages'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'primary_color' => 'nullable|string|max:20',
            'logo' => 'nullable|image|mimes:png,jpg,jpeg,svg,webp|max:2048',
            'background_image' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:5120',
            'favicon' => 'nullable|image|mimes:png,ico|max:512',
        ]);

        $userId = Auth::user()->creatorId();
        $branding = CaptivePortalBranding::where('created_by', $userId)->first();

        if (!$branding) {
            $branding = new CaptivePortalBranding();
            $branding->created_by = $userId;
        }

        // Handle file uploads
        if ($request->hasFile('logo')) {
            if ($branding->logo_url) {
                Storage::disk('public')->delete(str_replace('/storage/', '', $branding->logo_url));
            }
            $path = $request->file('logo')->store('captive-branding/logos', 'public');
            $branding->logo_url = Storage::url($path);
        }

        if ($request->hasFile('background_image')) {
            if ($branding->background_image_url) {
                Storage::disk('public')->delete(str_replace('/storage/', '', $branding->background_image_url));
            }
            $path = $request->file('background_image')->store('captive-branding/backgrounds', 'public');
            $branding->background_image_url = Storage::url($path);
        }

        if ($request->hasFile('favicon')) {
            if ($branding->favicon_url) {
                Storage::disk('public')->delete(str_replace('/storage/', '', $branding->favicon_url));
            }
            $path = $request->file('favicon')->store('captive-branding/favicons', 'public');
            $branding->favicon_url = Storage::url($path);
        }

        // Update all other fields
        $fields = [
            'portal_title', 'portal_subtitle', 'primary_color', 'secondary_color',
            'background_color', 'card_background', 'text_color', 'text_muted_color',
            'background_type', 'gradient_start', 'gradient_end', 'gradient_direction',
            'node_color', 'support_button_text', 'support_phone', 'packages_title',
            'packages_per_row', 'currency_symbol', 'currency_position', 'voucher_button_text',
            'voucher_divider_text', 'login_title', 'login_button_text', 'username_placeholder',
            'password_placeholder', 'footer_text', 'button_style', 'card_border_radius',
            'button_border_radius', 'custom_css', 'custom_js', 'facebook_url', 'twitter_url',
            'instagram_url', 'whatsapp_number', 'terms_url', 'privacy_url'
        ];

        foreach ($fields as $field) {
            if ($request->has($field)) {
                $branding->$field = $request->$field;
            }
        }

        // Handle boolean fields
        $booleanFields = [
            'show_animated_nodes', 'show_logo', 'show_title', 'show_steps',
            'show_support_button', 'show_package_type_badge', 'show_package_validity',
            'show_voucher_section', 'show_login_section', 'show_footer', 'show_copyright',
            'show_card_shadow', 'glass_effect', 'show_terms_link', 'show_privacy_link', 'is_active'
        ];

        foreach ($booleanFields as $field) {
            $branding->$field = $request->has($field);
        }

        $branding->save();

        ToastMagic::success('Branding settings saved successfully!');
        return redirect()->back();
    }

    public function preview(Request $request)
    {
        // Return branding data for AJAX preview
        $branding = $request->all();
        return response()->json(['success' => true, 'branding' => $branding]);
    }

    public function reset()
    {
        $userId = Auth::user()->creatorId();
        $branding = CaptivePortalBranding::where('created_by', $userId)->first();
        
        if ($branding) {
            // Delete uploaded files
            if ($branding->logo_url) {
                Storage::disk('public')->delete(str_replace('/storage/', '', $branding->logo_url));
            }
            if ($branding->background_image_url) {
                Storage::disk('public')->delete(str_replace('/storage/', '', $branding->background_image_url));
            }
            if ($branding->favicon_url) {
                Storage::disk('public')->delete(str_replace('/storage/', '', $branding->favicon_url));
            }
            
            $branding->delete();
        }

        ToastMagic::success('Branding reset to defaults!');
        return redirect()->back();
    }

    public function removeLogo()
    {
        $userId = Auth::user()->creatorId();
        $branding = CaptivePortalBranding::where('created_by', $userId)->first();
        
        if ($branding && $branding->logo_url) {
            Storage::disk('public')->delete(str_replace('/storage/', '', $branding->logo_url));
            $branding->logo_url = null;
            $branding->save();
        }

        return response()->json(['success' => true]);
    }



    public function removeBackground()
    {
        $userId = Auth::user()->creatorId();
        $branding = CaptivePortalBranding::where('created_by', $userId)->first();
        
        if ($branding && $branding->background_image_url) {
            Storage::disk('public')->delete(str_replace('/storage/', '', $branding->background_image_url));
            $branding->background_image_url = null;
            $branding->save();
        }

        return response()->json(['success' => true]);
    }
}
