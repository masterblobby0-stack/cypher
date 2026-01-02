{{-- resources/views/landing/index.blade.php --}}
@extends('landing.layouts.app')

@section('content')
    {{-- Hero Section --}}
    @include('landing.sections.hero')
    
    {{-- Logos Section --}}
    @include('landing.sections.logos')
    
    {{-- Features Section --}}
    @include('landing.sections.features')
    
    {{-- How It Works --}}
    @include('landing.sections.how-it-works')
    
    {{-- Pricing Section --}}
    @include('landing.sections.pricing')
    
    {{-- Testimonials --}}
    @include('landing.sections.testimonials')
    
    {{-- FAQ Section --}}
    @include('landing.sections.faq')
    
    {{-- CTA Section --}}
    @include('landing.sections.cta')
    
    {{-- Contact Section --}}
    @include('landing.sections.contact')
@endsection