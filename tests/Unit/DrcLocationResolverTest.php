<?php

namespace Tests\Unit;

use App\Services\DrcLocationResolver;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DrcLocationResolverTest extends TestCase
{
    #[DataProvider('congoleseCities')]
    public function test_it_detects_cities_and_provinces_across_the_drc(array $coordinates, string $city, string $province): void
    {
        $location = (new DrcLocationResolver)->resolve($coordinates);

        $this->assertSame('RDC', $location['country'] ?? null);
        $this->assertSame($city, $location['city'] ?? null);
        $this->assertSame($province, $location['province'] ?? null);
    }

    public static function congoleseCities(): array
    {
        return [
            'Kinshasa' => [['latitude' => -4.325, 'longitude' => 15.322], 'Kinshasa', 'Kinshasa'],
            'Matadi' => [['latitude' => -5.838, 'longitude' => 13.463], 'Matadi', 'Kongo-Central'],
            'Bandundu' => [['latitude' => -3.316, 'longitude' => 17.380], 'Bandundu', 'Kwilu'],
            'Kikwit' => [['latitude' => -5.038, 'longitude' => 18.818], 'Kikwit', 'Kwilu'],
            'Kenge' => [['latitude' => -4.358, 'longitude' => 17.043], 'Kenge', 'Kwango'],
            'Inongo' => [['latitude' => -1.950, 'longitude' => 18.267], 'Inongo', 'Mai-Ndombe'],
            'Mbandaka' => [['latitude' => 0.048, 'longitude' => 18.260], 'Mbandaka', 'Équateur'],
            'Boende' => [['latitude' => -0.282, 'longitude' => 20.880], 'Boende', 'Tshuapa'],
            'Lisala' => [['latitude' => 2.150, 'longitude' => 21.517], 'Lisala', 'Mongala'],
            'Gemena' => [['latitude' => 3.256, 'longitude' => 19.773], 'Gemena', 'Sud-Ubangi'],
            'Gbadolite' => [['latitude' => 4.280, 'longitude' => 21.003], 'Gbadolite', 'Nord-Ubangi'],
            'Buta' => [['latitude' => 2.785, 'longitude' => 24.730], 'Buta', 'Bas-Uele'],
            'Isiro' => [['latitude' => 2.773, 'longitude' => 27.616], 'Isiro', 'Haut-Uele'],
            'Bunia' => [['latitude' => 1.565, 'longitude' => 30.250], 'Bunia', 'Ituri'],
            'Goma' => [['latitude' => -1.679, 'longitude' => 29.223], 'Goma', 'Nord-Kivu'],
            'Butembo' => [['latitude' => 0.128, 'longitude' => 29.291], 'Butembo', 'Nord-Kivu'],
            'Bukavu' => [['latitude' => -2.509, 'longitude' => 28.846], 'Bukavu', 'Sud-Kivu'],
            'Kindu' => [['latitude' => -2.950, 'longitude' => 25.920], 'Kindu', 'Maniema'],
            'Kalemie' => [['latitude' => -5.947, 'longitude' => 29.194], 'Kalemie', 'Tanganyika'],
            'Kisangani' => [['latitude' => 0.516, 'longitude' => 25.190], 'Kisangani', 'Tshopo'],
            'Likasi' => [['latitude' => -10.984, 'longitude' => 26.738], 'Likasi', 'Haut-Katanga'],
            'Kolwezi' => [['latitude' => -10.714, 'longitude' => 25.466], 'Kolwezi', 'Lualaba'],
            'Kamina' => [['latitude' => -8.738, 'longitude' => 24.991], 'Kamina', 'Haut-Lomami'],
            'Lubumbashi' => [['latitude' => -11.664, 'longitude' => 27.479], 'Lubumbashi', 'Haut-Katanga'],
            'Mbuji-Mayi' => [['latitude' => -6.137, 'longitude' => 23.589], 'Mbuji-Mayi', 'Kasaï-Oriental'],
            'Kabinda' => [['latitude' => -6.137, 'longitude' => 24.482], 'Kabinda', 'Lomami'],
            'Kananga' => [['latitude' => -5.896, 'longitude' => 22.417], 'Kananga', 'Kasaï-Central'],
            'Tshikapa' => [['latitude' => -6.416, 'longitude' => 20.800], 'Tshikapa', 'Kasaï'],
            'Lusambo' => [['latitude' => -4.972, 'longitude' => 23.450], 'Lusambo', 'Sankuru'],
        ];
    }

    public function test_it_does_not_label_a_neighbouring_country_as_the_drc(): void
    {
        $this->assertNull((new DrcLocationResolver)->resolve([
            'latitude' => -1.944,
            'longitude' => 30.062,
        ]));

        $this->assertNull((new DrcLocationResolver)->resolve([
            'latitude' => -1.702,
            'longitude' => 29.256,
        ]));
    }

    public function test_it_rejects_invalid_coordinates(): void
    {
        $this->assertNull((new DrcLocationResolver)->resolve([
            'latitude' => 95,
            'longitude' => 29,
        ]));
    }
}
