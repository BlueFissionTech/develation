<?php

namespace BlueFission\\Prototypes\\Access;

/**
 * Inspectable access outcome. A decision is contextual and may be revised;
 * it is not an identity assertion or a durable credential.
 */
final class AccessDecision
{
    public const ALLOW = 'allow';
    public const DENY = 'deny';
    public const CHALLENGE = 'challenge';
    public const RESTRICT = 'restrict';
    public const REDACT = 'redact';

    public function __construct(
        private readonly string $outcome,
        private readonly array $reasons = [],
        private readonly array $restrictions = [],
        private readonly array $evidence = [],
        private readonly array $audit = [],
        private readonly ?\\DateTimeImmutable $expiresAt = null
    ) {
        if (!in_array($outcome, self::outcomes(), true)) {
            throw new \\InvalidArgumentException("Unknown access outcome: {$outcome}");
        }
    }

    public static function outcomes(): array
    {
        return [self::ALLOW, self::DENY, self::CHALLENGE, self::RESTRICT, self::REDACT];
    }

    public function outcome(): string { return $this->outcome; }
    public function reasons(): array { return $this->reasons; }
    public function restrictions(): array { return $this->restrictions; }
    public function evidence(): array { return $this->evidence; }
    public function audit(): array { return $this->audit; }
    public function expiresAt(): ?\\DateTimeImmutable { return $this->expiresAt; }
    public function isAllowed(): bool { return $this->outcome === self::ALLOW; }

    public function toArray(): array
    {
        return [
            'outcome' => $this->outcome,
            'reasons' => $this->reasons,
            'restrictions' => $this->restrictions,
            'evidence' => $this->evidence,
            'audit' => $this->audit,
            'expires_at' => $this->expiresAt?->format(DATE_ATOM),
        ];
    }
}
