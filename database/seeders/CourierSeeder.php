<?php

namespace Database\Seeders;

use App\Models\Courier;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class CourierSeeder extends Seeder
{
    /**
     * The couriers the console is born with. Each mark is kept beside the console's other
     * static art and copied onto the public disk, so a stored path always resolves.
     *
     * @var list<array{slug: string, name: string, driver: string, logo: string, source: string}>
     */
    private const array COURIERS = [
        [
            'slug' => 'pathao',
            'name' => 'Pathao',
            'driver' => Courier::DRIVER_PATHAO,
            'logo' => 'couriers/pathao.svg',
            'source' => 'images/couriers/pathao.svg',
        ],
        [
            'slug' => 'steadfast',
            'name' => 'Steadfast',
            'driver' => Courier::DRIVER_STEADFAST,
            'logo' => 'couriers/steadfast.png',
            'source' => 'images/couriers/steadfast.png',
        ],
    ];

    /**
     * A static row is seeded, not created from the console: its name and mark belong to
     * the application, and only its configuration belongs to the shop. It starts switched
     * off, so it cannot be picked on an order before somebody has filled it in.
     */
    public function run(): void
    {
        foreach (self::COURIERS as $definition) {
            $courier = Courier::query()->firstOrCreate(
                ['slug' => $definition['slug']],
                [
                    'name' => $definition['name'],
                    'driver' => $definition['driver'],
                    'is_static' => true,
                    'active' => false,
                ],
            );

            $this->installMark($courier, $definition['logo'], $definition['source']);
        }
    }

    /**
     * Put the mark where the console reads it, and point a row that has none at it.
     */
    private function installMark(Courier $courier, string $logo, string $source): void
    {
        $disk = Storage::disk('public');

        if (! $disk->exists($logo)) {
            $path = public_path($source);

            if (! is_file($path)) {
                return;
            }

            $disk->put($logo, (string) file_get_contents($path));
        }

        if (blank($courier->logo_path)) {
            $courier->update(['logo_path' => $logo]);
        }
    }
}
