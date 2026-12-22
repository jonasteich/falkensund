<?php

declare(strict_types=1);

namespace Falkensund\FsCore\Api;

/**
 * Domain error that is rendered as RFC 9457 "application/problem+json".
 */
final class ApiProblem extends \RuntimeException
{
    /**
     * @param array<string, list<string>> $errors field name => machine readable error keys
     * @param array<string, string> $headers
     */
    public function __construct(
        public readonly int $status,
        public readonly string $type,
        string $detail = '',
        public readonly array $errors = [],
        public readonly array $headers = [],
    ) {
        parent::__construct($detail === '' ? $type : $detail, 1766391100 + $status);
    }

    /**
     * @param array<string, list<string>> $errors
     */
    public static function validation(array $errors): self
    {
        return new self(422, 'validation', 'The submitted data is invalid.', $errors);
    }

    public static function notFound(string $detail = 'Resource not found.'): self
    {
        return new self(404, 'not-found', $detail);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'type' => 'urn:falkensund:problem:' . $this->type,
            'code' => $this->type,
            'status' => $this->status,
            'detail' => $this->getMessage(),
            'errors' => $this->errors,
        ], static fn(mixed $value): bool => $value !== []);
    }
}
