<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        @include('partials.front.styles')

        <title>{{ config('variables.templateName') }} - {{ config('variables.templateSuffix') }}</title>

        @vite('resources/css/app.css')

    </head>