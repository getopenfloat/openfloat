@extends('errors.minimal')

@section('message', 'Please sign in')
@section('description', 'Sign in to your account to continue.')

@section('action-url', route('login'))
@section('action-label', 'Sign in')
