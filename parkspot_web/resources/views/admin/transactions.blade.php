@extends('layouts.app')

@section('title', 'Transaction History')

@section('content')
    @include('components.transaction-history-panel', [
        'routeName' => 'admin.transactions',
        'pageHeading' => 'Transaction History',
        'pageSubtitle' => 'Dedicated ledger of parking entries, bookings, payments, and check-outs across all locations.',
        'secondaryLinkRoute' => 'admin.logs',
        'secondaryLinkLabel' => 'View System Activity Log',
    ])
@endsection
