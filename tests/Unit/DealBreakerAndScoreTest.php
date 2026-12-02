<?php

namespace Tests\Unit;

use App\Services\Apply\ApplyPolicy;
use App\Services\DealBreakerDetector;
use App\Services\ScoreGate;
use PHPUnit\Framework\TestCase;

class DealBreakerAndScoreTest extends TestCase
{
    public function test_deal_breakers_are_detected(): void
    {
        $detector = new DealBreakerDetector;

        $this->assertContains('unpaid_or_commission', $detector->detect('Sales', 'This is commission-only.'));
        $this->assertContains('residency_restricted_remote', $detector->detect('Remote AI', 'US residents only.'));
        $this->assertContains('mandatory_arabic', $detector->detect('AI', 'Fluent Arabic required.'));
        $this->assertContains('seniority_6_plus', $detector->detect('Lead', 'Minimum 6 years of experience.'));
        $this->assertContains('non_technical', $detector->detect('Role', 'This is a non-technical role.'));
        $this->assertContains('suspicious', $detector->detect('Job', 'Pay a fee to apply.'));
        $this->assertSame([], $detector->detect('AI Developer', 'Laravel and Python in Dubai.'));
    }

    public function test_score_gate_requires_fit_and_minimum(): void
    {
        $gate = new ScoreGate;

        $this->assertTrue($gate->passes(true, 70, 70));
        $this->assertFalse($gate->passes(true, 69, 70));
        $this->assertFalse($gate->passes(false, 95, 70));
    }

    public function test_linkedin_and_indeed_forms_are_forbidden(): void
    {
        $this->assertStringContainsString('LinkedIn', ApplyPolicy::RULE);
        $this->assertStringContainsString('Indeed', ApplyPolicy::RULE);
        $this->assertTrue(ApplyPolicy::forbidsAutomatedForm('https://www.linkedin.com/jobs/view/1'));
        $this->assertTrue(ApplyPolicy::forbidsAutomatedForm('https://indeed.com/viewjob?jk=1'));
        $this->assertFalse(ApplyPolicy::forbidsAutomatedForm('https://example.com/jobs/1'));
    }
}
