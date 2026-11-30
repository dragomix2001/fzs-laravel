<?php

namespace App\Http\Controllers;

use App\DTOs\ZapisnikData;
use App\Http\Requests\DodajStudentaRequest;
use App\Http\Requests\StoreZapisnikRequest;
use App\Models\PolozeniIspiti;
use App\Models\StatusIspita;
use App\Models\ZapisnikOPolaganjuIspita;
use App\Services\IspitService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class IspitController extends Controller
{
    public function __construct(protected IspitService $ispitService)
    {
        $this->middleware(['auth', 'role:admin,professor']);
    }

    public function indexZapisnik(Request $request)
    {
        $data = $this->ispitService->getZapisniciForIndex($request->all());

        return view('ispit.indexZapisnik', $data);
    }

    public function createZapisnik()
    {
        $this->authorize('create', ZapisnikOPolaganjuIspita::class);

        $data = $this->ispitService->getCreateZapisnikData();
        $rok_id = null;
        $predmet_id = null;

        return view('ispit.createZapisnik', array_merge($data, compact('rok_id', 'predmet_id')));
    }

    public function vratiZapisnikPredmet(Request $request)
    {
        return $this->ispitService->getZapisnikPredmetData((int) $request->rokId);
    }

    public function vratiZapisnikStudenti(Request $request)
    {
        return $this->ispitService->getZapisnikStudenti(
            (int) $request->predmet_id,
            (int) $request->rok_id,
            (int) $request->profesor_id
        );
    }

    public function storeZapisnik(StoreZapisnikRequest $request)
    {
        $this->authorize('create', ZapisnikOPolaganjuIspita::class);

        try {
            $data = ZapisnikData::fromRequest($request);
            $this->ispitService->storeZapisnik($data);
        } catch (QueryException $ex) {
            Log::error('Database error in IspitController storeZapisnik: '.$ex->getMessage(), [
                'sql' => $ex->getSql(),
                'bindings' => $ex->getBindings(),
            ]);
            Session::flash('flash-error', 'create');
        }

        return redirect('/zapisnik/');
    }

    public static function deleteZapisnikAndChildren($id)
    {
        app(IspitService::class)->deleteZapisnikWithChildren((int) $id);
    }

    public function deleteZapisnik($id)
    {
        $zapisnik = ZapisnikOPolaganjuIspita::findOrFail($id);
        $this->authorize('delete', $zapisnik);

        $this->ispitService->deleteZapisnik((int) $id);

        return Redirect::back();
    }

    public function pregledZapisnik($zapisnikId)
    {
        $this->authorize('view', ZapisnikOPolaganjuIspita::findOrFail($zapisnikId));

        $data = $this->ispitService->getZapisnikPregled((int) $zapisnikId);

        return view('ispit.pregledZapisnik', $data);
    }

    public function polozeniIspit(Request $request)
    {
        $validated = $request->validate([
            'ispit_id' => ['required', 'array', 'min:1'],
            'ispit_id.*' => ['required', 'integer', 'distinct', 'exists:polozeni_ispiti,id'],
            'ocenaPismeni' => ['sometimes', 'array'],
            'ocenaPismeni.*' => ['nullable', 'integer', 'between:0,100'],
            'ocenaUsmeni' => ['sometimes', 'array'],
            'ocenaUsmeni.*' => ['nullable', 'integer', 'between:0,100'],
            'konacnaOcena' => ['sometimes', 'array'],
            'konacnaOcena.*' => ['nullable', 'integer', 'between:0,10'],
            'brojBodova' => ['sometimes', 'array'],
            'brojBodova.*' => ['nullable', 'integer', 'between:0,100'],
            'statusIspita' => ['sometimes', 'array'],
            'statusIspita.*' => [
                'nullable',
                'integer',
                Rule::in(array_merge([0], StatusIspita::query()->pluck('id')->all())),
            ],
        ]);

        $ispiti = PolozeniIspiti::whereIn('id', $validated['ispit_id'])->get();
        $zapisnikIds = $ispiti->pluck('zapisnik_id')->unique();

        if ($ispiti->contains(fn (PolozeniIspiti $ispit): bool => $ispit->zapisnik_id === null) || $zapisnikIds->count() !== 1) {
            throw ValidationException::withMessages([
                'ispit_id' => 'Сви испити морају припадати истом записнику.',
            ]);
        }

        foreach ($ispiti as $ispit) {
            $this->authorize('update', $ispit);
        }

        $zapisnikId = $this->ispitService->savePolozeniIspiti(
            $validated['ispit_id'],
            $validated['ocenaPismeni'] ?? [],
            $validated['ocenaUsmeni'] ?? [],
            $validated['konacnaOcena'] ?? [],
            $validated['brojBodova'] ?? [],
            $validated['statusIspita'] ?? []
        );

        return redirect('/zapisnik/pregled/'.$zapisnikId);
    }

    public function priznavanjeIspita($id)
    {
        $data = $this->ispitService->getPriznavanjeData((int) $id);

        return view('ispit.priznatiIspiti', $data);
    }

    public function storePriznatiIspiti(Request $request)
    {
        $this->ispitService->storePriznatiIspiti(
            (int) $request->kandidat_id,
            $request->predmetId,
            $request->konacnaOcena ?? []
        );

        return redirect("/prijava/zaStudenta/{$request->kandidat_id}");
    }

    public function deletePriznatIspit($id)
    {
        $this->authorize('delete', PolozeniIspiti::findOrFail($id));

        $kandidatId = $this->ispitService->deletePriznatIspit((int) $id);

        return redirect("/prijava/zaStudenta/{$kandidatId}");
    }

    public function deletePrivremeniIspit($id)
    {
        $this->authorize('delete', PolozeniIspiti::findOrFail($id));

        $this->ispitService->deletePrivremeniIspit((int) $id);

        return Redirect::back();
    }

    public function deletePolozeniIspit($id, Request $request)
    {
        $this->authorize('delete', PolozeniIspiti::findOrFail($id));

        $this->ispitService->deletePolozeniIspit((int) $id, (int) ($request->brisiZapisnik ?? 0));

        return Redirect::back();
    }

    public function pregledZapisnikDelete($zapisnikId, $kandidatId)
    {
        $this->authorize('update', ZapisnikOPolaganjuIspita::findOrFail($zapisnikId));

        $zapisnikDeleted = $this->ispitService->removeStudentFromZapisnik((int) $zapisnikId, (int) $kandidatId);

        if ($zapisnikDeleted) {
            return redirect('/zapisnik');
        }

        return Redirect::back();
    }

    public function dodajStudenta(DodajStudentaRequest $request)
    {
        $zapisnikId = $request->zapisnikId;
        $this->authorize('update', ZapisnikOPolaganjuIspita::findOrFail($zapisnikId));

        try {
            $this->ispitService->addStudentToZapisnik((int) $zapisnikId, $request->odabir);
        } catch (QueryException $ex) {
            Log::error('Database error in IspitController dodajStudenta: '.$ex->getMessage(), [
                'sql' => $ex->getSql(),
                'bindings' => $ex->getBindings(),
            ]);
            Session::flash('flash-error', 'Дошло је до грешке!');
        }

        return redirect('/zapisnik/pregled/'.$zapisnikId);
    }

    public function izmeniPodatke(Request $request)
    {
        $this->authorize('update', ZapisnikOPolaganjuIspita::findOrFail($request->zapisnikId));

        $this->ispitService->updateZapisnikDetails((int) $request->zapisnikId, $request->only(['vreme', 'ucionica', 'datum', 'datum2']));

        return Redirect::back();
    }

    public function arhivaZapisnik()
    {
        $data = $this->ispitService->getArhiviraniZapisnici();

        return view('ispit.arhivaZapisnik', $data);
    }

    public function arhivirajZapisnik($id)
    {
        $zapisnik = ZapisnikOPolaganjuIspita::findOrFail($id);
        $this->authorize('arhiviraj', $zapisnik);

        $this->ispitService->arhivirajZapisnik((int) $id);

        return Redirect::back();
    }

    public function arhivirajZapisnikeZaIspitniRok(Request $requset)
    {
        abort_unless(request()->user()?->hasRole('admin'), 403);

        $this->ispitService->arhivirajZapisnikeZaRok((int) $requset->rok_id);

        return Redirect::back();
    }
}
