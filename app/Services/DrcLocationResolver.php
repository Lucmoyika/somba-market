<?php

namespace App\Services;

class DrcLocationResolver
{
    private const CITIES = [
        ['city' => 'Kinshasa', 'province' => 'Kinshasa', 'latitude' => -4.325, 'longitude' => 15.322],
        ['city' => 'Matadi', 'province' => 'Kongo-Central', 'latitude' => -5.838, 'longitude' => 13.463],
        ['city' => 'Bandundu', 'province' => 'Kwilu', 'latitude' => -3.316, 'longitude' => 17.380],
        ['city' => 'Kikwit', 'province' => 'Kwilu', 'latitude' => -5.038, 'longitude' => 18.818],
        ['city' => 'Kenge', 'province' => 'Kwango', 'latitude' => -4.358, 'longitude' => 17.043],
        ['city' => 'Inongo', 'province' => 'Mai-Ndombe', 'latitude' => -1.950, 'longitude' => 18.267],
        ['city' => 'Mbandaka', 'province' => 'Équateur', 'latitude' => 0.048, 'longitude' => 18.260],
        ['city' => 'Boende', 'province' => 'Tshuapa', 'latitude' => -0.282, 'longitude' => 20.880],
        ['city' => 'Lisala', 'province' => 'Mongala', 'latitude' => 2.150, 'longitude' => 21.517],
        ['city' => 'Gemena', 'province' => 'Sud-Ubangi', 'latitude' => 3.256, 'longitude' => 19.773],
        ['city' => 'Gbadolite', 'province' => 'Nord-Ubangi', 'latitude' => 4.280, 'longitude' => 21.003],
        ['city' => 'Kisangani', 'province' => 'Tshopo', 'latitude' => 0.516, 'longitude' => 25.190],
        ['city' => 'Buta', 'province' => 'Bas-Uele', 'latitude' => 2.785, 'longitude' => 24.730],
        ['city' => 'Isiro', 'province' => 'Haut-Uele', 'latitude' => 2.773, 'longitude' => 27.616],
        ['city' => 'Bunia', 'province' => 'Ituri', 'latitude' => 1.565, 'longitude' => 30.250],
        ['city' => 'Goma', 'province' => 'Nord-Kivu', 'latitude' => -1.679, 'longitude' => 29.223],
        ['city' => 'Butembo', 'province' => 'Nord-Kivu', 'latitude' => 0.128, 'longitude' => 29.291],
        ['city' => 'Bukavu', 'province' => 'Sud-Kivu', 'latitude' => -2.509, 'longitude' => 28.846],
        ['city' => 'Kindu', 'province' => 'Maniema', 'latitude' => -2.950, 'longitude' => 25.920],
        ['city' => 'Kalemie', 'province' => 'Tanganyika', 'latitude' => -5.947, 'longitude' => 29.194],
        ['city' => 'Lubumbashi', 'province' => 'Haut-Katanga', 'latitude' => -11.664, 'longitude' => 27.479],
        ['city' => 'Likasi', 'province' => 'Haut-Katanga', 'latitude' => -10.984, 'longitude' => 26.738],
        ['city' => 'Kolwezi', 'province' => 'Lualaba', 'latitude' => -10.714, 'longitude' => 25.466],
        ['city' => 'Kamina', 'province' => 'Haut-Lomami', 'latitude' => -8.738, 'longitude' => 24.991],
        ['city' => 'Mbuji-Mayi', 'province' => 'Kasaï-Oriental', 'latitude' => -6.137, 'longitude' => 23.589],
        ['city' => 'Kabinda', 'province' => 'Lomami', 'latitude' => -6.137, 'longitude' => 24.482],
        ['city' => 'Kananga', 'province' => 'Kasaï-Central', 'latitude' => -5.896, 'longitude' => 22.417],
        ['city' => 'Tshikapa', 'province' => 'Kasaï', 'latitude' => -6.416, 'longitude' => 20.800],
        ['city' => 'Lusambo', 'province' => 'Sankuru', 'latitude' => -4.972, 'longitude' => 23.450],
    ];

    private const BORDER = [
        [-5.70, 12.20], [-6.00, 13.50], [-5.80, 14.50], [-4.20, 15.20], [-3.50, 16.00],
        [-2.00, 16.10], [0.00, 16.00], [2.00, 16.50], [3.50, 18.00],
        [4.50, 19.00], [5.00, 22.00], [5.30, 27.00], [5.30, 29.50],
        [4.00, 30.80], [2.50, 31.20], [1.50, 30.80], [0.50, 30.50],
        [0.00, 30.10], [-0.50, 29.90], [-1.00, 29.70], [-1.50, 29.40],
        [-2.00, 29.10], [-2.80, 29.10], [-3.50, 29.30], [-4.50, 29.50],
        [-5.50, 29.50], [-6.50, 29.80], [-7.50, 30.30], [-8.30, 30.20],
        [-9.00, 29.30], [-10.00, 29.00], [-11.00, 29.00], [-12.20, 28.80],
        [-13.45, 27.00], [-12.80, 25.50], [-12.00, 24.00], [-11.00, 22.50],
        [-10.70, 20.00], [-10.00, 18.00], [-9.00, 17.00], [-8.00, 16.50],
        [-7.00, 16.00],
    ];

    /**
     * Return the nearest known Congolese city when the point is inside the DRC.
     *
     * @return array{country: string, city: string, province: string, distance_km: float, is_near_city: bool}|null
     */
    public function resolve(array $coordinates): ?array
    {
        if (! isset($coordinates['latitude'], $coordinates['longitude'])
            || ! is_numeric($coordinates['latitude'])
            || ! is_numeric($coordinates['longitude'])) {
            return null;
        }

        $latitude = (float) $coordinates['latitude'];
        $longitude = (float) $coordinates['longitude'];

        if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
            return null;
        }

        $nearestCity = null;
        $nearestDistance = INF;

        foreach (self::CITIES as $city) {
            $distance = $this->distanceInKilometers(
                $latitude,
                $longitude,
                $city['latitude'],
                $city['longitude'],
            );

            if ($distance < $nearestDistance) {
                $nearestCity = $city;
                $nearestDistance = $distance;
            }
        }

        if ($nearestCity === null
            || $this->isOutsideDrcNearGoma($latitude, $longitude)
            || (! $this->isInsideDrc($latitude, $longitude) && $nearestDistance > 40)) {
            return null;
        }

        return [
            'country' => 'RDC',
            'city' => $nearestCity['city'],
            'province' => $nearestCity['province'],
            'distance_km' => round($nearestDistance, 1),
            'is_near_city' => $nearestDistance <= 40,
        ];
    }

    private function isInsideDrc(float $latitude, float $longitude): bool
    {
        $inside = false;
        $pointCount = count(self::BORDER);

        for ($index = 0, $previous = $pointCount - 1; $index < $pointCount; $previous = $index++) {
            [$currentLatitude, $currentLongitude] = self::BORDER[$index];
            [$previousLatitude, $previousLongitude] = self::BORDER[$previous];
            $crossesLatitude = ($currentLatitude > $latitude) !== ($previousLatitude > $latitude);

            if ($crossesLatitude
                && $longitude < ($previousLongitude - $currentLongitude)
                    * ($latitude - $currentLatitude)
                    / ($previousLatitude - $currentLatitude)
                    + $currentLongitude) {
                $inside = ! $inside;
            }
        }

        return $inside;
    }

    private function isOutsideDrcNearGoma(float $latitude, float $longitude): bool
    {
        return $latitude >= -1.9
            && $latitude <= -1.45
            && $longitude >= 29.24
            && $longitude <= 30.0;
    }

    private function distanceInKilometers(float $fromLatitude, float $fromLongitude, float $toLatitude, float $toLongitude): float
    {
        $latitudeDelta = deg2rad($toLatitude - $fromLatitude);
        $longitudeDelta = deg2rad($toLongitude - $fromLongitude);
        $distance = sin($latitudeDelta / 2) ** 2
            + cos(deg2rad($fromLatitude)) * cos(deg2rad($toLatitude))
            * sin($longitudeDelta / 2) ** 2;

        return 6371 * 2 * asin(min(1, sqrt($distance)));
    }
}
