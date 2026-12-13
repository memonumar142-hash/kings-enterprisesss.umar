@extends('layouts.app')

@section('title', $title)
@section('description', $title.' for Kings Enterprises, Kondhwa Khurd, Pune.')

@section('content')
    <section class="page-hero">
        <div class="container">
            <nav class="breadcrumbs" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">Home</a>
                <x-icon name="chevron-right" />
                <span>{{ $title }}</span>
            </nav>
            <h1>{{ $title }}</h1>
            <p>This page explains how Kings Enterprises handles information and appointments submitted through this website.</p>
        </div>
    </section>

    <section class="section section--warm">
        <div class="container container--narrow">
            <div class="legal-body">
                @foreach ($sections as $section)
                    <h2>{{ $section['heading'] }}</h2>
                    <p>{{ $section['body'] }}</p>
                @endforeach

                <h2>Contact</h2>
                <p>
                    For questions about this page, contact Kings Enterprises at
                    <a href="{{ phone_tel($site->phonePrimary()) }}">{{ $site->phonePrimary() }}</a>,
                    <a href="{{ phone_tel($site->phoneSecondary()) }}">{{ $site->phoneSecondary() }}</a> or
                    <a href="mailto:{{ $site->email() }}">{{ $site->email() }}</a>.
                    The shop address is {{ $site->address() }}
                </p>
            </div>

            <div class="btn-row mt-md">
                <a class="btn btn--outline" href="{{ route('contact') }}">Contact Us</a>
                <a class="btn btn--gold" href="{{ route('appointments.create') }}">Book an Appointment</a>
            </div>
        </div>
    </section>
@endsection
