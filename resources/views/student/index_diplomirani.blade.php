@extends('layouts.layout')
@section('page_heading',"Дипломирани студенти")
@section('section')
<div class="col-span-12">
    <div id="messages">
        @if (Session::get('flash-error'))
            <div class="rounded-lg bg-danger-50 border border-danger-200 p-4 mb-4" role="alert">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <svg class="h-5 w-5 text-danger-400" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                        </svg>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm font-medium text-danger-800">
                            <strong>Грешка!</strong>
                            @if(Session::get('flash-error') === 'update')
                                Дошло је до грешке при чувању података! Молимо вас покушајте поново.
                            @elseif(Session::get('flash-error') === 'delete')
                                Дошло је до грешке при брисању података! Молимо вас покушајте поново.
                            @elseif(Session::get('flash-error') === 'upis')
                                Дошло је до грешке при упису кандидата! Молимо вас проверите да ли је кандидат уплатио школарину и покушајте поново.
                            @endif
                        </p>
                    </div>
                </div>
            </div>
        @elseif(Session::get('flash-success'))
            <div class="rounded-lg bg-success-50 border border-success-200 p-4 mb-4" role="alert">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <svg class="h-5 w-5 text-success-400" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM3.707 9.293a1 1 0 00-1.414 1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                        </svg>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm font-medium text-success-800">
                            <strong>Успех!</strong>
                            @if(Session::get('flash-success') === 'update')
                                Подаци о кандидату су успешно сачувани.
                            @elseif(Session::get('flash-success') === 'delete')
                                Подаци о кандидату су успешно обрисани.
                            @elseif(Session::get('flash-success') === 'upis')
                                Упис кандидата је успешно извршен.
                            @endif
                        </p>
                    </div>
                </div>
            </div>
        @endif
    </div>
    
    <div class="flex flex-wrap gap-2 mb-4">
        @foreach($tipStudija as $tip)
            <a class="px-3 py-1.5 text-sm font-medium rounded-full {{ Request::input('tipStudijaId') == $tip->id ? 'bg-primary-600 text-white' : 'bg-secondary-100 text-secondary-700 hover:bg-secondary-200' }}" 
               href="?tipStudijaId={{ $tip->id }}">
                {{ $tip->naziv }}
            </a>
        @endforeach
    </div>
    
    @if(!empty(Request::input('tipStudijaId')))
        <div class="flex flex-wrap gap-2 mb-4">
            @foreach($studijskiProgrami as $program)
                <a class="px-3 py-1.5 text-sm font-medium rounded-full {{ Request::input('studijskiProgramId') == $program->id ? 'bg-primary-600 text-white' : 'bg-secondary-100 text-secondary-700 hover:bg-secondary-200' }}" 
                   href="?tipStudijaId={{ Request::input('tipStudijaId') }}&studijskiProgramId={{ $program->id }}">
                    {{ $program->naziv }}
                </a>
            @endforeach
        </div>
    @endif
    
    <hr class="my-4 border-secondary-200">
    <x-table id="tabela" data-datatable>
            <thead>
            <tr>
                <th>Број Индекса</th>
                <th>Име</th>
                <th>Презиме</th>
                <th>ЈМБГ</th>
                <th>Измена</th>
            </tr>
            </thead>
            <tbody>
            @foreach($studenti as $index => $kandidat)
                <tr>
                    <td>{{$kandidat->brojIndeksa}}</td>
                    <td>{{$kandidat->imeKandidata}}</td>
                    <td>{{$kandidat->prezimeKandidata}}</td>
                    <td>{{$kandidat->jmbg}}</td>
                    <td>
                        <div class="flex gap-1 flex-wrap">
<x-button variant="warning" size="xs" href="/student/{{ $kandidat->tipStudija_id == 1 ? 'kandidat' : 'master' }}/{{ $kandidat->id }}/edit" title="Измена">
                                <i class="fas fa-edit"></i>
                            </x-button>
                            <form action="{{ route('kandidat.delete', $kandidat->id) }}" method="POST" class="inline" data-confirm-on-submit="Да ли сте сигурни да желите да обришете податке овог студента?">
                                @csrf
                                @method('DELETE')
                                <x-button variant="danger" size="xs" type="submit" title="Брисање"><i class="fas fa-trash"></i></x-button>
                            </form>
                            <x-button variant="primary" size="xs" href="/student/{{ $kandidat->id }}/upis">
                                Статус
                            </x-button>
                            <x-button variant="primary" size="xs" href="/student/{{ $kandidat->id }}">
                                Испити
                            </x-button>
                            <x-button variant="primary" size="xs" href="/student/{{ $kandidat->id }}">
                                Потврде
                            </x-button>
                            <x-button variant="primary" size="xs" href="/student/{{ $kandidat->id }}">
                                Школарина
                            </x-button>
                            <x-button variant="primary" size="xs" href="/student/{{ $kandidat->id }}">
                                Школарина
                            </x-button>
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </x-table>
    <br>
    <br>
</div>
@endsection
