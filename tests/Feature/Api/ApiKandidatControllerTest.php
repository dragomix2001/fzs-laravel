<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Models\Kandidat;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiKandidatControllerTest extends TestCase
{
    use DatabaseTransactions;

    public function test_candidate_list_requires_staff_authentication(): void
    {
        $this->getJson('/api/v1/kandidati')->assertUnauthorized();

        Sanctum::actingAs($this->userWithRole(User::ROLE_STUDENT));

        $this->getJson('/api/v1/kandidati')->assertForbidden();
    }

    public function test_professor_can_read_candidate_list(): void
    {
        Sanctum::actingAs($this->userWithRole(User::ROLE_PROFESSOR));

        $this->getJson('/api/v1/kandidati')->assertOk();
    }

    public function test_students_cannot_read_candidate_details(): void
    {
        $candidate = Kandidat::factory()->create();
        Sanctum::actingAs($this->userWithRole(User::ROLE_STUDENT));

        $this->getJson('/api/v1/kandidati/'.$candidate->id)->assertForbidden();
    }

    public function test_students_cannot_create_candidates_or_subjects(): void
    {
        Sanctum::actingAs($this->userWithRole(User::ROLE_STUDENT));

        $this->postJson('/api/v1/kandidati', [])->assertForbidden();
        $this->postJson('/api/v1/ispiti', ['naziv' => 'Anatomija'])->assertForbidden();
    }

    public function test_secretary_cannot_delete_candidates(): void
    {
        Sanctum::actingAs($this->userWithRole('secretary'));
        $candidate = Kandidat::factory()->create();

        $this->deleteJson('/api/v1/kandidati/'.$candidate->id)->assertForbidden();
    }

    private function userWithRole(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }
}
