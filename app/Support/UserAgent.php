<?php

namespace App\Support;

/**
 * Small, dependency-free user-agent reader: good enough to label a device
 * ("Chrome on Windows", "Safari on iPhone") for the sessions list.
 */
final class UserAgent
{
    public function __construct(private readonly string $ua) {}

    public static function parse(?string $ua): self
    {
        return new self((string) $ua);
    }

    public function browser(): string
    {
        return match (true) {
            $this->has('Edg/') => 'Edge',
            $this->has('OPR/'), $this->has('Opera') => 'Opera',
            $this->has('SamsungBrowser') => 'Samsung Internet',
            $this->has('Firefox/'), $this->has('FxiOS') => 'Firefox',
            $this->has('CriOS'), $this->has('Chrome/') => 'Chrome',
            $this->has('Safari/') => 'Safari',
            $this->ua === '' => 'Unknown browser',
            default => 'Browser',
        };
    }

    public function platform(): string
    {
        return match (true) {
            $this->has('iPhone') => 'iPhone',
            $this->has('iPad') => 'iPad',
            $this->has('Android') => 'Android',
            $this->has('Windows') => 'Windows',
            $this->has('Mac OS X'), $this->has('Macintosh') => 'macOS',
            $this->has('CrOS') => 'ChromeOS',
            $this->has('Linux') => 'Linux',
            default => 'Unknown OS',
        };
    }

    public function isMobile(): bool
    {
        return $this->has('Mobile') || $this->has('iPhone') || $this->has('Android');
    }

    /** remixicon class for the device type */
    public function icon(): string
    {
        return match (true) {
            $this->has('iPad') => 'ri-tablet-line',
            $this->isMobile() => 'ri-smartphone-line',
            default => 'ri-computer-line',
        };
    }

    public function label(): string
    {
        return $this->browser().' on '.$this->platform();
    }

    private function has(string $needle): bool
    {
        return str_contains($this->ua, $needle);
    }
}
