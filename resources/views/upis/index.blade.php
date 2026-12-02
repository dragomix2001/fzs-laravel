@extends('layouts.layout')
@section('page_heading',"Статус студента")
@section('section')
    <div class="w-full">

        {{--Modal za upis na master studije POCETAK--}}
        <div class="fixed inset-0 z-50 hidden" id="myModal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
            <div class="fixed inset-0 bg-black bg-opacity-50 transition-opacity" data-modal-close="myModal"></div>
            <div class="relative min-h-screen flex items-center justify-center p-4">
                <div class="relative bg-white rounded-lg shadow-xl max-w-lg w-full">
                    <form action="{{"/"}}student/{{ $kandidat->id }}/upisMasterStudija" method="POST">
                        <div class="flex items-center justify-between px-6 py-4 border-b border-secondary-200">
                            <h4 class="text-lg font-semibold text-secondary-900" id="myModalLabel">Упис на мастер студије</h4>
                            <button type="button" class="text-secondary-400 hover:text-secondary-600 text-2xl leading-none" data-modal-close="myModal">&times;</button>
                        </div>
                        <div class="px-6 py-4">
                            {{ csrf_field() }}
                            <input type="hidden" name="kandidat_id" id="kandidat_id" value="{{ $kandidat->id }}">

                            <x-form-select label="Студијски програм" name="StudijskiProgram"
                                           :options="$studijskiProgram->pluck('naziv','id')->toArray()"
                                           :selected="$kandidat->studijskiProgram_id" />
                            <x-form-select label="Школска година уписа" name="SkolskaGodinaUpisa"
                                           :options="$skolskaGodinaUpisa->pluck('naziv','id')->toArray()" />
                        </div>
                        <div class="flex items-center justify-end gap-2 px-6 py-4 border-t border-secondary-200">
                            <x-button variant="secondary-soft" size="md" type="button" data-modal-close="myModal">Затвори</x-button>
                            <x-button variant="success">Изврши упис</x-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        {{--Modal za upis na master studije KRAJ--}}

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

        <x-card variant="primary" class="mt-4">
            <x-slot:header>
                <h3 class="text-lg font-semibold text-white">Статус студија</h3>
            </x-slot:header>
            <h3 class="text-center text-xl">
                <strong>Тренутни статус:
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-secondary-100 text-secondary-800">{{ $kandidat->statusUpisa->naziv }}</span>
                </strong>
            </h3>
            <div class="mt-4">
                @if($kandidat->statusUpisa_id == Config::get('constants.statusi.odustao'))
                    <form action="/student/{{ $kandidat->id }}/status" method="POST">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="statusId" value="{{ Config::get('constants.statusi.upisan') }}">
                        <input type="hidden" name="godinaId" id="godinaPonovnogUpisa" value="0">
                        <div class="mb-4">
                            <label for="skolskaGodinaPonovnogUpisa" class="block text-sm font-medium text-secondary-700 mb-1">Школска година:</label>
                            <select name="skolskaGodinaPonovnogUpisa" id="skolskaGodinaPonovnogUpisa" class="block w-1/3 rounded-lg border-secondary-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">
                                @foreach($skolskaGodinaUpisa as $item)
                                    <option value="{{$item->id}}">{{$item->naziv}}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="inline-flex items-center text-white bg-primary-600 hover:bg-primary-700 px-4 py-2 rounded text-sm font-medium" id="buttonPonovnogUpisa">Упиши са новим бројем индекса</button>
                    </form>
                @else
                    <form action="/student/{{ $kandidat->id }}/status" method="POST" class="inline-block">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="statusId" value="{{ Config::get('constants.statusi.nijeupisan') }}">
                        <input type="hidden" name="godinaId" value="0">
                        <button type="submit" class="inline-flex items-center text-white bg-primary-600 hover:bg-primary-700 px-4 py-2 rounded text-sm font-medium">Врати на статус кандидата</button>
                    </form>
                    @if($kandidat->statusUpisa_id != Config::get('constants.statusi.diplomirao'))
                        <form action="/student/{{ $kandidat->id }}/status" method="POST" class="inline-block ml-2">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="statusId" value="{{ Config::get('constants.statusi.diplomirao') }}">
                            <input type="hidden" name="godinaId" value="0">
                            <button type="submit" class="inline-flex items-center text-white bg-success-600 hover:bg-success-700 px-4 py-2 rounded text-sm font-medium">Дипломирао</button>
                        </form>
                    @endif
                    @if($kandidat->tipStudija_id == 1)
                        <x-button variant="secondary-soft" size="md" type="button" data-modal-open="myModal">
                            Упис на мастер студије
                        </x-button>
                    @endif
                @endif
            </div>
        </x-card>

        <div class="mt-4">
            <x-card variant="primary">
                <x-slot:header>
                    <h3 class="text-lg font-semibold text-white">Година студија</h3>
                </x-slot:header>
                @if(!$masterStudije->isEmpty())
                    <h4 class="text-md font-semibold mb-2">Мастер студије</h4>
                    <x-table>
                        <thead>
                        <tr>
                            <th>Година</th>
                            <th>Покушај</th>
                            <th>Статус</th>
                            <th>Датум уписа</th>
                            <th>Датум промене</th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($masterStudije as $godina)
                            <tr @if($godina->pokusaj > 1) class="bg-warning-50" @else class="bg-primary-50" @endif>
                                <td>{{ $godina->godina }}</td>
                                <td>{{ $godina->pokusaj }}</td>
                                <td>
                                    @if($godina->statusGodine_id == 1)
                                        <span class='inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-success-100 text-success-800'>{{$godina->status?->naziv ?? '-'}}</span>
                                    @elseif($godina->statusGodine_id == 2)
                                        <span class='inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-secondary-100 text-secondary-800'>{{$godina->status?->naziv ?? '-'}}</span>
                                    @elseif($godina->statusGodine_id == 3)
                                        <span class='inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-danger-100 text-danger-800'>{{$godina->status?->naziv ?? '-'}}</span>
                                    @elseif($godina->statusGodine_id == 4)
                                        <span class='inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-warning-100 text-warning-800'>{{$godina->status?->naziv ?? '-'}}</span>
                                    @elseif($godina->statusGodine_id == 5)
                                        <span class='inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-primary-100 text-primary-800'>{{$godina->status?->naziv ?? '-'}}</span>
                                    @elseif($godina->statusGodine_id == 6)
                                        <span class='inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-primary-100 text-primary-800'>{{$godina->status?->naziv ?? '-'}}</span>
                                    @elseif($godina->statusGodine_id == 7)
                                        <span class='inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-primary-100 text-primary-800'>{{$godina->status?->naziv ?? '-'}}</span>
                                    @endif
                                </td>
                                <td>@if(!empty($godina->datumUpisa)){{$godina->datumUpisa->format('d.m.Y.')}}@endif</td>
                                <td>@if(!empty($godina->datumPromene)){{$godina->datumPromene->format('d.m.Y.')}}@endif</td>
                                <td>
                                    <div class="inline-flex gap-1 flex-wrap">
                                        @if($godina->statusGodine_id == 1)
                                            <form action="/student/{{ $kandidat->id }}/ponistiUpis" method="POST" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="upisId" value="{{ $godina->id }}">
                                                <x-button variant="danger" size="xs" type="submit"><i class="fa fa-ban"></i> Поништи упис</x-button>
                                            </form>
                                            <form action="/student/{{ $kandidat->id }}/status" method="POST" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="statusId" value="{{ Config::get('constants.statusi.zavrsio') }}">
                                                <input type="hidden" name="godinaId" value="{{ $godina->id }}">
                                                <x-button variant="primary" size="xs" type="submit"><i class="fa fa-check"></i> Завршио годину</x-button>
                                            </form>
                                        @elseif($godina->statusGodine_id == 3)
                                            <form action="/student/{{ $kandidat->id }}/upisiStudenta" method="POST" class="inline">
                                                @csrf
                                                <input type="hidden" name="godina" value="{{ $godina->godina }}">
                                                <input type="hidden" name="pokusaj" value="{{ $godina->pokusaj }}">
                                                <x-button variant="success" size="xs" type="submit">Уписао годину</x-button>
                                            </form>
                                        @endif

                                        @if($godina->statusGodine_id == Config::get('constants.statusi.zamrzao'))
                                            <form action="/student/{{ $kandidat->id }}/status" method="POST" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="statusId" value="{{ Config::get('constants.statusi.upisan') }}">
                                                <input type="hidden" name="godinaId" value="{{ $godina->id }}">
                                                <button type="submit" class="inline-flex items-center px-2 py-1 bg-primary-600 text-white text-xs font-medium rounded hover:bg-primary-700">Одмрзни годину</button>
                                            </form>
                                        @elseif($godina->statusGodine_id == Config::get('constants.statusi.upisan'))
                                            <form action="/student/{{ $kandidat->id }}/status" method="POST" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="statusId" value="{{ Config::get('constants.statusi.zamrzao') }}">
                                                <input type="hidden" name="godinaId" value="{{ $godina->id }}">
                                                <button type="submit" class="inline-flex items-center px-2 py-1 bg-primary-600 text-white text-xs font-medium rounded hover:bg-primary-700">Замрзни годину</button>
                                            </form>
                                        @endif

                                        @if($godina->pokusaj == 1 && ($godina->statusGodine_id == 1 || $godina->statusGodine_id == 4))
                                            <form action="/student/{{ $kandidat->id }}/obnova" method="POST" class="inline">
                                                @csrf
                                                <input type="hidden" name="godina" value="{{ $godina->godina }}">
                                                <input type="hidden" name="tipStudijaId" value="{{ $godina->tipStudija_id }}">
                                                <x-button variant="warning" size="xs" type="submit">Обнови годину</x-button>
                                            </form>
                                        @elseif($godina->pokusaj > 1)
                                            <form action="/student/{{ $kandidat->id }}/obrisiObnovu" method="POST" class="inline" data-confirm-on-submit="Да ли сте сигурни да желите да обришете податке?">
                                                @csrf
                                                @method('DELETE')
                                                <input type="hidden" name="upisId" value="{{ $godina->id }}">
                                                <x-button variant="danger" size="xs" type="submit"><span class="fa fa-trash" style="margin: 3px"></span></x-button>
                                            </form>
                                        @endif
                                        <x-button variant="warning" size="xs" href="/student/{{ $kandidat->id }}/izmenaGodine">
                                            <span class="fa fa-edit" title="Измена"></span>
                                        </x-button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </x-table>
                @endif

                @if(!$osnovneStudije->isEmpty())
                    <h4 class="text-md font-semibold mb-2 mt-4">Основне студије</h4>
                    <x-table>
                        <thead>
                        <tr>
                            <th>Година</th>
                            <th>Покушај</th>
                            <th>Статус</th>
                            <th>Датум уписа</th>
                            <th>Датум промене</th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($osnovneStudije as $godina)
                            <tr @if($godina->pokusaj > 1) class="bg-warning-50" @else class="bg-primary-50" @endif>
                                <td>{{ $godina->godina }}</td>
                                <td>{{ $godina->pokusaj }}</td>
                                <td>
                                    @if($godina->statusGodine_id == 1)
                                        <span class='inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-success-100 text-success-800'>{{$godina->status?->naziv ?? '-'}}</span>
                                    @elseif($godina->statusGodine_id == 2)
                                        <span class='inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-secondary-100 text-secondary-800'>{{$godina->status?->naziv ?? '-'}}</span>
                                    @elseif($godina->statusGodine_id == 3)
                                        <span class='inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-danger-100 text-danger-800'>{{$godina->status?->naziv ?? '-'}}</span>
                                    @elseif($godina->statusGodine_id == 4)
                                        <span class='inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-warning-100 text-warning-800'>{{$godina->status?->naziv ?? '-'}}</span>
                                    @elseif($godina->statusGodine_id == 5)
                                        <span class='inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-primary-100 text-primary-800'>{{$godina->status?->naziv ?? '-'}}</span>
                                    @elseif($godina->statusGodine_id == 6)
                                        <span class='inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-primary-100 text-primary-800'>{{$godina->status?->naziv ?? '-'}}</span>
                                    @elseif($godina->statusGodine_id == 7)
                                        <span class='inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-primary-100 text-primary-800'>{{$godina->status?->naziv ?? '-'}}</span>
                                    @endif
                                </td>
                                <td>@if(!empty($godina->datumUpisa)){{$godina->datumUpisa->format('d.m.Y.')}}@endif</td>
                                <td>@if(!empty($godina->datumPromene)){{$godina->datumPromene->format('d.m.Y.')}}@endif</td>
                                <td>
                                    <div class="inline-flex gap-1 flex-wrap">
                                        @if($godina->statusGodine_id == 1)
                                            <form action="/student/{{ $kandidat->id }}/ponistiUpis" method="POST" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="upisId" value="{{ $godina->id }}">
                                                <x-button variant="danger" size="xs" type="submit"><i class="fa fa-ban"></i> Поништи упис</x-button>
                                            </form>
                                            <form action="/student/{{ $kandidat->id }}/status" method="POST" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="statusId" value="{{ Config::get('constants.statusi.zavrsio') }}">
                                                <input type="hidden" name="godinaId" value="{{ $godina->id }}">
                                                <x-button variant="primary" size="xs" type="submit"><i class="fa fa-check"></i> Завршио годину</x-button>
                                            </form>
                                        @elseif($godina->statusGodine_id == 3)
                                            <form action="/student/{{ $kandidat->id }}/upisiStudenta" method="POST" class="inline">
                                                @csrf
                                                <input type="hidden" name="godina" value="{{ $godina->godina }}">
                                                <input type="hidden" name="pokusaj" value="{{ $godina->pokusaj }}">
                                                <x-button variant="success" size="xs" type="submit">Уписао годину</x-button>
                                            </form>
                                        @endif

                                        @if($godina->statusGodine_id == Config::get('constants.statusi.zamrzao'))
                                            <form action="/student/{{ $kandidat->id }}/status" method="POST" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="statusId" value="{{ Config::get('constants.statusi.upisan') }}">
                                                <input type="hidden" name="godinaId" value="{{ $godina->id }}">
                                                <button type="submit" class="inline-flex items-center px-2 py-1 bg-primary-600 text-white text-xs font-medium rounded hover:bg-primary-700">Одмрзни годину</button>
                                            </form>
                                        @elseif($godina->statusGodine_id == Config::get('constants.statusi.upisan'))
                                            <form action="/student/{{ $kandidat->id }}/status" method="POST" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="statusId" value="{{ Config::get('constants.statusi.zamrzao') }}">
                                                <input type="hidden" name="godinaId" value="{{ $godina->id }}">
                                                <button type="submit" class="inline-flex items-center px-2 py-1 bg-primary-600 text-white text-xs font-medium rounded hover:bg-primary-700">Замрзни годину</button>
                                            </form>
                                        @endif

                                        @if($godina->pokusaj == 1 && ($godina->statusGodine_id == 1 || $godina->statusGodine_id == 4))
                                            <form action="/student/{{ $kandidat->id }}/obnova" method="POST" class="inline">
                                                @csrf
                                                <input type="hidden" name="godina" value="{{ $godina->godina }}">
                                                <input type="hidden" name="tipStudijaId" value="{{ $godina->tipStudija_id }}">
                                                <x-button variant="warning" size="xs" type="submit">Обнови годину</x-button>
                                            </form>
                                        @elseif($godina->pokusaj > 1)
                                            <form action="/student/{{ $kandidat->id }}/obrisiObnovu" method="POST" class="inline" data-confirm-on-submit="Да ли сте сигурни да желите да обришете податке?">
                                                @csrf
                                                @method('DELETE')
                                                <input type="hidden" name="upisId" value="{{ $godina->id }}">
                                                <x-button variant="danger" size="xs" type="submit"><span class="fa fa-trash" style="margin: 3px"></span></x-button>
                                            </form>
                                        @endif
                                        <x-button variant="warning" size="xs" href="/student/{{ $kandidat->id }}/izmenaGodine">
                                            <span class="fa fa-edit" title="Измена"></span>
                                        </x-button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </x-table>
                @endif
            </x-card>
        </div>
    </div>

@endsection
