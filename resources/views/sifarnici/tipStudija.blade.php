<title>Тип студија</title>
@extends('layouts.layout')
@section('page_heading','Тип студија')
@section('section')

    <div class="mb-4">
        <form class="inline-block" method="GET" action="{{"/"}}tipStudija/add">
            <x-button variant="primary">Додавање</x-button>
        </form>
    </div>
    <div class="w-full lg:w-9/12">
        <x-table>
            <thead>
            <th>
                Назив
            </th>
            <th>
                Скраћени назив
            </th>
            <th>
                Акције
            </th>
            </thead>
            @foreach($tipStudija as $tipStudija)
                <tr>
                    <td>{{$tipStudija->naziv}}</td>
                    <td>{{$tipStudija->skrNaziv}}</td>
                    <td>
                        <div class="inline-flex gap-2">
                            <form class="inline-block" action="tipStudija/{{$tipStudija->id}}/edit">
                                <x-button variant="primary" size="sm">Измени</x-button>
                            </form>
                            <form method="POST" class="inline-block" data-confirm-on-submit="Да ли сте сигурни да желите да обришете податке?" action="tipStudija/{{$tipStudija->id}}/delete">
                                @csrf
                                @method('DELETE')
                                <x-button variant="danger" size="sm">Обриши</x-button>
                            </form>
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-table>
    </div>


@endsection
