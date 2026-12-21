<?php

namespace Tests\Unit;

use App\Support\Device;
use PHPUnit\Framework\TestCase;

class DeviceTest extends TestCase
{
    public function test_it_returns_unknown_fields_for_an_empty_user_agent(): void
    {
        $this->assertSame(
            ['type' => null, 'os' => null, 'browser' => null, 'brand' => null],
            Device::parse(null),
        );
        $this->assertSame(
            ['type' => null, 'os' => null, 'browser' => null, 'brand' => null],
            Device::parse('   '),
        );
    }

    public function test_it_detects_android_phone_with_chrome(): void
    {
        $ua = 'Mozilla/5.0 (Linux; Android 14; SM-S918B) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36';

        $this->assertSame(
            ['type' => 'mobile', 'os' => 'android', 'browser' => 'chrome', 'brand' => 'samsung'],
            Device::parse($ua),
        );
    }

    public function test_it_detects_iphone_safari_and_ipad_tablet(): void
    {
        $iphone = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1';
        $ipad = 'Mozilla/5.0 (iPad; CPU OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1';

        $this->assertSame(
            ['type' => 'mobile', 'os' => 'ios', 'browser' => 'safari', 'brand' => 'apple'],
            Device::parse($iphone),
        );
        $this->assertSame(
            ['type' => 'tablet', 'os' => 'ios', 'browser' => 'safari', 'brand' => 'apple'],
            Device::parse($ipad),
        );
    }

    public function test_it_detects_windows_desktop_with_edge(): void
    {
        $ua = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Edg/131.0.0.0';

        $this->assertSame(
            ['type' => 'desktop', 'os' => 'windows', 'browser' => 'edge', 'brand' => null],
            Device::parse($ua),
        );
    }

    public function test_it_detects_in_app_browser_and_android_brand(): void
    {
        $ua = 'Mozilla/5.0 (Linux; Android 14; Redmi Note 13 Build/UKQ1.230917.001; wv) AppleWebKit/537.36 (KHTML, like Gecko) Version/4.0 Chrome/130.0.0.0 Mobile Safari/537.36 Instagram 360.0.0.0.85';

        $this->assertSame(
            ['type' => 'mobile', 'os' => 'android', 'browser' => 'instagram', 'brand' => 'xiaomi'],
            Device::parse($ua),
        );
    }

    public function test_it_marks_crawlers_as_bots(): void
    {
        $ua = 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)';

        $this->assertSame(
            ['type' => 'bot', 'os' => null, 'browser' => null, 'brand' => null],
            Device::parse($ua),
        );
    }
}
