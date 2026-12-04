<?php

namespace App\Services\Knowledge;

class RetrievalResult
{
    /**
     * @param array<array{id: int, source_id: int, title: string, content: string, score: float, language: string}> $passages
     * @param array<array{id: int, key: string, value: string, category: string, verified_at: string}> $facts
     */
    public function __construct(
        public array $passages = [],
        public array $facts = []
    ) {
    }

    public function hasResults(): bool
    {
        return !empty($this->passages) || !empty($this->facts);
    }

    /**
     * Format the retrieved passages and facts for injection into the runtime prompt's VERIFIED CONTEXT.
     */
    public function toContextString(): string
    {
        if (!$this->hasResults()) {
            return "NO CONFIRMED INFORMATION FOUND IN APPROVED SOURCES.";
        }

        $lines = [];

        if (!empty($this->facts)) {
            $lines[] = "=== VERIFIED STRUCTURED FACTS ===";
            foreach ($this->facts as $fact) {
                $category = strtoupper($fact['category']);
                $lines[] = "• [FACT-{$fact['id']} | {$category}] {$fact['key']}: {$fact['value']}";
            }
            $lines[] = "";
        }

        if (!empty($this->passages)) {
            $lines[] = "=== VERIFIED APPROVED PASSAGES ===";
            foreach ($this->passages as $passage) {
                $lines[] = "• [PASSAGE-{$passage['id']} | Source: {$passage['title']}]";
                $lines[] = "  \"" . trim($passage['content']) . "\"";
            }
        }

        return implode("\n", $lines);
    }

    /**
     * Get all retrieved source/chunk and fact IDs for auditing.
     *
     * @return array<string>
     */
    public function getUsedSourceIds(): array
    {
        $ids = [];
        foreach ($this->facts as $fact) {
            $ids[] = "fact:{$fact['id']}";
        }
        foreach ($this->passages as $passage) {
            $ids[] = "chunk:{$passage['id']}";
        }
        return $ids;
    }
}
