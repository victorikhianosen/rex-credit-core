<?php

namespace Tests\Feature\CreditAi;

use App\Models\Approval;
use App\Models\LoanApplication;
use App\Services\CreditAi\MemoPipeline;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Group;

/**
 * What officers do with an assessment becomes learning data: their decision
 * (and whether it matched the AI), their edits (as versions, never
 * overwrites), their ratings, and their corrections to the facts.
 */
#[Group('credit-ai')]
class OfficerFeedbackTest extends CreditAiTestCase
{
    private function assessed(string $recommendationFacts = 'good'): int
    {
        $id = $this->application();
        $facts = $recommendationFacts === 'decline'
            ? $this->goodFacts(['contract_total' => 1_000_000, 'expected_revenue' => 1_000_000])
            : $this->goodFacts();
        $this->fakeOpenRouter([$this->factsReply($facts), $this->memoReply('x', ['Credit bureau report not available'])]);
        app(MemoPipeline::class)->run(LoanApplication::find($id), $this->tenant->user->id);

        return $id;
    }

    /** An approval step, filled the way UserController::credit_loan_applications fills it. */
    private function approval(int $applicationId, string $status, array $extra = []): Approval
    {
        return Approval::create(array_merge([
            'loan_application_id' => $applicationId, 'user_id' => $this->tenant->user->id, 'staff_name' => 'Credit Manager',
            'remark' => 'ok', 'in_charge' => 'Credit Manager', 'status' => $status, 'amount' => 5_000_000, 'tenor' => 3, 'datetime' => now(),
        ], $extra));
    }

    public function test_an_approval_is_recorded_as_a_decision_against_the_ai_recommendation(): void
    {
        $id = $this->assessed('decline');
        request()->merge(['ai_override_reason' => 'collateral', 'ai_override_note' => 'Extra land title pledged']);

        $approval = $this->approval($id, 'approved');

        $decision = DB::table('credit_decisions')->where('approval_id', $approval->id)->first();
        $this->assertSame('approve', $decision->decision);
        $this->assertSame('Decline', $decision->ai_recommendation);
        $this->assertSame(0, (int) $decision->agrees_with_ai);
        $this->assertSame('collateral', $decision->override_reason);
        $this->assertSame('Extra land title pledged', $decision->override_note);
        $this->assertSame('Super Admin', $decision->stage);
    }

    public function test_agreement_and_unknown_override_reasons(): void
    {
        $id = $this->assessed();
        request()->merge(['ai_override_reason' => 'made-up-reason']);

        $approval = $this->approval($id, 'approved');

        $decision = DB::table('credit_decisions')->where('approval_id', $approval->id)->first();
        $this->assertSame(1, (int) $decision->agrees_with_ai, 'Approving a Conditional Approval agrees with the AI');
        $this->assertNull($decision->override_reason, 'Only configured reasons are stored');
    }

    public function test_an_approval_without_an_assessment_still_saves(): void
    {
        $id = $this->application();
        $approval = $this->approval($id, 'rejected');

        $this->assertNotNull($approval->id);
        $decision = DB::table('credit_decisions')->where('approval_id', $approval->id)->first();
        $this->assertSame('decline', $decision->decision);
        $this->assertNull($decision->agrees_with_ai);
    }

    public function test_an_officer_edit_is_a_new_version_and_the_ai_draft_is_kept(): void
    {
        $id = $this->assessed();
        $original = DB::table('credit_assessments')->where('loan_application_id', $id)->value('raw_memo');

        $this->postJson("/credit-assessment-memo/{$id}/update-section", ['section' => 'description_of_obligor', 'content' => 'Edited by the analyst.'])
            ->assertOk();

        $versions = DB::table('credit_assessments')->where('loan_application_id', $id)->orderBy('version')->get();
        $this->assertCount(2, $versions);
        $this->assertSame($original, $versions[0]->raw_memo);
        $this->assertSame('officer_edit', $versions[1]->kind);
        $this->assertSame('description_of_obligor', $versions[1]->edited_section);
        $this->assertSame((int) $versions[0]->id, (int) $versions[1]->parent_id);
        $this->assertStringContainsString('Edited by the analyst.', $versions[1]->raw_memo);
        $this->assertSame($versions[0]->risk, $versions[1]->risk);
    }

    public function test_section_ratings_are_stored_for_the_right_assessment_only(): void
    {
        $id = $this->assessed();
        $assessmentId = DB::table('credit_assessments')->where('loan_application_id', $id)->value('id');

        $this->postJson("/credit-assessment-memo/{$id}/feedback", ['assessment_id' => $assessmentId, 'section' => 'risk_assessment', 'rating' => 2, 'comment' => 'Missed FX risk'])
            ->assertOk();
        $this->assertDatabaseHas('credit_feedback', ['assessment_id' => $assessmentId, 'section' => 'risk_assessment', 'rating' => 2, 'comment' => 'Missed FX risk']);

        $otherId = $this->assessed();
        $this->postJson("/credit-assessment-memo/{$otherId}/feedback", ['assessment_id' => $assessmentId, 'section' => 'x', 'rating' => 5])
            ->assertNotFound();
        $this->postJson("/credit-assessment-memo/{$id}/feedback", ['assessment_id' => $assessmentId, 'section' => 'x', 'rating' => 9])
            ->assertStatus(422);
    }

    public function test_verified_facts_recompute_the_assessment_without_calling_the_ai(): void
    {
        $id = $this->assessed();
        Http::fake();

        $this->post("/credit-assessment-memo/{$id}/facts", ['facts' => [
            'collateral_fsv' => '4,000,000',          // coverage drops to 80%
            'domiciliation_confirmed' => 'yes',
            'contract_counterparties' => "Lafarge Africa\nDangote Cement",
        ]])->assertRedirect("/credit-assessment-memo/{$id}");

        Http::assertNothingSent();
        $latest = DB::table('credit_assessments')->where('loan_application_id', $id)->orderByDesc('version')->first();
        $risk = json_decode($latest->risk, true);
        $this->assertSame('facts', $latest->edited_section);
        $this->assertEquals(80, $risk['calc']['collateral_coverage_pct']);
        $this->assertContains('Collateral coverage below 125%', $risk['conditions']);
        $this->assertStringStartsWith('> **Facts verified by an officer', $latest->raw_memo);

        $set = DB::table('credit_feature_sets')->where('id', $latest->feature_set_id)->first();
        $this->assertSame(1, (int) $set->facts_verified);
        $this->assertSame(['Lafarge Africa', 'Dangote Cement'], json_decode($set->facts, true)['contract_counterparties']);
        $this->assertNotNull($set->statement, 'Statement analytics carry over to the recomputed set');

        $case = DB::table('credit_eval_cases')->where('loan_application_id', $id)->first();
        $this->assertEquals(4_000_000, json_decode($case->expected_facts, true)['collateral_fsv']);
    }

    public function test_the_memo_page_shows_the_assessment_and_escapes_html_in_model_output(): void
    {
        $id = $this->application();
        $this->fakeOpenRouter([
            $this->factsReply($this->goodFacts()),
            $this->reply("## 1. DESCRIPTION OF OBLIGOR\n<script>alert('x')</script>\n[click](javascript:alert(1))\n\n## 11. RECOMMENDATION\n**Conditional Approval**"),
        ]);
        app(MemoPipeline::class)->run(LoanApplication::find($id));

        $response = $this->get("/credit-assessment-memo/{$id}")->assertOk();

        $response->assertSee('AI assessment · version 1');
        $response->assertSee('Conditional Approval');
        $response->assertSee('Credit bureau report not available');
        $response->assertSee('Collateral coverage');
        $this->assertStringNotContainsString("<script>alert('x')</script>", $response->getContent());
        $this->assertStringNotContainsString('href="javascript:', $response->getContent());
    }

    public function test_the_memo_page_requires_login_and_stays_within_the_company(): void
    {
        $id = $this->application();
        auth()->logout();
        $this->get("/credit-assessment-memo/{$id}")->assertRedirect();

        $other = \Tests\Support\Tenant::create();
        $this->actingAs($other->user)->get("/credit-assessment-memo/{$id}")->assertNotFound();
    }
}
