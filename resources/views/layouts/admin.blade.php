{{-- Admin pages: same layout as the site, with the admin links and no footer. --}}
@extends('layouts.app')

@section('navbar')
    <x-navbar home="admin.home" :links="[
        'admin.home' => 'Home',
        'admin.users' => 'Users',
        'admin.listings' => 'Listings',
        'admin.reports' => 'Reports',
        'admin.design' => 'Design',
    ]" />
@endsection

@section('footer')
@endsection
