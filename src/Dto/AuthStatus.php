<?php

declare(strict_types=1);

namespace Lettr\Dto;

use Lettr\ValueObjects\Timestamp;

/**
 * Auth check response.
 */
final readonly class AuthStatus
{
    /**
     * @param  string|null  $region  The data region of the team's account: "eu" or "us". It says where the
     *                               team's mail is sent and received; DNS records, the Sandbox domain and
     *                               inbound mail servers follow it. Null when the API did not send it.
     */
    public function __construct(
        public int $teamId,
        public Timestamp $timestamp,
        public ?string $region = null,
    ) {}

    /**
     * Create from an API response array.
     *
     * @param  array{team_id: int, timestamp: string, region?: string|null}  $data
     */
    public static function from(array $data): self
    {
        return new self(
            teamId: $data['team_id'],
            timestamp: Timestamp::fromString($data['timestamp']),
            region: $data['region'] ?? null,
        );
    }
}
