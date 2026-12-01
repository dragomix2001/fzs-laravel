@extends('layouts.layout')
@section('page_heading','Календар распореда')
@section('section')

<div class="w-full">
    <h2>Календар часова</h2>

    <form method="GET" action="{{ route('raspored.kalendar') }}" class="mb-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <x-form-select label="Школска година" name="skolska_godina_id"
                           :options="collect(['' => '-- Активна година --'] + $skolskeGodine->pluck('naziv','id')->toArray())->toArray()"
                           :selected="request('skolska_godina_id')"
                           data-submit-on-change />
            <x-form-select label="Студијски програм" name="studijski_program_id"
                           :options="collect(['' => '-- Сви програми --'] + $studijskiProgrami->pluck('naziv','id')->toArray())->toArray()"
                           :selected="request('studijski_program_id')"
                           data-submit-on-change />
        </div>
    </form>

    <x-card>
        <div id="calendar"
             data-calendar-type="schedule"
             data-events-url="{{ route('raspored.kalendar.events') }}"
             data-school-year="{{ request('skolska_godina_id') }}"
             data-study-program="{{ request('studijski_program_id') }}"></div>
    </x-card>
</div>


@endsection
