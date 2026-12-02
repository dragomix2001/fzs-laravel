<title>Година студија</title>
@extends('layouts.layout')
@section('page_heading','Година студија')
@section('section')

    <div class="mb-6">
        <form class="inline-block" method="GET" action="{{"/"}}godinaStudija/add">
            <x-button variant="primary" type="submit">Додавање</x-button>
        </form>
    </div>

    <div class="w-full lg:w-9/12">
        <x-table>
            <thead>
            <tr>
                <th>Назив</th>
                <th>Римски</th>
                <th>Назив у падежу</th>
                <th>Акције</th>
            </tr>
            </thead>
            <tbody>
            @foreach($godinaStudija as $godinaStudija)
                <tr>
                    <td>{{$godinaStudija->naziv}}</td>
                    <td>{{$godinaStudija->nazivRimski}}</td>
                    <td>{{$godinaStudija->nazivSlovimaUPadezu}}</td>
                    <td>
                        <div class="inline-flex gap-2">
                            <form class="inline-block" action="godinaStudija/{{$godinaStudija->id}}/edit">
                                <x-button variant="primary" size="sm" type="submit">Измени</x-button>
                            </form>
                            <form method="POST" class="inline-block" data-confirm-on-submit="Да ли сте сигурни да желите да обришете податке?" action="godinaStudija/{{$godinaStudija->id}}/delete">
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
