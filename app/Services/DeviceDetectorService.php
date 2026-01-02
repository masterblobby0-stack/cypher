<?php
// app/Services/DeviceDetectorService.php

namespace App\Services;

use Jenssegers\Agent\Agent;
use Illuminate\Http\Request;

class DeviceDetectorService
{
    protected Agent $agent;

    public function __construct()
    {
        $this->agent = new Agent();
    }

    /**
     * Parse device info from request
     */
    public function parse(Request $request): array
    {
        $this->agent->setUserAgent($request->userAgent());
        
        return [
            'device_type' => $this->getDeviceType(),
            'device_name' => $this->getDeviceName(),
            'browser' => $this->agent->browser() ?: null,
            'browser_version' => $this->agent->version($this->agent->browser()) ?: null,
            'platform' => $this->agent->platform() ?: null,
            'platform_version' => $this->agent->version($this->agent->platform()) ?: null,
        ];
    }

    /**
     * Get device type
     */
    protected function getDeviceType(): string
    {
        if ($this->agent->isTablet()) {
            return 'tablet';
        }
        
        if ($this->agent->isMobile()) {
            return 'mobile';
        }
        
        return 'desktop';
    }

    /**
     * Get device name
     */
    protected function getDeviceName(): ?string
    {
        $device = $this->agent->device();
        
        if ($device && $device !== 'WebKit') {
            return $device;
        }
        
        // Try to get from platform
        $platform = $this->agent->platform();
        
        return match(true) {
            str_contains($platform ?? '', 'iPhone') => 'iPhone',
            str_contains($platform ?? '', 'iPad') => 'iPad',
            str_contains($platform ?? '', 'Android') => 'Android Device',
            str_contains($platform ?? '', 'Windows') => 'Windows PC',
            str_contains($platform ?? '', 'Mac') => 'Mac',
            str_contains($platform ?? '', 'Linux') => 'Linux PC',
            default => null,
        };
    }

    /**
     * Get simple device description
     */
    public function getDescription(Request $request): string
    {
        $info = $this->parse($request);
        
        $parts = array_filter([
            $info['device_name'] ?? $info['platform'],
            $info['browser'],
        ]);
        
        return implode(' - ', $parts) ?: 'Unknown Device';
    }
}