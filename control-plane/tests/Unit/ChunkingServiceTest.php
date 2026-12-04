<?php

namespace Tests\Unit;

use App\Services\Knowledge\ChunkingService;
use PHPUnit\Framework\TestCase;

class ChunkingServiceTest extends TestCase
{
    public function test_chunks_text_into_target_token_windows_with_overlap(): void
    {
        $chunker = new ChunkingService(targetTokens: 50, overlapTokens: 10);

        // Generate 120 words
        $words = [];
        for ($i = 1; $i <= 120; $i++) {
            $words[] = "word{$i}";
        }
        $text = implode(' ', $words);

        $chunks = $chunker->chunk($text, ['doc_id' => 'manifesto_1']);

        $this->assertGreaterThan(1, count($chunks));
        $this->assertEquals('manifesto_1', $chunks[0]['metadata']['doc_id']);
        $this->assertEquals(0, $chunks[0]['metadata']['chunk_index']);
        $this->assertNotEmpty($chunks[0]['content']);

        // Check overlap exists: the start of chunk 2 should contain the end of chunk 1
        $firstChunkWords = explode(' ', $chunks[0]['content']);
        $secondChunkWords = explode(' ', $chunks[1]['content']);

        $overlapWords = array_slice($firstChunkWords, -10);
        $secondChunkStart = array_slice($secondChunkWords, 0, 10);

        $this->assertEquals($overlapWords, $secondChunkStart);
    }

    public function test_empty_string_produces_empty_chunks(): void
    {
        $chunker = new ChunkingService();
        $this->assertEmpty($chunker->chunk(''));
        $this->assertEmpty($chunker->chunk('   '));
    }
}
