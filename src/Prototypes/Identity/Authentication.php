<?php

namespace BlueFission\Prototypes\Identity;

/**
 * Authentication records an authentication event or result.
 * It does not define session lifecycle, credential storage, or authorization.
 */
final class Authentication
{
    public function __construct(
        private readonly mixed $subject,
        private readonly string $method,
        private readonly string $status,
        private readonly array $evidence = [],
        private readonly array $provenance = [],
        private readonly ?\DateTimeImmutable $authenticatedAt = null
    ) {
        if (trim($method) === '' || trim($status) === '') {
            throw new \InvalidArgumentException('Authentication requires a method and status.');
        }
    }

    public function subject(): mixed { return $this->subject; }
    public function method(): string { return $this->method; }
    public function status(): string { return $this->status; }
    public function evidence(): array { return $this->evidence; }
    public function provenance(): array { return $this->provenance; }
    public function authenticatedAt(): ?\DateTimeImmutable { return $this->authenticatedAt; }
    public function isAuthenticated(): bool { return in_array($this->status, ['authenticated', 'verified'], true); }
}
