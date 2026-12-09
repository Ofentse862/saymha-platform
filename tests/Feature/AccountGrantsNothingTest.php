<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountGrantsNothingTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_account_holds_no_relationship_and_no_role(): void
    {
        $u = User::factory()->create();

        $this->assertFalse($u->holds('membership'));
        $this->assertFalse($u->holds('volunteer'));
        $this->assertFalse($u->holds('researcher'));
        $this->assertFalse($u->isStaff());
        $this->assertCount(0, $u->roles);
    }
}
