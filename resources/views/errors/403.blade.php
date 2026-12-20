@extends('errors.minimal')

@php
    $reason = isset($exception) ? trim($exception->getMessage()) : '';
    $description =
        $reason !== '' && $reason !== 'This action is unauthorized.'
            ? $reason
            : "You don't have permission to view this page.";
@endphp

@section('message', "You can't access this page")
@section('description', $description)
