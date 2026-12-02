<title>Облик наставе</title>
@extends('layouts.layout')
@section('page_heading','Облик наставе')
@section('section')

    <div class="mb-6">
        <form class="inline-block" method="GET" action="{{"/"}}oblikNastave/add">
            <x-button variant="primary" type="submit">Додавање</x-button>
        </form>
    </div>

    <div class="w-full lg:w-9/12">
        <x-table>
            <thead>
            <tr>
                <th>Назив</th>
                <th>Скраћени назив</th>
                <th>Акције</th>
            </tr>
            </thead>
            <tbody>
            @foreach($oblikNastave as $oblikNastave)
                <tr>
                    <td>{{$oblikNastave->naziv}}</td>
                    <td>{{$oblikNastave->skrNaziv}}</td>
                    <td>
                        <div class="inline-flex gap-2">
                            <form class="inline-block" action="oblikNastave/{{$oblikNastave->id}}/edit">
                                <x-button variant="primary" size="sm" type="submit">Измени</x-button>
                            </form>
                            <form method="POST" class="inline-block" data-confirm-on-submit="Да ли сте сигурни да желите да обришете податке?" action="oblikNastave/{{$oblikNastave->id}}/delete">
                                @csrf
                                @method('DELETE')
                                <x-button variant="danger" size="sm" type="submit">Обриши</x-button>
                            </form>
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </x-table>
    </div>


@endsection
