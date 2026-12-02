@extends('layouts.layout')
@section('page_heading','Додај испите')
@section('section')
    <div class="w-full lg:w-10/12">
        <div class="mb-4">
            <x-button variant="primary" size="md" href="/student/{{ $kandidat->id }}">Назад на студента</x-button>
        </div>
        <div>
            <h4>Подаци о студенту &nbsp;
                <x-button variant="warning" size="xs" href="/student/{{ $kandidat->tipStudija_id == 1 ? 'kandidat' : 'master' }}/{{ $kandidat->id }}/edit">
                    <span class="fa fa-edit" title="Измена"></span>
                </x-button>
            </h4>
            <ul class="divide-y divide-secondary-200 border border-secondary-200 rounded-lg overflow-hidden mt-2">
                <li class="px-4 py-3 bg-white text-sm text-secondary-700">Број Индекса:
                    <strong>{{ $kandidat->brojIndeksa }}</strong>
                </li>
                <li class="px-4 py-3 bg-white text-sm text-secondary-700">Име (име родитеља) презиме:
                    <strong>{{ $kandidat->imeKandidata . " (" . $kandidat->imePrezimeJednogRoditelja . ") " . $kandidat->prezimeKandidata }}</strong>
                </li>
                <li class="px-4 py-3 bg-white text-sm text-secondary-700">ЈМБГ:
                    <strong>{{ $kandidat->jmbg }}</strong>
                </li>
                @if(!empty($kandidat->datumRodjenja))
                    <li class="px-4 py-3 bg-white text-sm text-secondary-700">Датум рођења:
                        <strong>{{ $kandidat->datumRodjenja->format('d.m.Y') }}</strong>
                    </li>
                @endif
            </ul>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4 mt-4">
            <div class="md:col-span-4">
                <label for="addIspitList" class="block text-sm font-medium text-secondary-700 mb-1">Испити</label>
                <select class="auto-combobox block w-full rounded-lg border-secondary-300 shadow-sm focus:border-primary-500 focus:ring-primary-500" id="addIspitList" name="addIspitList">
                    <option value=""></option>
                    @foreach($ispiti as $index => $ispit)
                        <option value="{{$ispit->id}}">{{$ispit->predmet?->naziv ?? '-'}}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-1 flex items-end">
                <input type="button" value="Додај" name="button" id="addIspitButton"
                       class="inline-flex items-center px-4 py-2 bg-success-600 text-white text-sm font-medium rounded hover:bg-success-700 cursor-pointer">
            </div>
            <div class="md:col-span-10 mt-4">
                <form action="{{"/"}}prijava/dodajPolozeneIspite" method="post" data-prevent-enter>
                    {{ csrf_field() }}
                    <input type="hidden" name="kandidat_id" value="{{$kandidat->id}}">
                    <x-table id="tabela">
                        <thead>
                        <tr>
                            <th></th>
                            <th>Назив</th>
                            <th>Оцена</th>
                        </tr>
                        </thead>
                        <tbody id="addIspitTableBody">

                        </tbody>
                    </x-table>
                    <div class="mt-4">
                        <x-button variant="success">Сачувај испите</x-button>
                    </div>
                </form>
            </div>
        </div>
        <div class="mt-4">
            <x-table>
                <thead>
                <tr>
                    <th>Назив</th>
                    <th>Оцена</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @foreach($polozeniIspiti as $ispit)
                    <tr>
                        <td>{{$ispit->predmet?->predmet?->naziv ?? '-'}}</td>
                        <td>{{$ispit->konacnaOcena}}</td>
                        <td>
                            <form action="/deletePrivremeniIspit/{{ $ispit->id }}" method="POST" class="inline" data-confirm-on-submit="Да ли сте сигурни да желите да обришете податке?">
                                @csrf
                                @method('DELETE')
                                <x-button variant="danger" size="xs" type="submit"><span title="Брисање"><i class="fa fa-trash"></i></span></x-button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </x-table>
        </div>
    </div>

@endsection
