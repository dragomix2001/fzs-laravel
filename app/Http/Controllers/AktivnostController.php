<?php

namespace App\Http\Controllers;

use App\Models\Aktivnost;
use App\Models\Ocenjivanje;
use App\Models\Predmet;
use App\Services\SubjectTeachingAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AktivnostController extends Controller
{
    public function __construct(private SubjectTeachingAccess $subjectAccess)
    {
        $this->middleware(['auth', 'role:admin,secretary,professor']);
    }

    public function index(Request $request)
    {
        $query = Aktivnost::with('predmet')->orderBy('datum', 'desc');
        $subjectIds = $this->subjectAccess->subjectIdsFor($request->user());

        if ($subjectIds !== null) {
            $query->whereIn('predmet_id', $subjectIds);
        }

        $aktivnosti = $query->get();

        return view('aktivnost.index', compact('aktivnosti'));
    }

    public function create(Request $request)
    {
        $predmeti = $this->subjectAccess->subjectsFor($request->user());

        return view('aktivnost.create', compact('predmeti'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'predmet_id' => ['required', 'integer', 'exists:predmet,id'],
            'naziv' => ['required', 'string', 'max:255'],
            'tip' => ['required', Rule::in(['kolokvijum', 'seminarski', 'projekat', 'prakticni', 'usmeni'])],
            'max_bodova' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:999.99'],
            'prolaz_bodova' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999.99', 'lte:max_bodova'],
            'datum' => ['required', 'date'],
            'vreme_pocetka' => ['nullable', 'date_format:H:i'],
            'ucionica' => ['nullable', 'string', 'max:255'],
            'napomena' => ['nullable', 'string', 'max:10000'],
            'aktivan' => ['sometimes', 'boolean'],
        ]);

        $this->ensureSubjectAccess($request, (int) $validated['predmet_id']);
        Aktivnost::create($validated);

        return redirect()->route('aktivnost.index')->with('success', 'Аktivnost креирана');
    }

    public function show(Request $request, Aktivnost $aktivnost)
    {
        $this->ensureSubjectAccess($request, $aktivnost->predmet_id);
        $studentIds = $this->subjectAccess
            ->eligibleStudents($request->user(), $aktivnost->predmet_id)
            ->select('id');

        $ocene = Ocenjivanje::where('aktivnost_id', $aktivnost->id)
            ->whereIn('student_id', $studentIds)
            ->with('student')
            ->get();

        return view('aktivnost.show', compact('aktivnost', 'ocene'));
    }

    public function ocenjivanje(Request $request, Aktivnost $aktivnost)
    {
        $this->ensureSubjectAccess($request, $aktivnost->predmet_id);
        $studenti = $this->subjectAccess->eligibleStudents($request->user(), $aktivnost->predmet_id)->get();
        $studentIds = $studenti->modelKeys();
        $ocene = Ocenjivanje::where('aktivnost_id', $aktivnost->id)
            ->whereIn('student_id', $studentIds)
            ->pluck('bodovi', 'student_id')
            ->toArray();

        return view('aktivnost.ocenjivanje', compact('aktivnost', 'studenti', 'ocene'));
    }

    public function saveOcenjivanje(Request $request, Aktivnost $aktivnost)
    {
        $this->ensureSubjectAccess($request, $aktivnost->predmet_id);

        $validated = $request->validate([
            'bodovi' => ['required', 'array'],
            'bodovi.*' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:'.$aktivnost->max_bodova],
        ]);

        $studentIds = [];
        foreach (array_keys($validated['bodovi']) as $studentId) {
            $parsedId = filter_var($studentId, FILTER_VALIDATE_INT);
            if ($parsedId === false || $parsedId < 1) {
                throw ValidationException::withMessages([
                    'bodovi' => 'Изабрани студенти нису уписани на изабрани предмет.',
                ]);
            }

            $studentIds[] = $parsedId;
        }

        if ($this->subjectAccess->eligibleStudents($request->user(), $aktivnost->predmet_id)
            ->whereKey($studentIds)
            ->count() !== count($studentIds)) {
            throw ValidationException::withMessages([
                'bodovi' => 'Изабрани студенти нису уписани на изабрани предмет.',
            ]);
        }

        DB::transaction(function () use ($request, $validated, $aktivnost): void {
            foreach ($validated['bodovi'] as $studentId => $bodovi) {
                if ($bodovi !== null && $bodovi !== '') {
                    Ocenjivanje::updateOrCreate(
                        [
                            'student_id' => $studentId,
                            'aktivnost_id' => $aktivnost->id,
                        ],
                        [
                            'bodovi' => $bodovi,
                            'ocena' => $this->izracunajOcenu($bodovi, $aktivnost->max_bodova),
                            'profesor_id' => $request->user()->profesor?->id,
                        ]
                    );
                }
            }
        });

        return redirect()->route('aktivnost.show', $aktivnost->id)->with('success', 'Оцењивање сачувано');
    }

    private function ensureSubjectAccess(Request $request, int $subjectId): void
    {
        abort_unless($this->subjectAccess->canAccessSubject($request->user(), $subjectId), 403);
    }

    private function izracunajOcenu($bodovi, $maxBodova)
    {
        $procenat = ($bodovi / $maxBodova) * 100;

        if ($procenat >= 90) {
            return 10;
        }
        if ($procenat >= 80) {
            return 9;
        }
        if ($procenat >= 70) {
            return 8;
        }
        if ($procenat >= 60) {
            return 7;
        }
        if ($procenat >= 50) {
            return 6;
        }
        if ($procenat >= 40) {
            return 5;
        }

        return 5;
    }

    public function rezime(Request $request)
    {
        $validated = $request->validate([
            'predmet_id' => ['required', 'integer', 'exists:predmet,id'],
        ]);
        $predmetId = (int) $validated['predmet_id'];
        $this->ensureSubjectAccess($request, $predmetId);

        $predmet = Predmet::findOrFail($predmetId);
        $aktivnosti = Aktivnost::where('predmet_id', $predmetId)->get();
        $studenti = $this->subjectAccess->eligibleStudents($request->user(), $predmetId)->get();

        $rezultati = [];
        foreach ($studenti as $student) {
            $ukupnoBodova = 0;
            $ukupnoMax = 0;

            foreach ($aktivnosti as $aktivnost) {
                $ocena = Ocenjivanje::where('student_id', $student->id)
                    ->where('aktivnost_id', $aktivnost->id)
                    ->first();

                if ($ocena && $ocena->bodovi) {
                    $ukupnoBodova += $ocena->bodovi;
                }
                $ukupnoMax += $aktivnost->max_bodova;
            }

            $rezultati[] = [
                'student' => $student,
                'bodovi' => $ukupnoBodova,
                'max' => $ukupnoMax,
                'procenat' => $ukupnoMax > 0 ? round(($ukupnoBodova / $ukupnoMax) * 100, 2) : 0,
            ];
        }

        return view('aktivnost.rezime', compact('predmet', 'aktivnosti', 'rezultati'));
    }
}
