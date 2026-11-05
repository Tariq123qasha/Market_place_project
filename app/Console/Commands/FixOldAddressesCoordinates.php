<?php

namespace App\Console\Commands;

use App\Models\Address;
use App\Services\Maps\MapsManager;
use App\Support\Maps\DTO\Coordinate;
use Illuminate\Console\Command;

class FixOldAddressesCoordinates extends Command
{
    protected $signature   = 'addresses:fix-coordinates';
    protected $description = 'ملء إحداثيات العناوين القديمة عبر Geocoding';

    public function handle(MapsManager $maps): int
    {
        $addresses = Address::whereNull('latitude')
            ->orWhereNull('longitude')
            ->get();

        $this->info("معالجة {$addresses->count()} عنوان بدون إحداثيات...");

        $bar = $this->output->createProgressBar($addresses->count());

        foreach ($addresses as $address) {
            $query = implode('، ', array_filter([
                $address->city,
                $address->district,
                $address->street,
                $address->country,
            ]));

            if (empty($query)) {
                $bar->advance();
                continue;
            }

            $result = $maps->geocode($query, $address->country_code ?? 'YE');

            if ($result) {
                $address->update([
                    'latitude'  => $result->coordinate->latitude,
                    'longitude' => $result->coordinate->longitude,
                ]);
            }

            // احترام rate limit Nominatim (1 req/sec)
            usleep(1_100_000);

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info('✅ تم');

        return self::SUCCESS;
    }
}