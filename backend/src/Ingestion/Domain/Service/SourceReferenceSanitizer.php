<?php

declare(strict_types=1);

namespace App\Ingestion\Domain\Service;

final class SourceReferenceSanitizer
{
    public function sanitize(string $value): string
    {
        $sanitized = preg_replace('#(https?://)([^@\s/]+)@#i', '$1***@', $value) ?? $value;
        $sanitized = preg_replace('/([?&])(token|access_token|password|passwd|pwd|auth|key)=([^&\s]+)/i', '$1$2=***', $sanitized) ?? $sanitized;
        return $sanitized;
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function sanitizeContext(array $context): array
    {
        $redactedKeys = ['password', 'passwd', 'pwd', 'token', 'access_token', 'secret', 'authorization', 'auth', 'credential', 'credentials'];
        $out = [];
        foreach ($context as $key => $value) {
            $lower = strtolower((string) $key);
            if (in_array($lower, $redactedKeys, true)) {
                $out[$key] = '***';
                continue;
            }
            if (is_string($value)) {
                $out[$key] = $this->sanitize($value);
                continue;
            }
            if (is_array($value)) {
                /** @var array<string, mixed> $value */
                $out[$key] = $this->sanitizeContext($value);
                continue;
            }
            $out[$key] = $value;
        }
        return $out;
    }
}
