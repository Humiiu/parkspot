@extends('layouts.app')

@section('title', 'Transaction History')

@section('content')
    @include('components.transaction-history-panel', [
        'routeName' => 'owner.transactions',
        'pageHeading' => 'Transaction History',
        'pageSubtitle' => 'Detailed financial ledger of individual parking transactions separated from summary revenue reports.',
        'secondaryLinkRoute' => 'owner.rekap',
        'secondaryLinkLabel' => 'Back to Revenue Report',
    ])
@endsection
