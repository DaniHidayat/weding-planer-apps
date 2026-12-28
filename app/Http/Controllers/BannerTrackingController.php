<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use Illuminate\Http\Response;

class BannerTrackingController extends Controller
{
    public function impression(string $banner): Response
    {
        Banner::query()
            ->whereKey($banner)
            ->where('is_ad', true)
            ->increment('impressions');

        return response()->noContent();
    }

    public function click(string $banner): Response
    {
        Banner::query()
            ->whereKey($banner)
            ->where('is_ad', true)
            ->increment('clicks');

        return response()->noContent();
    }
}
