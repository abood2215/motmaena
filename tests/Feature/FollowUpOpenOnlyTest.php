<?php

namespace Tests\Feature;

use App\Models\CourseRegistration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** "Needs follow-up" lists only people who can still pay: an open course or a package. */
class FollowUpOpenOnlyTest extends TestCase
{
    use RefreshDatabase;

    private function unpaid(string $key, string $phone): CourseRegistration
    {
        return CourseRegistration::create(['course_key' => $key, 'name' => 'X', 'phone' => $phone, 'original_amount' => 30, 'discount_amount' => 0, 'final_amount' => 30]);
    }

    public function test_registrations_for_a_held_course_leave_the_follow_up_list(): void
    {
        $this->unpaid('anger-management', '55500001'); // seeded course on 2026-10-28
        $this->unpaid('pkg-specialist-5', '55500002');

        $this->assertSame(2, CourseRegistration::needsFollowUp()->count());

        $this->travelTo('2026-11-15 12:00:00'); // the course has been held
        $this->assertSame(['pkg-specialist-5'], CourseRegistration::needsFollowUp()->pluck('course_key')->all());

        $this->withSession(['admin_auth' => true])->get('/admin/registrations?status=followup')
            ->assertSee('55500002')->assertDontSee('55500001');
        // Still in the full list, as history
        $this->withSession(['admin_auth' => true])->get('/admin/registrations')->assertSee('55500001');
    }
}
