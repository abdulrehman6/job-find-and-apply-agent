<?php

namespace Tests\Unit;

use App\Services\Ai\MatchResponseParser;
use PHPUnit\Framework\TestCase;

class MatchResponseParserTest extends TestCase
{
    public function test_it_parses_fenced_json(): void
    {
        $raw = <<<'JSON'
```json
{"score":88,"fit":true,"matched_skills":["Laravel"],"missing_skills":["Arabic"],"why":"Strong overlap.","cover_letter":"Hello","apply_method":"email","deal_breakers":[]}
```
JSON;

        $parsed = (new MatchResponseParser)->parse($raw);

        $this->assertNotNull($parsed);
        $this->assertSame(88, $parsed->score);
        $this->assertTrue($parsed->fit);
        $this->assertSame('email', $parsed->applyMethod);
    }

    public function test_malformed_output_returns_null(): void
    {
        $parser = new MatchResponseParser;

        $this->assertNull($parser->parse('not json'));
        $this->assertNull($parser->parse('{"score": 80}'));
        $this->assertNull($parser->parse(null));
    }

    public function test_deal_breakers_force_fit_false(): void
    {
        $parsed = (new MatchResponseParser)->parse(json_encode([
            'score' => 90,
            'fit' => true,
            'matched_skills' => [],
            'missing_skills' => [],
            'why' => 'Looks senior.',
            'cover_letter' => 'Hello',
            'apply_method' => 'external_form',
            'deal_breakers' => ['6+ years'],
        ]));

        $this->assertNotNull($parsed);
        $this->assertFalse($parsed->fit);
    }
}
