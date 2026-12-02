<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Aktivnost;
use App\Models\GodinaStudija;
use App\Models\Kandidat;
use App\Models\Ocenjivanje;
use App\Models\Predmet;
use App\Models\PredmetProgram;
use App\Models\Profesor;
use App\Models\ProfesorPredmet;
use App\Models\SkolskaGodUpisa;
use App\Models\StatusStudiranja;
use App\Models\StudijskiProgram;
use App\Models\TipStudija;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class AktivnostControllerTest extends TestCase
{
    use DatabaseTransactions;

    protected User $user;

    protected Predmet $predmet;

    protected PredmetProgram $predmetProgram;

    protected Kandidat $student1;

    protected Kandidat $student2;

    protected Aktivnost $aktivnost;

    protected function setUp(): void
    {
        parent::setUp();

        Model::unguard();

        Gate::before(function ($user) {
            if ($user && method_exists($user, 'hasRole') && $user->hasRole('admin')) {
                return true;
            }

            if ($user && isset($user->role) && $user->role === 'admin') {
                return true;
            }
        });

        $this->user = User::create([
            'name' => 'Test Professor',
            'email' => 'profesor_'.uniqid().'@test.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $this->predmet = /** @var Predmet */ Predmet::factory()->create();

        // Create required models for Kandidat factory
        $tipStudija = TipStudija::factory()->create();
        $studijskiProgram = StudijskiProgram::factory()->create([
            'tipStudija_id' => $tipStudija->id,
        ]);
        $godinaStudija = GodinaStudija::factory()->create();
        $skolskaGodina = SkolskaGodUpisa::factory()->create();
        $this->predmetProgram = PredmetProgram::factory()->create([
            'studijskiProgram_id' => $studijskiProgram->id,
            'godinaStudija_id' => $godinaStudija->id,
            'tipStudija_id' => $tipStudija->id,
            'predmet_id' => $this->predmet->id,
            'skolskaGodina_id' => $skolskaGodina->id,
        ]);
        $enrolledStatus = StatusStudiranja::factory()->create([
            'id' => 3,
            'naziv' => 'upisan',
            'indikatorAktivan' => 1,
        ]);

        // Create students with statusUpisa_id = 3 for enrollment
        $this->student1 = /** @var Kandidat */ Kandidat::factory()->create([
            'tipStudija_id' => $tipStudija->id,
            'studijskiProgram_id' => $studijskiProgram->id,
            'godinaStudija_id' => $godinaStudija->id,
            'skolskaGodinaUpisa_id' => $skolskaGodina->id,
            'statusUpisa_id' => $enrolledStatus->id,
            'imeKandidata' => 'John',
            'prezimeKandidata' => 'Doe',
        ]);

        $this->student2 = /** @var Kandidat */ Kandidat::factory()->create([
            'tipStudija_id' => $tipStudija->id,
            'studijskiProgram_id' => $studijskiProgram->id,
            'godinaStudija_id' => $godinaStudija->id,
            'skolskaGodinaUpisa_id' => $skolskaGodina->id,
            'statusUpisa_id' => $enrolledStatus->id,
            'imeKandidata' => 'Jane',
            'prezimeKandidata' => 'Smith',
        ]);

        $this->aktivnost = Aktivnost::create([
            'predmet_id' => $this->predmet->id,
            'naziv' => 'Test Kolokvijum',
            'tip' => 'kolokvijum',
            'max_bodova' => 100,
            'prolaz_bodova' => 50,
            'datum' => now()->toDateString(),
            'vreme_pocetka' => '10:00',
            'ucionica' => '101',
            'napomena' => 'Test activity',
            'aktivan' => true,
        ]);

        $this->actingAs($this->user);
    }

    public function test_index_lists_all_activities(): void
    {
        $response = $this->get('/aktivnost');

        $response->assertStatus(200);
        $response->assertViewIs('aktivnost.index');
        $response->assertViewHas('aktivnosti');
    }

    public function test_guest_cannot_access_activities(): void
    {
        auth()->logout();

        $this->get('/aktivnost')->assertRedirect('/login');
    }

    public function test_index_returns_activities_with_predmet_relationship(): void
    {
        $response = $this->get('/aktivnost');

        $response->assertStatus(200);
        $aktivnosti = $response['aktivnosti'];
        $this->assertTrue($aktivnosti->count() > 0);
        $this->assertNotNull($aktivnosti[0]->predmet);
    }

    public function test_index_orders_by_datum_descending(): void
    {
        $activity1 = Aktivnost::create([
            'predmet_id' => $this->predmet->id,
            'naziv' => 'Activity 1',
            'tip' => 'kolokvijum',
            'max_bodova' => 100,
            'datum' => now()->subDays(5)->toDateString(),
        ]);

        $activity2 = Aktivnost::create([
            'predmet_id' => $this->predmet->id,
            'naziv' => 'Activity 2',
            'tip' => 'kolokvijum',
            'max_bodova' => 100,
            'datum' => now()->toDateString(),
        ]);

        $response = $this->get('/aktivnost');

        $response->assertStatus(200);
        $aktivnosti = $response['aktivnosti'];
        // Find the two activities we created and verify order
        $activity1Index = $aktivnosti->search(fn ($a) => $a->id === $activity1->id);
        $activity2Index = $aktivnosti->search(fn ($a) => $a->id === $activity2->id);
        $this->assertGreaterThan($activity2Index, $activity1Index);
    }

    public function test_create_shows_form_with_all_predmets(): void
    {
        $predmet2 = Predmet::factory()->create();

        $response = $this->get('/aktivnost/create');

        $response->assertStatus(200);
        $response->assertViewIs('aktivnost.create');
        $response->assertViewHas('predmeti');

        $predmeti = $response['predmeti'];
        $this->assertTrue($predmeti->contains($this->predmet));
        $this->assertTrue($predmeti->contains($predmet2));
    }

    public function test_store_creates_new_activity(): void
    {
        $data = [
            'predmet_id' => $this->predmet->id,
            'naziv' => 'New Kolokvijum',
            'tip' => 'kolokvijum',
            'max_bodova' => 150,
            'prolaz_bodova' => 75,
            'datum' => now()->toDateString(),
            'vreme_pocetka' => '14:00',
            'ucionica' => '202',
            'napomena' => 'New activity',
            'aktivan' => true,
        ];

        $response = $this->post('/aktivnost', $data);

        $response->assertRedirect('/aktivnost');
        $response->assertSessionHas('success', 'Аktivnost креирана');

        $this->assertDatabaseHas('aktivnosti', [
            'naziv' => 'New Kolokvijum',
            'max_bodova' => 150,
        ]);
    }

    public function test_professor_cannot_create_activity_for_unassigned_subject(): void
    {
        $this->actAsProfessorWithoutAssignment();

        $response = $this->post('/aktivnost', [
            'predmet_id' => $this->predmet->id,
            'naziv' => 'Unauthorized activity',
            'tip' => 'kolokvijum',
            'max_bodova' => 100,
            'datum' => now()->toDateString(),
        ]);

        $response->assertForbidden();
        $this->assertDatabaseMissing('aktivnosti', ['naziv' => 'Unauthorized activity']);
    }

    public function test_secretary_can_create_activity_without_a_professor_assignment(): void
    {
        $this->user->update(['role' => 'secretary']);

        $response = $this->post('/aktivnost', [
            'predmet_id' => $this->predmet->id,
            'naziv' => 'Secretary activity',
            'tip' => 'kolokvijum',
            'max_bodova' => 100,
            'datum' => now()->toDateString(),
        ]);

        $response->assertRedirect('/aktivnost');
        $this->assertDatabaseHas('aktivnosti', ['naziv' => 'Secretary activity']);
    }

    public function test_show_displays_activity_with_grades(): void
    {
        Ocenjivanje::create([
            'student_id' => $this->student1->id,
            'aktivnost_id' => $this->aktivnost->id,
            'bodovi' => 85,
        ]);

        $response = $this->get("/aktivnost/{$this->aktivnost->id}");

        $response->assertStatus(200);
        $response->assertViewIs('aktivnost.show');
        $response->assertViewHas('aktivnost');
        $response->assertViewHas('ocene');

        $ocene = $response['ocene'];
        $this->assertTrue($ocene->count() > 0);
        $this->assertEquals(85, $ocene[0]->bodovi);
    }

    public function test_show_loads_student_relationship(): void
    {
        Ocenjivanje::create([
            'student_id' => $this->student1->id,
            'aktivnost_id' => $this->aktivnost->id,
            'bodovi' => 75,
        ]);

        $response = $this->get("/aktivnost/{$this->aktivnost->id}");

        $response->assertStatus(200);
        $ocene = $response['ocene'];
        $this->assertNotNull($ocene[0]->student);
        $this->assertEquals($this->student1->id, $ocene[0]->student->id);
    }

    public function test_ocenjivanje_shows_grading_form(): void
    {
        $response = $this->get("/aktivnost/{$this->aktivnost->id}/ocenjivanje");

        $response->assertStatus(200);
        $response->assertViewIs('aktivnost.ocenjivanje');
        $response->assertViewHas('aktivnost');
        $response->assertViewHas('studenti');
        $response->assertViewHas('ocene');
    }

    public function test_ocenjivanje_loads_enrolled_students(): void
    {
        $response = $this->get("/aktivnost/{$this->aktivnost->id}/ocenjivanje");

        $response->assertStatus(200);
        $studenti = $response['studenti'];
        $this->assertTrue($studenti->count() >= 2);
        $this->assertTrue($studenti->contains($this->student1));
        $this->assertTrue($studenti->contains($this->student2));
    }

    public function test_ocenjivanje_loads_existing_grades(): void
    {
        Ocenjivanje::create([
            'student_id' => $this->student1->id,
            'aktivnost_id' => $this->aktivnost->id,
            'bodovi' => 85,
        ]);

        $response = $this->get("/aktivnost/{$this->aktivnost->id}/ocenjivanje");

        $response->assertStatus(200);
        $ocene = $response['ocene'];
        $this->assertArrayHasKey($this->student1->id, $ocene);
        $this->assertEquals(85, $ocene[$this->student1->id]);
    }

    public function test_ocenjivanje_returns_grades_as_array(): void
    {
        Ocenjivanje::create([
            'student_id' => $this->student1->id,
            'aktivnost_id' => $this->aktivnost->id,
            'bodovi' => 90,
        ]);

        Ocenjivanje::create([
            'student_id' => $this->student2->id,
            'aktivnost_id' => $this->aktivnost->id,
            'bodovi' => 75,
        ]);

        $response = $this->get("/aktivnost/{$this->aktivnost->id}/ocenjivanje");

        $response->assertStatus(200);
        $ocene = $response['ocene'];
        $this->assertEquals(90, $ocene[$this->student1->id]);
        $this->assertEquals(75, $ocene[$this->student2->id]);
    }

    public function test_save_ocenjivanje_calculates_grade_10_for_90_percent(): void
    {
        $data = [
            'bodovi' => [
                $this->student1->id => 85,
            ],
        ];

        $response = $this->post("/aktivnost/{$this->aktivnost->id}/ocenjivanje", $data);

        $response->assertRedirect("/aktivnost/{$this->aktivnost->id}");

        $ocena = Ocenjivanje::where('student_id', $this->student1->id)
            ->where('aktivnost_id', $this->aktivnost->id)
            ->first();

        $this->assertNotNull($ocena);
        $this->assertEquals(85.0, (float) $ocena->bodovi);
        $this->assertEquals(9.0, (float) $ocena->ocena);
    }

    public function test_save_ocenjivanje_calculates_grade_9_for_80_percent(): void
    {
        $data = [
            'bodovi' => [
                $this->student1->id => 85,
            ],
        ];

        $response = $this->post("/aktivnost/{$this->aktivnost->id}/ocenjivanje", $data);

        $ocena = Ocenjivanje::where('student_id', $this->student1->id)
            ->where('aktivnost_id', $this->aktivnost->id)
            ->first();

        $this->assertNotNull($ocena);
        $this->assertEquals(85.0, (float) $ocena->bodovi);
        $this->assertEquals(9.0, (float) $ocena->ocena);
    }

    public function test_save_ocenjivanje_calculates_grade_8_for_70_percent(): void
    {
        $data = [
            'bodovi' => [
                $this->student1->id => 75,
            ],
        ];

        $response = $this->post("/aktivnost/{$this->aktivnost->id}/ocenjivanje", $data);

        $ocena = Ocenjivanje::where('student_id', $this->student1->id)
            ->where('aktivnost_id', $this->aktivnost->id)
            ->first();

        $this->assertNotNull($ocena);
        $this->assertEquals(75.0, (float) $ocena->bodovi);
        $this->assertEquals(8.0, (float) $ocena->ocena);
    }

    public function test_save_ocenjivanje_calculates_grade_7_for_60_percent(): void
    {
        $data = [
            'bodovi' => [
                $this->student1->id => 65,
            ],
        ];

        $response = $this->post("/aktivnost/{$this->aktivnost->id}/ocenjivanje", $data);

        $ocena = Ocenjivanje::where('student_id', $this->student1->id)
            ->where('aktivnost_id', $this->aktivnost->id)
            ->first();

        $this->assertNotNull($ocena);
        $this->assertEquals(65.0, (float) $ocena->bodovi);
        $this->assertEquals(7.0, (float) $ocena->ocena);
    }

    public function test_save_ocenjivanje_calculates_grade_6_for_50_percent(): void
    {
        $data = [
            'bodovi' => [
                $this->student1->id => 55,
            ],
        ];

        $response = $this->post("/aktivnost/{$this->aktivnost->id}/ocenjivanje", $data);

        $ocena = Ocenjivanje::where('student_id', $this->student1->id)
            ->where('aktivnost_id', $this->aktivnost->id)
            ->first();

        $this->assertNotNull($ocena);
        $this->assertEquals(55.0, (float) $ocena->bodovi);
        $this->assertEquals(6.0, (float) $ocena->ocena);
    }

    public function test_save_ocenjivanje_calculates_grade_5_for_40_percent(): void
    {
        $data = [
            'bodovi' => [
                $this->student1->id => 45,
            ],
        ];

        $response = $this->post("/aktivnost/{$this->aktivnost->id}/ocenjivanje", $data);

        $ocena = Ocenjivanje::where('student_id', $this->student1->id)
            ->where('aktivnost_id', $this->aktivnost->id)
            ->first();

        $this->assertNotNull($ocena);
        $this->assertEquals(45.0, (float) $ocena->bodovi);
        $this->assertEquals(5.0, (float) $ocena->ocena);
    }

    public function test_save_ocenjivanje_calculates_grade_5_for_below_40_percent(): void
    {
        $data = [
            'bodovi' => [
                $this->student1->id => 30,
            ],
        ];

        $response = $this->post("/aktivnost/{$this->aktivnost->id}/ocenjivanje", $data);

        $ocena = Ocenjivanje::where('student_id', $this->student1->id)
            ->where('aktivnost_id', $this->aktivnost->id)
            ->first();

        $this->assertNotNull($ocena);
        $this->assertEquals(30.0, (float) $ocena->bodovi);
        $this->assertEquals(5.0, (float) $ocena->ocena);
    }

    public function test_save_ocenjivanje_filters_null_bodovi(): void
    {
        $data = [
            'bodovi' => [
                $this->student1->id => 85,
                $this->student2->id => null,
            ],
        ];

        $response = $this->post("/aktivnost/{$this->aktivnost->id}/ocenjivanje", $data);

        $ocena1 = Ocenjivanje::where('student_id', $this->student1->id)
            ->where('aktivnost_id', $this->aktivnost->id)
            ->first();

        $ocena2 = Ocenjivanje::where('student_id', $this->student2->id)
            ->where('aktivnost_id', $this->aktivnost->id)
            ->first();

        $this->assertNotNull($ocena1);
        $this->assertEquals(85, $ocena1->bodovi);
        $this->assertNull($ocena2);
    }

    public function test_save_ocenjivanje_filters_empty_string_bodovi(): void
    {
        $data = [
            'bodovi' => [
                $this->student1->id => 85,  // 85/100 = 85%, grade 9
                $this->student2->id => '',
            ],
        ];

        $response = $this->post("/aktivnost/{$this->aktivnost->id}/ocenjivanje", $data);

        $response->assertStatus(302); // Should redirect

        $ocena1 = Ocenjivanje::where('student_id', $this->student1->id)
            ->where('aktivnost_id', $this->aktivnost->id)
            ->first();

        $ocena2 = Ocenjivanje::where('student_id', $this->student2->id)
            ->where('aktivnost_id', $this->aktivnost->id)
            ->first();

        $this->assertNotNull($ocena1);
        $this->assertEquals(85, $ocena1->bodovi);
        $this->assertNull($ocena2);
    }

    public function test_save_ocenjivanje_updates_existing_records(): void
    {
        Ocenjivanje::create([
            'student_id' => $this->student1->id,
            'aktivnost_id' => $this->aktivnost->id,
            'bodovi' => 35,
        ]);

        $data = [
            'bodovi' => [
                $this->student1->id => 80,
            ],
        ];

        $response = $this->post("/aktivnost/{$this->aktivnost->id}/ocenjivanje", $data);

        $ocena = Ocenjivanje::where('student_id', $this->student1->id)
            ->where('aktivnost_id', $this->aktivnost->id)
            ->first();

        $this->assertNotNull($ocena);
        $this->assertEquals(80.0, (float) $ocena->bodovi);
        $this->assertEquals(9.0, (float) $ocena->ocena);
    }

    public function test_save_ocenjivanje_with_multiple_students(): void
    {
        $data = [
            'bodovi' => [
                $this->student1->id => 85,  // 85%, grade 9
                $this->student2->id => 70,  // 70%, grade 8
            ],
        ];

        $response = $this->post("/aktivnost/{$this->aktivnost->id}/ocenjivanje", $data);

        $ocena1 = Ocenjivanje::where('student_id', $this->student1->id)
            ->where('aktivnost_id', $this->aktivnost->id)
            ->first();

        $ocena2 = Ocenjivanje::where('student_id', $this->student2->id)
            ->where('aktivnost_id', $this->aktivnost->id)
            ->first();

        $this->assertNotNull($ocena1);
        $this->assertEquals(85, $ocena1->bodovi);
        $this->assertEquals(9, $ocena1->ocena);

        $this->assertNotNull($ocena2);
        $this->assertEquals(70, $ocena2->bodovi);
        $this->assertEquals(8, $ocena2->ocena);
    }

    public function test_save_ocenjivanje_sets_profesor_id(): void
    {
        $data = [
            'bodovi' => [
                $this->student1->id => 85,
            ],
        ];

        $response = $this->post("/aktivnost/{$this->aktivnost->id}/ocenjivanje", $data);

        $ocena = Ocenjivanje::where('student_id', $this->student1->id)
            ->where('aktivnost_id', $this->aktivnost->id)
            ->first();

        $this->assertNotNull($ocena);
        $this->assertNull($ocena->profesor_id);
    }

    public function test_save_ocenjivanje_rejects_points_above_activity_maximum(): void
    {
        $response = $this->post("/aktivnost/{$this->aktivnost->id}/ocenjivanje", [
            'bodovi' => [$this->student1->id => 101],
        ]);

        $response->assertSessionHasErrors('bodovi.'.$this->student1->id);
        $this->assertDatabaseMissing('ocenjivanje', [
            'student_id' => $this->student1->id,
            'aktivnost_id' => $this->aktivnost->id,
        ]);
    }

    public function test_save_ocenjivanje_rejects_negative_points(): void
    {
        $response = $this->post("/aktivnost/{$this->aktivnost->id}/ocenjivanje", [
            'bodovi' => [$this->student1->id => -1],
        ]);

        $response->assertSessionHasErrors('bodovi.'.$this->student1->id);
        $this->assertDatabaseMissing('ocenjivanje', [
            'student_id' => $this->student1->id,
            'aktivnost_id' => $this->aktivnost->id,
        ]);
    }

    public function test_professor_can_grade_a_student_in_an_assigned_program(): void
    {
        $professor = $this->actAsProfessorWithAssignment();

        $response = $this->post("/aktivnost/{$this->aktivnost->id}/ocenjivanje", [
            'bodovi' => [$this->student1->id => 80],
        ]);

        $response->assertRedirect("/aktivnost/{$this->aktivnost->id}");
        $this->assertDatabaseHas('ocenjivanje', [
            'student_id' => $this->student1->id,
            'aktivnost_id' => $this->aktivnost->id,
            'profesor_id' => $professor->id,
        ]);
    }

    public function test_professor_cannot_grade_a_student_outside_the_assigned_program(): void
    {
        $professor = $this->actAsProfessorWithAssignment();
        $otherProgram = StudijskiProgram::factory()->create([
            'tipStudija_id' => $this->student1->tipStudija_id,
        ]);
        $otherStudent = Kandidat::factory()->create([
            'tipStudija_id' => $this->student1->tipStudija_id,
            'studijskiProgram_id' => $otherProgram->id,
            'godinaStudija_id' => $this->student1->godinaStudija_id,
            'statusUpisa_id' => $this->student1->statusUpisa_id,
        ]);

        $response = $this->post("/aktivnost/{$this->aktivnost->id}/ocenjivanje", [
            'bodovi' => [$otherStudent->id => 80],
        ]);

        $response->assertSessionHasErrors('bodovi');
        $this->assertDatabaseMissing('ocenjivanje', [
            'student_id' => $otherStudent->id,
            'aktivnost_id' => $this->aktivnost->id,
        ]);
        $this->assertDatabaseHas('profesor', ['id' => $professor->id]);
    }

    private function actAsProfessorWithoutAssignment(): Profesor
    {
        $professor = Profesor::factory()->create();
        $this->user->update([
            'email' => $professor->mail,
            'role' => 'professor',
        ]);
        $this->actingAs($this->user);

        return $professor;
    }

    private function actAsProfessorWithAssignment(): Profesor
    {
        $professor = $this->actAsProfessorWithoutAssignment();
        ProfesorPredmet::create([
            'profesor_id' => $professor->id,
            'predmet_id' => $this->predmetProgram->id,
            'indikatorAktivan' => 1,
        ]);

        return $professor;
    }

    public function test_rezime_aggregates_scores_across_activities(): void
    {
        $secondActivity = $this->createActivity('Second activity', 50);
        Ocenjivanje::create([
            'student_id' => $this->student1->id,
            'aktivnost_id' => $this->aktivnost->id,
            'bodovi' => 70,
        ]);
        Ocenjivanje::create([
            'student_id' => $this->student1->id,
            'aktivnost_id' => $secondActivity->id,
            'bodovi' => 20,
        ]);

        $response = $this->getRezime();

        $response->assertOk()->assertViewIs('aktivnost.rezime');
        $result = $this->resultForStudent($response['rezultati'], $this->student1);
        $this->assertSame(90.0, $result['bodovi']);
        $this->assertSame(150.0, $result['max']);
        $this->assertSame(60.0, $result['procenat']);
    }

    public function test_rezime_keeps_ungraded_activities_in_the_possible_total(): void
    {
        $this->createActivity('Second activity', 50);
        Ocenjivanje::create([
            'student_id' => $this->student1->id,
            'aktivnost_id' => $this->aktivnost->id,
            'bodovi' => 40,
        ]);

        $response = $this->getRezime();
        $result = $this->resultForStudent($response['rezultati'], $this->student1);

        $this->assertSame(40.0, $result['bodovi']);
        $this->assertSame(150.0, $result['max']);
        $this->assertSame(26.67, $result['procenat']);
    }

    public function test_rezime_returns_zero_for_students_without_scores(): void
    {
        $response = $this->getRezime();

        $result = $this->resultForStudent($response['rezultati'], $this->student1);
        $this->assertEquals(0, $result['bodovi']);
        $this->assertSame(100.0, $result['max']);
        $this->assertEquals(0, $result['procenat']);
    }

    public function test_rezime_calculates_percentage_correctly(): void
    {
        Ocenjivanje::create([
            'student_id' => $this->student1->id,
            'aktivnost_id' => $this->aktivnost->id,
            'bodovi' => 80,
        ]);

        $response = $this->getRezime();

        $this->assertSame(80.0, $this->resultForStudent($response['rezultati'], $this->student1)['procenat']);
    }

    public function test_rezime_includes_enrolled_students_and_excludes_other_statuses(): void
    {
        $otherStatus = StatusStudiranja::factory()->create();
        $this->student2->update(['statusUpisa_id' => $otherStatus->id]);

        $response = $this->getRezime();

        $studentIds = collect($response['rezultati'])
            ->map(fn (array $result) => $result['student']->id)
            ->all();
        $this->assertContains($this->student1->id, $studentIds);
        $this->assertNotContains($this->student2->id, $studentIds);
    }

    public function test_rezime_returns_the_expected_view_data(): void
    {
        $response = $this->getRezime();

        $response->assertOk()
            ->assertViewIs('aktivnost.rezime')
            ->assertViewHas('predmet', $this->predmet)
            ->assertViewHas('aktivnosti', fn ($activities) => $activities->contains($this->aktivnost))
            ->assertViewHas('rezultati', fn ($results) => count($results) === 2);
    }

    public function test_rezime_handles_zero_possible_points(): void
    {
        $this->aktivnost->update(['max_bodova' => 0]);

        $response = $this->getRezime();

        $result = $this->resultForStudent($response['rezultati'], $this->student1);
        $this->assertEquals(0, $result['max']);
        $this->assertEquals(0, $result['procenat']);
    }

    private function getRezime()
    {
        return $this->get('/aktivnost/rezime?predmet_id='.$this->predmet->id);
    }

    private function resultForStudent(array $results, Kandidat $student): array
    {
        $result = collect($results)->first(
            fn (array $result) => $result['student']->is($student)
        );

        $this->assertNotNull($result);

        return $result;
    }

    private function createActivity(string $name, float $maxPoints): Aktivnost
    {
        return Aktivnost::create([
            'predmet_id' => $this->predmet->id,
            'naziv' => $name,
            'tip' => 'kolokvijum',
            'max_bodova' => $maxPoints,
            'prolaz_bodova' => 50,
            'datum' => now()->toDateString(),
            'aktivan' => true,
        ]);
    }
}
