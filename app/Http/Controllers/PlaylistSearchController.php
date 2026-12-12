<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PlaylistSearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ]);
        $query = trim($validated['q']);

        if (mb_strlen($query) < 2) {
            return response()->json(['message' => 'Masukkan minimal 2 karakter untuk mencari lagu.'], 422);
        }

        $apiKey = config('services.youtube.api_key');
        if (! is_string($apiKey) || trim($apiKey) === '') {
            return response()->json([
                'message' => 'Pencarian YouTube belum dikonfigurasi. Tambahkan YOUTUBE_API_KEY di file apps/.env.',
            ], 503);
        }

        try {
            $response = Http::acceptJson()
                ->connectTimeout(3)
                ->timeout(8)
                ->get('https://www.googleapis.com/youtube/v3/search', [
                    'key' => $apiKey,
                    'part' => 'snippet',
                    'q' => $query,
                    'type' => 'video',
                    'videoCategoryId' => '10', // YouTube "Music" category.
                    'maxResults' => 8,
                ]);
        } catch (ConnectionException $exception) {
            Log::warning('YouTube song search could not connect.', [
                'exception_class' => $exception::class,
            ]);

            return response()->json([
                'message' => 'Tidak dapat terhubung ke YouTube. Periksa koneksi lalu coba lagi.',
            ], 503);
        }

        if (! $response->successful()) {
            Log::warning('YouTube song search returned an unsuccessful response.', [
                'status' => $response->status(),
            ]);

            return response()->json([
                'message' => 'Pencarian YouTube gagal. Periksa API key dan kuota, lalu coba lagi.',
            ], 502);
        }

        $items = $response->json('items');
        if (! is_array($items)) {
            Log::warning('YouTube song search returned an invalid response shape.');

            return response()->json([
                'message' => 'Respons pencarian YouTube tidak valid. Coba lagi nanti.',
            ], 502);
        }

        $results = [];
        foreach ($items as $item) {
            $videoId = data_get($item, 'id.videoId');
            $title = data_get($item, 'snippet.title');
            $artist = data_get($item, 'snippet.channelTitle');

            if (
                ! is_string($videoId)
                || preg_match('/^[A-Za-z0-9_-]{11}$/', $videoId) !== 1
                || ! is_string($title)
                || trim($title) === ''
                || ! is_string($artist)
                || trim($artist) === ''
            ) {
                continue;
            }

            $results[] = [
                'title' => $title,
                'artist' => $artist,
                'url' => 'https://www.youtube.com/watch?v='.$videoId,
                'thumbnail' => 'https://img.youtube.com/vi/'.$videoId.'/mqdefault.jpg',
            ];
        }

        return response()->json(['data' => $results]);
    }
}
