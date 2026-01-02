<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('captive_portal_branding', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('created_by');
            
            // General
            $table->string('portal_title')->nullable();
            $table->string('portal_subtitle')->nullable();
            $table->string('logo_url')->nullable();
            $table->string('favicon_url')->nullable();
            
            // Colors
            $table->string('primary_color')->default('#f97316');
            $table->string('secondary_color')->default('#ea580c');
            $table->string('background_color')->default('#f8fafc');
            $table->string('card_background')->default('rgba(255,255,255,0.7)');
            $table->string('text_color')->default('#1e293b');
            $table->string('text_muted_color')->default('#64748b');
            
            // Background
            $table->enum('background_type', ['solid', 'gradient', 'image', 'pattern'])->default('pattern');
            $table->string('background_image_url')->nullable();
            $table->string('gradient_start')->default('#ffffff');
            $table->string('gradient_end')->default('#f8fafc');
            $table->string('gradient_direction')->default('180deg');
            $table->boolean('show_animated_nodes')->default(true);
            $table->string('node_color')->default('rgba(249,115,22,0.5)');
            
            // Header Section
            $table->boolean('show_logo')->default(true);
            $table->boolean('show_title')->default(true);
            $table->boolean('show_steps')->default(true);
            $table->boolean('show_support_button')->default(true);
            $table->string('support_button_text')->default('Support');
            $table->string('support_phone')->nullable();
            
            // Package Section
            $table->string('packages_title')->default('Internet Packages');
            $table->integer('packages_per_row')->default(3);
            $table->boolean('show_package_type_badge')->default(true);
            $table->boolean('show_package_validity')->default(true);
            $table->string('currency_symbol')->default('KES');
            $table->string('currency_position')->default('after'); // before or after
            
            // Voucher Section
            $table->boolean('show_voucher_section')->default(true);
            $table->string('voucher_button_text')->default('Redeem Voucher Code');
            $table->string('voucher_divider_text')->default('or use voucher');
            
            // Login Section
            $table->boolean('show_login_section')->default(true);
            $table->string('login_title')->default('Account Login');
            $table->string('login_button_text')->default('Connect Now');
            $table->string('username_placeholder')->default('Enter username');
            $table->string('password_placeholder')->default('Enter password');
            
            // Footer
            $table->boolean('show_footer')->default(true);
            $table->string('footer_text')->nullable();
            $table->boolean('show_copyright')->default(true);
            
            // Buttons & Cards Style
            $table->string('button_style')->default('gradient'); // solid, gradient, outline
            $table->string('card_border_radius')->default('20px');
            $table->string('button_border_radius')->default('12px');
            $table->boolean('show_card_shadow')->default(true);
            $table->boolean('glass_effect')->default(true);
            
            // Custom CSS
            $table->text('custom_css')->nullable();
            
            // Custom JavaScript
            $table->text('custom_js')->nullable();
            
            // Social Links
            $table->string('facebook_url')->nullable();
            $table->string('twitter_url')->nullable();
            $table->string('instagram_url')->nullable();
            $table->string('whatsapp_number')->nullable();
            
            // Terms & Privacy
            $table->boolean('show_terms_link')->default(false);
            $table->string('terms_url')->nullable();
            $table->boolean('show_privacy_link')->default(false);
            $table->string('privacy_url')->nullable();
            
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            $table->index('created_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('captive_portal_branding');
    }
};