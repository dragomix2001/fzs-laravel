@extends('layouts.layout')
@section('page_heading','Пријава испита')
@section('section')
    <div id="messages">
        @if (Session::get('flash-error'))
            <x-card variant="danger" class="mb-4">
                <x-slot:header>
                    <strong>Грешка!</strong>
                </x-slot:header>
                @if(Session::get('flash-error') === 'update')
                    Дошло је до грешке при чувању података! Молимо вас покушајте поново.
                @elseif(Session::get('flash-error') === 'delete')
                    Дошло је до грешке при брисању података! Молимо вас покушајте поново.
                @elseif(Session::get('flash-error') === 'upis')
                    Дошло је до грешке при упису кандидата! Молимо вас проверите да ли је кандидат уплатио школарину и
                    покушајте поново.
                @endif
            </x-card>
        @endif
    </div>

    @if(auth()->check() && auth()->user()->hasAnyRole(['admin', 'secretary']))
        <x-button variant="primary" size="md" href="/kalendar/createRok/">
            <span class="fa fa-plus"></span> Нови рок
        </x-button>
    @endif

    <div class="mt-4">
        @if(!empty($ispitniRokovi))
            <x-table id="tabela" data-datatable>
                <thead>
                <tr>
                    <th>Основни рок</th>
                    <th>Назив</th>
                    <th>Почетак</th>
                    <th>Крај</th>
                    <th>Тип рока</th>
                    <th>Коментар</th>
                    <th></th>
                </tr>
                </thead>
                @foreach($ispitniRokovi as $rok)
                    <tr>
                        <td>{{$rok->nadredjeniRok?->naziv ?? '-'}}</td>
                        <td>{{$rok->naziv}}</td>
                        <td>{{\Carbon\Carbon::parse($rok->pocetak)->format('d.m.Y.')}}</td>
                        <td>{{\Carbon\Carbon::parse($rok->kraj)->format('d.m.Y.')}}</td>
                        <td>{{\App\Models\AktivniIspitniRokovi::tipRoka($rok->tipRoka_id)}}</td>
                        <td>{{$rok->komentar}}</td>
                        <td>
                            @if(auth()->check() && auth()->user()->hasAnyRole(['admin', 'secretary']))
                                <div class="inline-flex gap-1">
                                    <x-button variant="warning" size="xs" href="/kalendar/editRok/{{ $rok->id }}">
                                        <span class="fa fa-edit" title="Измена"></span>
                                    </x-button>
                                    <form method="POST" action="/kalendar/deleteRok/{{ $rok->id }}" data-confirm-on-submit="Да ли сте сигурни да желите да обришете испитни рок?">
                                        @csrf
                                        @method('DELETE')
                                        <x-button variant="danger" size="xs" type="submit">
                                            <span class="fa fa-trash" title="Брисање"></span>
                                        </x-button>
                                    </form>
                                </div>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-table>
        @endif
    </div>

@endsection
