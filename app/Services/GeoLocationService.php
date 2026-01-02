<?php
// app/Services/GeoLocationService.php

namespace App\Services;

use Stevebauman\Location\Facades\Location;

class GeoLocationService
{
    /**
     * Get location from IP address
     */
    public function lookup(string $ip): array
    {
        // Don't lookup local IPs
        if ($this->isLocalIp($ip)) {
            return [
                'country' => null,
                'city' => null,
                'latitude' => null,
                'longitude' => null,
            ];
        }

        try {
            $position = Location::get($ip);
            
            if ($position) {
                return [
                    'country' => $position->countryName,
                    'city' => $position->cityName,
                    'latitude' => $position->latitude,
                    'longitude' => $position->longitude,
                ];
            }
        } catch (\Exception $e) {
            \Log::warning("GeoIP lookup failed for {$ip}: " . $e->getMessage());
        }

        return [
            'country' => null,
            'city' => null,
            'latitude' => null,
            'longitude' => null,
        ];
    }

    /**
     * Check if IP is local/private
     */
    protected function isLocalIp(string $ip): bool
    {
        return in_array($ip, ['127.0.0.1', '::1']) ||
               filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
    }
}