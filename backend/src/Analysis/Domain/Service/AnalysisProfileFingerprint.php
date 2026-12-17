<?php

declare(strict_types=1);

namespace App\Analysis\Domain\Service;

final class AnalysisProfileFingerprint
{
    /** @var array<string,mixed>|null */
    private ?array $profile = null;

    public function __construct(private readonly string $profilePath)
    {
    }

    /** @return array<string,mixed> */
    public function profile(): array
    {
        if ($this->profile !== null) {
            return $this->profile;
        }
        $raw = file_get_contents($this->profilePath);
        if ($raw === false) {
            throw new \RuntimeException('Analysis profile config not found.');
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            throw new \RuntimeException('Analysis profile config is invalid JSON.');
        }
        $this->profile = $decoded;
        return $this->profile;
    }

    /**
     * @param array<string,mixed> $parserProfile runtime + grammars from parser probe
     * @return array{id:string,fingerprint:string,payload:array<string,mixed>}
     */
    public function build(array $parserProfile): array
    {
        $profile = $this->profile();
        $grammars = is_array($parserProfile['grammars'] ?? null) ? $parserProfile['grammars'] : [];
        ksort($grammars);
        $payload = [
            'profile_id' => (string) ($profile['profile_id'] ?? 'codegenome-analysis-v1'),
            'registry_version' => (string) ($profile['profile_id'] ?? 'codegenome-analysis-v1'),
            'parser_runtime_version' => (string) ($parserProfile['runtime_version'] ?? 'unknown'),
            'python_version' => $this->extractPythonVersion((string) ($parserProfile['runtime_version'] ?? '')),
            'tree_sitter_version' => $this->extractTreeSitterVersion((string) ($parserProfile['runtime_version'] ?? '')),
            'grammar_versions' => $grammars,
            'complexity_definition' => (string) ($profile['complexity_definition'] ?? 'structural_complexity_v1'),
            'formatting_rule_version' => (string) ($profile['formatting_rule_version'] ?? 'formatting_v1_structural_fingerprint'),
            'generated_rules_version' => (string) ($profile['generated_rules_version'] ?? 'generated_v1_markers_paths'),
            'loc_rule_version' => (string) ($profile['loc_rule_version'] ?? 'loc_v1_code_wins'),
            'languages' => $this->languageSummary($profile),
        ];

        $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            throw new \RuntimeException('Unable to encode analysis profile fingerprint payload.');
        }
        $fingerprint = hash('sha256', $json);
        $id = 'ap_' . substr($fingerprint, 0, 26);

        $storedPayload = $payload;
        $storedPayload['fingerprint'] = $fingerprint;
        $storedPayload['profile_id'] = $id;

        return ['id' => $id, 'fingerprint' => $fingerprint, 'payload' => $storedPayload];
    }

    /**
     * @param array<string,mixed> $profile
     * @return array<string,mixed>
     */
    private function languageSummary(array $profile): array
    {
        $out = [];
        foreach ((array) ($profile['languages'] ?? []) as $lang) {
            if (!is_array($lang)) {
                continue;
            }
            $out[(string) $lang['name']] = [
                'extensions' => array_values((array) ($lang['extensions'] ?? [])),
                'grammar' => (string) ($lang['grammar'] ?? ''),
                'grammar_package' => (string) ($lang['grammar_package'] ?? ''),
            ];
        }
        ksort($out);
        return $out;
    }

    private function extractPythonVersion(string $runtime): string
    {
        if (preg_match('/python-([0-9]+\.[0-9]+\.[0-9]+)/', $runtime, $m) === 1) {
            return $m[1];
        }
        return 'unknown';
    }

    private function extractTreeSitterVersion(string $runtime): string
    {
        if (preg_match('/tree-sitter-([^;]+)/', $runtime, $m) === 1) {
            return $m[1];
        }
        return 'unknown';
    }
}
