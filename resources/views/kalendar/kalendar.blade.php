@extends('layouts.layout')
@section('page_heading','Календар')
@section('section')

<div class="w-full lg:w-10/12">
    <x-button variant="primary" size="md" href="/kalendar/indexRok/">
        <span class="fa fa-envelope-square"></span>
        Сви рокови
    </x-button>

    <div class="mt-4">
        <div id='calendar'></div>
    </div>
</div>

@endsection
