<?php

namespace App\Http\Controllers;

use App\Models\NastavnaNedelja;
use App\Models\Prisanstvo;
use App\Services\SubjectTeachingAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PrisustvoController extends Controller
{
    public function __construct(private SubjectTeachingAccess $subjectAccess)
    {
        $this->middleware(['auth', 'role:admin,secretary,professor']);
    }

    public function index(Request $request)
    {
        $validated = $request->validate([
            'predmet' => ['nullable', 'integer', 'exists:predmet,id'],
            'nedelja' => ['nullable', 'integer', 'exists:nastavne_nedelje,id'],
        ]);
        $predmeti = $this->subjectAccess->subjectsFor($request->user());
        $nedelje = NastavnaNedelja::orderBy('redni_broj', 'desc')->get();

        $prisanstva = null;
        if (! empty($validated['predmet'])) {
            $this->ensureSubjectAccess($request, (int) $validated['predmet']);
        }
        if (! empty($validated['predmet']) && ! empty($validated['nedelja'])) {
            $week = NastavnaNedelja::findOrFail($validated['nedelja']);
            $studentIds = $this->subjectAccess
                ->eligibleStudents($request->user(), (int) $validated['predmet'], $week->skolska_godina_id)
                ->select('id');

            $prisanstva = Prisanstvo::where('predmet_id', $validated['predmet'])
                ->where('nastavna_nedelja_id', $validated['nedelja'])
                ->whereIn('student_id', $studentIds)
                ->with('student')
                ->get();
        }

        return view('prisustvo.index', compact('predmeti', 'nedelje', 'prisanstva'));
    }

    public function create(Request $request)
    {
        $validated = $request->validate([
            'predmet' => ['nullable', 'integer', 'exists:predmet,id'],
        ]);
        $predmeti = $this->subjectAccess->subjectsFor($request->user());
        $nedelje = NastavnaNedelja::orderBy('redni_broj', 'desc')->get();

        $studenti = [];
        if (! empty($validated['predmet'])) {
            $subjectId = (int) $validated['predmet'];
            $this->ensureSubjectAccess($request, $subjectId);
            $studenti = $this->subjectAccess->eligibleStudents($request->user(), $subjectId)->get();
        }

        return view('prisustvo.create', compact('predmeti', 'nedelje', 'studenti'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'predmet_id' => ['required', 'integer', 'exists:predmet,id'],
            'nastavna_nedelja_id' => ['required', 'integer', 'exists:nastavne_nedelje,id'],
            'student_ids' => ['present', 'array'],
            'student_ids.*' => ['required', 'integer', 'distinct', 'exists:kandidat,id'],
            'status' => ['sometimes', 'array'],
            'status.*' => ['nullable', Rule::in(['prisutan', 'odsutan', 'opravdan', 'kasnio'])],
            'napomena' => ['sometimes', 'array'],
            'napomena.*' => ['nullable', 'string', 'max:10000'],
        ]);

        $subjectId = (int) $validated['predmet_id'];
        $this->ensureSubjectAccess($request, $subjectId);
        $week = NastavnaNedelja::findOrFail($validated['nastavna_nedelja_id']);

        if (! $this->subjectAccess->hasOfferingInSchoolYear($request->user(), $subjectId, $week->skolska_godina_id)) {
            throw ValidationException::withMessages([
                'nastavna_nedelja_id' => 'Изабрана недеља не припада наставном плану за изабрани предмет.',
            ]);
        }

        $studentIds = $validated['student_ids'];
        if ($this->subjectAccess->eligibleStudents($request->user(), $subjectId, $week->skolska_godina_id)
            ->whereKey($studentIds)
            ->count() !== count($studentIds)) {
            throw ValidationException::withMessages([
                'student_ids' => 'Изабрани студенти нису уписани на изабрани предмет.',
            ]);
        }

        DB::transaction(function () use ($request, $validated, $studentIds, $subjectId, $week): void {
            foreach ($studentIds as $studentId) {
                Prisanstvo::updateOrCreate(
                    [
                        'student_id' => $studentId,
                        'predmet_id' => $subjectId,
                        'nastavna_nedelja_id' => $week->id,
                    ],
                    [
                        'status' => $validated['status'][$studentId] ?? 'odsutan',
                        'napomena' => $validated['napomena'][$studentId] ?? null,
                        'profesor_id' => $request->user()->profesor?->id,
                    ]
                );
            }
        });

        return redirect()->route('prisustvo.index')->with('success', 'Prisustvo uspešno sačuvano');
    }

    public function report(Request $request)
    {
        $validated = $request->validate([
            'predmet_id' => ['required', 'integer', 'exists:predmet,id'],
        ]);
        $subjectId = (int) $validated['predmet_id'];
        $this->ensureSubjectAccess($request, $subjectId);
        $studenti = $this->subjectAccess->eligibleStudents($request->user(), $subjectId)->get();

        $prisanstva = Prisanstvo::where('predmet_id', $subjectId)
            ->whereIn('student_id', $studenti->modelKeys())
            ->with('student', 'nastavnaNedelja')
            ->get()
            ->groupBy('student_id');

        return view('prisustvo.report', compact('studenti', 'prisanstva'));
    }

    private function ensureSubjectAccess(Request $request, int $subjectId): void
    {
        abort_unless($this->subjectAccess->canAccessSubject($request->user(), $subjectId), 403);
    }
}
