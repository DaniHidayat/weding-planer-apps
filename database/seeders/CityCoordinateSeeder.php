<?php

namespace Database\Seeders;

use App\Models\City;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use UnexpectedValueException;

class CityCoordinateSeeder extends Seeder
{
    public function run(): void
    {
        $source = database_path('seeders/data/kota_indonesia_koordinat.json');
        $records = json_decode(File::get($source), true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($records)) {
            throw new UnexpectedValueException('Data koordinat kota harus berupa daftar JSON.');
        }

        $validatedRecords = [];
        $seenNames = [];
        foreach ($records as $record) {
            if (! is_array($record)
                || ! is_string($record['kota'] ?? null)
                || ! is_numeric($record['latitude'] ?? null)
                || ! is_numeric($record['longitude'] ?? null)) {
                throw new UnexpectedValueException('Salah satu data kota memiliki nama atau koordinat yang tidak valid.');
            }

            $name = trim($record['kota']);
            $latitude = (float) $record['latitude'];
            $longitude = (float) $record['longitude'];
            $normalizedName = mb_strtolower($name);

            if ($name === ''
                || isset($seenNames[$normalizedName])
                || $latitude < -90
                || $latitude > 90
                || $longitude < -180
                || $longitude > 180) {
                throw new UnexpectedValueException("Data kota '{$name}' kosong, duplikat, atau memiliki koordinat di luar rentang.");
            }

            $seenNames[$normalizedName] = true;
            $validatedRecords[] = [
                'name' => $name,
                'latitude' => $latitude,
                'longitude' => $longitude,
            ];
        }

        DB::transaction(function () use ($validatedRecords): void {
            $existingCities = City::query()->get(['id', 'name']);
            $existingIdsByName = [];
            foreach ($existingCities as $city) {
                $normalizedName = mb_strtolower(trim($city->name));
                if (isset($existingIdsByName[$normalizedName])) {
                    throw new UnexpectedValueException("Master kota memiliki nama duplikat '{$city->name}'.");
                }
                $existingIdsByName[$normalizedName] = $city->id;
            }

            $now = now();
            $rows = array_map(
                static fn (array $record): array => [
                    'id' => $existingIdsByName[mb_strtolower($record['name'])] ?? (string) Str::uuid(),
                    'name' => $record['name'],
                    'latitude' => $record['latitude'],
                    'longitude' => $record['longitude'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                $validatedRecords,
            );

            City::query()->upsert($rows, ['id'], ['name', 'latitude', 'longitude', 'updated_at']);
        });

        $this->command?->info(count($validatedRecords).' kota/ kabupaten dengan koordinat telah disimpan.');
    }
}
