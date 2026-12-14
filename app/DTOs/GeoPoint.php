<?php

namespace App\DTOs;

final readonly class GeoPoint
{
    public function __construct(
        public float $latitude,
        public float $longitude,
        public ?float $accuracy = null,
        public ?string $device = null,
        public ?string $ip = null,
        public bool $isMock = false,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            latitude: (float) $data['latitude'],
            longitude: (float) $data['longitude'],
            accuracy: isset($data['accuracy']) ? (float) $data['accuracy'] : null,
            device: $data['device'] ?? null,
            ip: $data['ip'] ?? null,
            isMock: (bool) ($data['is_mock'] ?? false),
        );
    }
}
