<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CaptivePortalBranding extends Model
{
    use HasFactory;

    protected $table = 'captive_portal_branding';

    protected $fillable = [
        'created_by',
        'portal_title',
        'portal_subtitle',
        'logo_url',
        'favicon_url',
        'primary_color',
        'secondary_color',
        'background_color',
        'card_background',
        'text_color',
        'text_muted_color',
        'background_type',
        'background_image_url',
        'gradient_start',
        'gradient_end',
        'gradient_direction',
        'show_animated_nodes',
        'node_color',
        'show_logo',
        'show_title',
        'show_steps',
        'show_support_button',
        'support_button_text',
        'support_phone',
        'packages_title',
        'packages_per_row',
        'show_package_type_badge',
        'show_package_validity',
        'currency_symbol',
        'currency_position',
        'show_voucher_section',
        'voucher_button_text',
        'voucher_divider_text',
        'show_login_section',
        'login_title',
        'login_button_text',
        'username_placeholder',
        'password_placeholder',
        'show_footer',
        'footer_text',
        'show_copyright',
        'button_style',
        'card_border_radius',
        'button_border_radius',
        'show_card_shadow',
        'glass_effect',
        'custom_css',
        'custom_js',
        'facebook_url',
        'twitter_url',
        'instagram_url',
        'whatsapp_number',
        'show_terms_link',
        'terms_url',
        'show_privacy_link',
        'privacy_url',
        'is_active',
    ];

    protected $casts = [
        'show_animated_nodes' => 'boolean',
        'show_logo' => 'boolean',
        'show_title' => 'boolean',
        'show_steps' => 'boolean',
        'show_support_button' => 'boolean',
        'show_package_type_badge' => 'boolean',
        'show_package_validity' => 'boolean',
        'show_voucher_section' => 'boolean',
        'show_login_section' => 'boolean',
        'show_footer' => 'boolean',
        'show_copyright' => 'boolean',
        'show_card_shadow' => 'boolean',
        'glass_effect' => 'boolean',
        'show_terms_link' => 'boolean',
        'show_privacy_link' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function getForUser($userId)
    {
        return self::where('created_by', $userId)->where('is_active', true)->first() 
            ?? self::getDefaults($userId);
    }

   // app/Models/CaptivePortalBranding.php

public static function getDefaults($createdBy = null)
{
    $branding = new self();
    $branding->created_by = $createdBy;
    $branding->is_active = true;
    $branding->portal_title = 'WIFI';
    $branding->portal_subtitle = 'HOTSPOT';
    $branding->primary_color = '#f97316';
    $branding->secondary_color = '#ea580c';
    $branding->background_color = '#f8fafc';
    $branding->text_color = '#1e293b';
    $branding->background_type = 'solid';
    $branding->gradient_start = '#ffffff';
    $branding->gradient_end = '#f8fafc';
    $branding->gradient_direction = '180deg';
    $branding->currency_symbol = 'KES';
    $branding->currency_position = 'after';
    $branding->packages_per_row = 3;
    $branding->packages_title = 'Internet Packages';
    $branding->login_title = 'Account Login';
    $branding->login_button_text = 'Connect Now';
    $branding->voucher_button_text = 'Redeem Voucher';
    $branding->voucher_divider_text = 'or use voucher';
    $branding->username_placeholder = 'Username';
    $branding->password_placeholder = 'Password';
    $branding->button_style = 'gradient';
    $branding->card_border_radius = '16px';
    $branding->button_border_radius = '8px';
    $branding->show_animated_nodes = true;
    $branding->show_logo = true;
    $branding->show_title = true;
    $branding->show_steps = true;
    $branding->show_support_button = true;
    $branding->show_package_type_badge = true;
    $branding->show_package_validity = true;
    $branding->show_voucher_section = true;
    $branding->show_login_section = true;
    $branding->show_footer = true;
    $branding->show_copyright = true;
    $branding->glass_effect = true;
    
    return $branding;
}

}
