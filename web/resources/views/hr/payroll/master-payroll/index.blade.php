@extends('layouts.hr')

@section('title', 'Master Payroll')

@section('hr-content')
    @include('partials.financial-privacy')

    <x-page-toolbar title="Master Payroll" meta="Completed payroll runs as a full Excel register (view or download)">
        <x-slot:actions>
            <a href="{{ route('hr.payroll.index') }}" class="tich-btn tich-btn-secondary">Back to payroll</a>
            <a href="{{ route('hr.payroll.runs.index') }}" class="tich-btn tich-btn-ghost">Payroll runs</a>
        </x-slot:actions>
    </x-page-toolbar>

    <div class="tich-card tich-table-panel tich-mt-8">
        <table class="tich-admin-table">
            <thead>
                <tr>
                    <th>Run</th>
                    <th>Period</th>
                    <th>Staff</th>
                    <th data-financial-col="gross">Gross</th>
                    <th data-financial-col="net">Net</th>
                    <th>Status</th>
                    <th>Approved</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($runs as $run)
                    <tr>
                        <td>{{ $run->run_number }}</td>
                        <td>{{ $run->periodLabel() }}</td>
                        <td>{{ $run->staff_count }}</td>
                        <td data-financial-col="gross"><span class="tich-financial-cell">KES {{ number_format((float) $run->total_gross, 2) }}</span></td>
                        <td data-financial-col="net"><span class="tich-financial-cell">KES {{ number_format((float) $run->total_net, 2) }}</span></td>
                        <td>{{ ucfirst($run->status) }}</td>
                        <td>{{ $run->approved_at?->format('d M Y') ?? '—' }}</td>
                        <td style="white-space: nowrap;">
                            <a href="{{ route('hr.payroll.master-payroll.show', $run) }}" class="tich-btn tich-btn-primary">Open Excel</a>
                            <a href="{{ route('hr.payroll.master-payroll.download', $run) }}" class="tich-btn tich-btn-ghost">Download</a>
                        </td>
                    </tr>
                @empty
                    @include('partials.states.table-empty', [
                        'colspan' => 8,
                        'title' => 'No payroll runs yet',
                        'description' => 'Run and save payroll from Payroll runs to build master registers here.',
                        'icon' => 'inbox',
                    ])
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="tich-mt-4">{{ $runs->links() }}</div>
@endsection