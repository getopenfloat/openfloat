@extends('errors.minimal')

@section('message', 'Your session expired')
@section('description', 'Go back and refresh the page before trying again.')

@section('action-url', route('login'))
@section('action-label', 'Sign in')
