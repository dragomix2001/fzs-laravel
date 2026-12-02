<?php

namespace App\Http\Controllers;

use App\Models\Kandidat;
use App\Models\SkolskaGodUpisa;
use App\Models\StatusGodine;
use App\Models\StudijskiProgram;
use App\Models\TipStudija;
use App\Models\UpisGodine;
use App\Services\UpisService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    private $status;

    public function __construct(protected UpisService $upisService)
    {
        $this->middleware(['auth', 'role:admin,secretary']);

        $this->status = Config::get('constants.statusi');
    }

    public function index(Request $request, $tipStudijaId)
    {
        $godinaStudija = $request->godina;
        if ($godinaStudija == null || $godinaStudija > 4 || $godinaStudija < 1) {
            $godinaStudija = 1;
        }

        $studijskiProgramId = 1;
        if (! empty($request->studijskiProgramId)) {
            $studijskiProgramId = $request->studijskiProgramId;
        }

        if ($tipStudijaId == 1) {

            $studenti = Kandidat::where(['tipStudija_id' => 1, 'statusUpisa_id' => 1, 'godinaStudija_id' => $godinaStudija, 'studijskiProgram_id' => $studijskiProgramId])->get();
            $studijskiProgrami = StudijskiProgram::where(['tipStudija_id' => 1])->get();

            return view('student.indeks')
                ->with('studenti', $studenti)->with('tipStudija', 1)
                ->with('studijskiProgrami', $studijskiProgrami);

        } elseif ($tipStudijaId == 2) {

            $studenti = Kandidat::where(['tipStudija_id' => 2, 'statusUpisa_id' => 1, 'studijskiProgram_id' => $studijskiProgramId])->get();
            $studijskiProgrami = StudijskiProgram::where(['tipStudija_id' => 2])->get();

            return view('student.index_master')->with('studenti', $studenti)
                ->with('tipStudija', 2)
                ->with('studijskiProgrami', $studijskiProgrami);
        }

        return 'Дошло је до неочекиване грешке.';
    }

    // Status studenta
    public function upisStudenta($id)
    {
        $kandidat = Kandidat::findOrFail($id);
        $this->authorize('view', $kandidat);
        $studijskiProgram = StudijskiProgram::where(['tipStudija_id' => 2])->get();
        $skolskaGodinaUpisa = SkolskaGodUpisa::all();
        $osnovneStudije = UpisGodine::where(['kandidat_id' => $id, 'tipStudija_id' => 1])
            ->orderBy('godina', 'asc')
            ->orderBy('pokusaj', 'asc')
            ->get();
        $masterStudije = UpisGodine::where(['kandidat_id' => $id, 'tipStudija_id' => 2])->get();

        $doktorskeStudije = UpisGodine::where(['kandidat_id' => $id, 'tipStudija_id' => 3])->get();

        return view('upis.index', compact('kandidat', 'osnovneStudije', 'masterStudije', 'doktorskeStudije', 'studijskiProgram', 'skolskaGodinaUpisa'));
    }

    public function upisiStudenta($id, Request $request)
    {
        $this->authorize('update', Kandidat::findOrFail($id));

        if (empty($id) || empty($request->godina)) {
            Session::flash('flash-error', 'upis');

            return redirect("student/{$id}/upis");
        }

        $validated = $request->validate([
            'godina' => ['required', 'integer', 'between:1,10'],
            'pokusaj' => ['required', 'integer', 'min:1'],
        ]);
        $upisExists = UpisGodine::where('kandidat_id', $id)
            ->where('godina', $validated['godina'])
            ->where('pokusaj', $validated['pokusaj'])
            ->exists();

        if (! $upisExists) {
            abort(404);
        }

        try {
            $this->upisService->upisiStudentaGodinu($id, $validated['godina'], $validated['pokusaj']);
        } catch (\RuntimeException $e) {
            Session::flash('flash-error', 'upis');
            Session::flash('error', $e->getMessage());

            return redirect("student/{$id}/upis");
        }

        return redirect("student/{$id}/upis");
    }

    public function obnoviGodinu($id, Request $request)
    {
        $kandidat = Kandidat::findOrFail($id);
        $this->authorize('update', $kandidat);

        if (empty($id) || empty($request->godina)) {
            Session::flash('flash-error', 'upis');

            return redirect("student/{$id}/upis");
        }

        $validated = $request->validate([
            'godina' => ['required', 'integer', 'between:1,10'],
            'tipStudijaId' => ['required', 'integer', Rule::in([$kandidat->tipStudija_id])],
        ]);
        $upisExists = UpisGodine::where('kandidat_id', $id)
            ->where('godina', $validated['godina'])
            ->where('tipStudija_id', $validated['tipStudijaId'])
            ->exists();

        if (! $upisExists) {
            abort(404);
        }

        $this->upisService->obnoviGodinu($id, $validated['godina'], $validated['tipStudijaId']);

        return redirect("student/{$id}/upis");
    }

    public function obrisiObnovuGodine($id, Request $request)
    {
        $this->authorize('update', Kandidat::findOrFail($id));

        if (empty($id) || empty($request->upisId)) {
            Session::flash('flash-error', 'upis');

            return redirect("student/{$id}/upis");
        }

        $validated = $request->validate([
            'upisId' => ['required', 'integer', 'exists:upis_godine,id'],
        ]);
        $upis = UpisGodine::where('kandidat_id', $id)->findOrFail($validated['upisId']);
        abort_unless($upis->pokusaj > 1, 403);
        $this->upisService->obrisiObnovuGodine($validated['upisId']);

        return redirect("student/{$id}/upis");
    }

    public function ponistiUpis($id, Request $request)
    {
        $this->authorize('update', Kandidat::findOrFail($id));

        if (empty($id) || empty($request->upisId)) {
            Session::flash('flash-error', 'upis');

            return redirect("student/{$id}/upis");
        }

        $validated = $request->validate([
            'upisId' => ['required', 'integer', 'exists:upis_godine,id'],
        ]);
        UpisGodine::where('kandidat_id', $id)->findOrFail($validated['upisId']);
        $this->upisService->ponistiUpis($validated['upisId']);

        return redirect("student/{$id}/upis");
    }

    public function promeniStatus(Request $request, $id)
    {
        $kandidat = Kandidat::findOrFail($id);
        $this->authorize('update', $kandidat);

        $ponovniUpisGodine = $kandidat->statusUpisa_id == $this->status['odustao']
            && (int) $request->input('statusId') === (int) $this->status['upisan']
                ? SkolskaGodUpisa::pluck('id')->all()
                : [];

        $validated = $request->validate([
            'statusId' => ['required', 'integer', Rule::in(array_values($this->status))],
            'godinaId' => ['required', 'integer', Rule::in(array_merge(
                [0],
                UpisGodine::where('kandidat_id', $id)->pluck('id')->all(),
                $ponovniUpisGodine
            ))],
        ]);

        try {
            $this->upisService->promeniStatus($id, $validated['statusId'], $validated['godinaId'], $this->status);
        } catch (\RuntimeException $e) {
            Session::flash('flash-error', 'upis');
            Session::flash('error', $e->getMessage());

            return Redirect::back();
        }

        return Redirect::back();
    }

    public function masovniUpis(Request $request)
    {
        $validated = $request->validate([
            'odabir' => ['required', 'array', 'min:1'],
            'odabir.*' => ['required', 'integer', 'distinct', 'exists:kandidat,id'],
        ]);

        $kandidati = [];
        foreach ($validated['odabir'] as $kandidatId) {
            $kandidat = Kandidat::findOrFail($kandidatId);
            $this->authorize('update', $kandidat);
            $kandidati[] = $kandidat;
        }

        try {
            foreach ($kandidati as $kandidat) {
                $godina = $kandidat->godinaStudija_id + 1;

                $this->upisService->upisiGodinu($kandidat->id, $godina, $kandidat->skolskaGodinaUpisa_id);
            }
        } catch (\RuntimeException $e) {
            Session::flash('flash-error', 'upis');
            Session::flash('error', $e->getMessage());

            return redirect('/student/index/1');
        }

        return redirect('/student/index/1');
    }

    public function upisMasterStudija(Request $request, $id)
    {
        $kandidat = Kandidat::findOrFail($id);
        $this->authorize('update', $kandidat);
        $validated = $request->validate([
            'kandidat_id' => ['required', 'integer', Rule::in([$kandidat->id])],
            'StudijskiProgram' => ['required', 'integer', 'exists:studijski_program,id'],
            'SkolskaGodinaUpisa' => ['required', 'integer', 'exists:skolska_god_upisa,id'],
        ]);

        try {
            $result = $this->upisService->upisMasterPostojeciKandidat($validated['kandidat_id'], $validated['StudijskiProgram'], $validated['SkolskaGodinaUpisa']);
        } catch (\RuntimeException $e) {
            Session::flash('flash-error', 'upis');
            Session::flash('error', $e->getMessage());

            return Redirect::back();
        }

        if ($result) {
            Session::flash('flash-success', 'upis');

            return redirect("/student/{$result}/upis");
        } else {
            Session::flash('flash-error', 'upis');

            return Redirect::back();
        }

    }

    public function izmenaGodine($id)
    {
        $upisGodine = UpisGodine::with('kandidat')->findOrFail($id);
        $this->authorize('update', $upisGodine->kandidat);
        $statusGodine = StatusGodine::all();
        $skolskaGodina = SkolskaGodUpisa::all();

        return view('upis.edit', compact('upisGodine', 'statusGodine', 'skolskaGodina'));
    }

    public function storeIzmenaGodine(Request $request)
    {
        $validated = $request->validate([
            'id' => ['required', 'integer', 'exists:upis_godine,id'],
            'statusGodine_id' => ['required', 'integer', 'exists:status_godine,id'],
            'skolskaGodina_id' => ['required', 'integer', 'exists:skolska_god_upisa,id'],
            'datumUpisa' => ['nullable', 'date'],
            'datumPromene' => ['nullable', 'date'],
            'datumUpisa_format' => ['nullable', 'string', 'max:20'],
            'datumPromene_format' => ['nullable', 'string', 'max:20'],
        ]);
        $upisGodine = UpisGodine::with('kandidat')->findOrFail($validated['id']);
        $this->authorize('update', $upisGodine->kandidat);

        try {
            $kandidatId = $this->upisService->sacuvajIzmenuGodine(
                $validated['id'],
                $validated['statusGodine_id'],
                $validated['skolskaGodina_id'],
                $validated['datumUpisa'] ?? null,
                $validated['datumUpisa_format'] ?? null,
                $validated['datumPromene'] ?? null,
                $validated['datumPromene_format'] ?? null,
            );
        } catch (\RuntimeException $e) {
            Session::flash('error', $e->getMessage());

            return Redirect::back();
        }

        return redirect("/student/{$kandidatId}/upis");
    }

    public function zamrznutiStudenti()
    {
        $statusZamrzao = Config::get('constants.statusi.zamrzao');
        $studenti = Kandidat::where(['statusUpisa_id' => $statusZamrzao])->get();

        return view('student.index_zamrznuti', compact('studenti'));
    }

    public function diplomiraniStudenti(Request $request)
    {
        $statusDiplomirao = Config::get('constants.statusi.diplomirao');
        $tipStudija = TipStudija::all();
        $studijskiProgrami = StudijskiProgram::where([
            'tipStudija_id' => $request->tipStudijaId,
            'indikatorAktivan' => 1])->get();

        $studenti = Kandidat::where([
            'tipStudija_id' => $request->tipStudijaId,
            'studijskiProgram_id' => $request->studijskiProgramId,
            'statusUpisa_id' => $statusDiplomirao,
        ])->get();

        return view('student.index_diplomirani', compact('studenti', 'tipStudija', 'studijskiProgrami'));
    }

    public function ispisaniStudenti(Request $request)
    {
        $statusIspisan = Config::get('constants.statusi.odustao');
        $tipStudija = TipStudija::all();
        $studijskiProgrami = StudijskiProgram::where([
            'tipStudija_id' => $request->tipStudijaId,
            'indikatorAktivan' => 1])->get();

        $studenti = Kandidat::where([
            'tipStudija_id' => $request->tipStudijaId,
            'studijskiProgram_id' => $request->studijskiProgramId,
            'statusUpisa_id' => $statusIspisan,
        ])->get();

        return view('student.index_ispisani', compact('studenti', 'tipStudija', 'studijskiProgrami'));
    }
}
