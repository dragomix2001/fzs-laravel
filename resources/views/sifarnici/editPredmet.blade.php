<title>Измени предмет</title>
@extends('layouts.layout')
@section('page_heading','Измени предмет')
@section('section')

    <div class="max-w-2xl">
        <form method="post" action="{{"/"}}predmet/{{$predmet->id}}">
            {{csrf_field()}}
            {{method_field('PATCH')}}

            <x-card variant="success">
                <x-slot:header>
                    <h3 class="text-lg font-semibold">Измени предмет</h3>
                </x-slot:header>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <x-form-input label="Назив:" name="naziv" type="text" :value="$predmet->naziv" />
                </div>

                <div class="flex gap-2">
                    <x-button variant="primary" type="submit">Измени</x-button>
                </div>
            </x-card>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            for (const [selectId, hiddenId] of [
                ['#tipStudija_id', '#tipStudijaHidden'],
                ['#studijskiProgram_id', '#studijskiProgramHidden'],
                ['#godinaStudija_id', '#godinaStudijaHidden'],
                ['#tipPredmeta_id', '#tipPredmetaHidden'],
            ]) {
                const select = document.querySelector(selectId);
                const selectedValue = document.querySelector(hiddenId);

                if (select && selectedValue) {
                    select.value = selectedValue.value;
                }
            }

            window.initializeDataTable('#tabela');
        });

    </script>

@endsection
