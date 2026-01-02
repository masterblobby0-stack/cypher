<?php
// app/Http/Controllers/NotificationSettingsController.php

namespace App\Http\Controllers;

use App\Models\NotificationSetting;
use App\Models\SmsAlert;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Devrabiul\ToastMagic\Facades\ToastMagic;

class NotificationSettingsController extends Controller
{
    public function index()
    {
        if (!Auth::user()->can('manage company settings')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $createdBy = Auth::user()->creatorId();
        
        // Get all notification types with their settings
        $notificationTypes = NotificationSetting::$notificationTypes;
        $settings = [];
        
        foreach ($notificationTypes as $type => $config) {
            $setting = NotificationSetting::where('created_by', $createdBy)
                ->where('notification_type', $type)
                ->first();
            
            $template = SmsAlert::where('created_by', $createdBy)
                ->where('type', $type)
                ->first();
            
            $settings[$type] = [
                'config' => $config,
                'setting' => $setting ?? (object) [
                    'is_enabled' => $config['default_enabled'] ?? true,
                    'sms_enabled' => true,
                    'whatsapp_enabled' => true,
                    'email_enabled' => false,
                    'service_filter' => 'all',
                ],
                'template' => $template,
            ];
        }

        // Group by category
        $groupedSettings = collect($settings)->groupBy(function ($item) {
            return $item['config']['category'] ?? 'other';
        });

        return view('settings.notifications', compact('groupedSettings', 'settings'));
    }

    public function update(Request $request)
    {
        if (!Auth::user()->can('manage company settings')) {
            return response()->json(['success' => false, 'message' => 'Permission denied.']);
        }

        $createdBy = Auth::user()->creatorId();
        
        $validated = $request->validate([
            'notification_type' => 'required|string',
            'is_enabled' => 'boolean',
            'sms_enabled' => 'boolean',
            'whatsapp_enabled' => 'boolean',
            'email_enabled' => 'boolean',
            'service_filter' => 'in:all,pppoe,hotspot',
        ]);

        $setting = NotificationSetting::updateOrCreate(
            [
                'created_by' => $createdBy,
                'notification_type' => $validated['notification_type'],
            ],
            [
                'is_enabled' => $validated['is_enabled'] ?? true,
                'sms_enabled' => $validated['sms_enabled'] ?? true,
                'whatsapp_enabled' => $validated['whatsapp_enabled'] ?? true,
                'email_enabled' => $validated['email_enabled'] ?? false,
                'service_filter' => $validated['service_filter'] ?? 'all',
            ]
        );

        // Clear cache
        Cache::forget("notification_settings_{$createdBy}_{$validated['notification_type']}");

        return response()->json([
            'success' => true,
            'message' => 'Settings updated successfully',
        ]);
    }

    public function bulkUpdate(Request $request)
    {
        if (!Auth::user()->can('manage company settings')) {
            return response()->json(['success' => false, 'message' => 'Permission denied.']);
        }

        $createdBy = Auth::user()->creatorId();
        $settings = $request->input('settings', []);

        foreach ($settings as $type => $data) {
            NotificationSetting::updateOrCreate(
                [
                    'created_by' => $createdBy,
                    'notification_type' => $type,
                ],
                [
                    'is_enabled' => $data['is_enabled'] ?? true,
                    'sms_enabled' => $data['sms_enabled'] ?? true,
                    'whatsapp_enabled' => $data['whatsapp_enabled'] ?? true,
                    'email_enabled' => $data['email_enabled'] ?? false,
                    'service_filter' => $data['service_filter'] ?? 'all',
                ]
            );

            Cache::forget("notification_settings_{$createdBy}_{$type}");
        }

        ToastMagic::success('Notification settings updated successfully.');
        return redirect()->back();
    }

    public function toggleAll(Request $request)
    {
        if (!Auth::user()->can('manage company settings')) {
            return response()->json(['success' => false, 'message' => 'Permission denied.']);
        }

        $createdBy = Auth::user()->creatorId();
        $channel = $request->input('channel'); // 'sms', 'whatsapp', 'email', or 'all'
        $enabled = $request->boolean('enabled');

        $query = NotificationSetting::where('created_by', $createdBy);

        if ($channel === 'all') {
            $query->update([
                'is_enabled' => $enabled,
            ]);
        } else {
            $query->update([
                "{$channel}_enabled" => $enabled,
            ]);
        }

        // Clear all caches for this user
        foreach (NotificationSetting::$notificationTypes as $type => $config) {
            Cache::forget("notification_settings_{$createdBy}_{$type}");
        }

        return response()->json([
            'success' => true,
            'message' => 'Settings updated successfully',
        ]);
    }
}