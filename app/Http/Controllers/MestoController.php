<?php

namespace App\Http\Controllers;

use App\Models\Mesto;
use App\Models\Opstina;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;

class MestoController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role:admin'])->only(['add', 'unos', 'edit', 'update', 'delete']);
    }

    public function index()
    {
        $mesto = Mesto::with('opstina')->get();
        $opstina = Opstina::all();

        return view('sifarnici.mesto', compact('mesto', 'opstina'));
    }

    public function unos(Request $request)
    {
        $mesto = new Mesto;

        $mesto->naziv = $request->naziv;
        $mesto->opstina_id = $request->opstina_id;

        $mesto->save();

        return back();
    }

    public function edit(Mesto $mesto)
    {
        $opstina = Opstina::all();

        return view('sifarnici.editMesto', compact('opstina', 'mesto'));
    }

    public function update(Request $request, Mesto $mesto)
    {
        $mesto->naziv = $request->naziv;
        $mesto->opstina_id = $request->opstina_id;

        $mesto->update();

        return Redirect::to('/mesto');
    }

    public function delete(Mesto $mesto)
    {
        $mesto->delete();

        return back();
    }
}
