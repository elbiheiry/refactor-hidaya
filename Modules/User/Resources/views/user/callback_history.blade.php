@extends('admin.layouts.layout')
@section('content')
    <div class="content">
        <div class="page-inner">
            <h4 class="page-title">User Callback History</h4>
            <div class="page-header">
                <ul class="breadcrumbs">
                    <li class="nav-home">
                        <a href="{!! url('admin/dashboard') !!}">
                            <i class="flaticon-home"></i>
                        </a>
                    </li>
                    <li class="separator"><i class="flaticon-right-arrow"></i></li>
                    <li class="nav-item"><a href="{!! route('admin.user.index') !!}">Users</a></li>
                    <li class="separator"><i class="flaticon-right-arrow"></i></li>
                    <li class="nav-item"><a href="#">Callback History</a></li>
                </ul>
            </div>

            <div class="card">
                <div class="card-body">
                    <div class="mb-3">
                        <strong>User:</strong> {{ $user->name ?: '-' }}
                        | <strong>Phone:</strong> {{ $user->phone_code ? '+' . str_replace('+', '', $user->phone_code) : '' }} {{ $user->phone_number }}
                    </div>

                    <div class="table-responsive">
                        <table class="table table-striped table-bordered">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Source</th>
                                    <th>Operator</th>
                                    <th>Status</th>
                                    <th>Reference</th>
                                    <th>Transaction ID</th>
                                    <th>Amount</th>
                                    <th>MSISDN</th>
                                    <th>Created At</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($history as $index => $item)
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td>{{ $item['source'] ?? '-' }}</td>
                                        <td>{{ $item['operator'] ?? '-' }}</td>
                                        <td>{{ $item['status'] ?? '-' }}</td>
                                        <td>{{ $item['reference'] ?? '-' }}</td>
                                        <td>{{ $item['transaction_id'] ?? '-' }}</td>
                                        <td>
                                            @if(!is_null($item['amount']))
                                                {{ $item['amount'] }} {{ $item['currency'] ?? '' }}
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td>{{ $item['msisdn'] ?? '-' }}</td>
                                        <td>{{ optional($item['created_at'])->format('Y-m-d H:i:s') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center">No callback history found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
