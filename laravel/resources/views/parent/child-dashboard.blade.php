@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h3 class="h5">{{ $student->full_name }} - Details</h3>

    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card bg-light">
                <div class="card-body">
                    <h5 class="card-title">{{ $student->full_name }}</h5>
                    <p class="card-text">{{ $student->student_number }}</p>
                    <p class="card-text"><small>Class: {{ optional($student->user)->grade_level ?? 'N/A' }}</small></p>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between">
                    <h5 class="card-title">Student Information</h5>
                    <small>School: {{ optional($school)->school_name ?? 'N/A' }}</small>
                </div>
                <div class="card-body">
                    <p><strong>Date of Birth:</strong> {{ $student->date_of_birth ? $student->date_of_birth->format('M d, Y') : 'Not specified' }}</p>
                    <p><strong>Gender:</strong> {{ $student->gender ?? 'Not specified' }}</p>
                    <p><strong>Enrollment Date:</strong> {{ $student->enrollment_date ? $student->enrollment_date->format('M d, Y') : 'Not specified' }}</p>
                    <p><strong>Status:</strong> <span class="badge bg-{{ $student->status == 'Active' ? 'success' : 'danger' }}">{{ ucfirst($student->status) }}</span></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabs -->
    <div class="row mt-4">
        <div class="col-md-3">
            <ul class="nav nav-tabs" id="parentTabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active" id="attendance-tab" data-bs-toggle="tab" href="#attendance">Attendance</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="grades-tab" data-bs-toggle="tab" href="#grades">Grades</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="fees-tab" data-bs-toggle="tab" href="#fees">Fees</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="leave-tab" data-bs-toggle="tab" href="#leave">Leave Requests</a>
                </li>
            </ul>
        </div>
        <div class="col-md-9">
            <div class="tab-content">
                <!-- Attendance Tab -->
                <div class="tab-pane fade show active" id="attendance">
                    <h5>Attendance Summary</h5>
                    <p>Present: {{ optional($attendanceData)->present ?? 0 }}</p>
                    <p>Absent: {{ optional($attendanceData)->absent ?? 0 }}</p>
                    <p>Total: {{ optional($attendanceData)->total ?? 0 }}</p>
                    
                    <div class="mt-3">
                        <h6>Attendance History</h6>
                        <div class="table-responsive">
                            <table class="table table-hover small">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach (optional($attendanceData)->attendances ?? collect() as $att)
                                    <tr>
                                        <td>{{ $att->attendance_date->format('M d, Y') }}</td>
                                        <td><span class="badge bg-{{ $att->status == 'Present' ? 'success' : 'danger' }}">{{ ucfirst($att->status) }}</span></td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Grades Tab -->
                <div class="tab-pane fade" id="grades">
                    <h5>Recent Grades</h5>
                    @if (empty($grades))
                    <p>No grades recorded.</p>
                    @else
                    <div class="table-responsive">
                        <table class="table table-hover small">
                            <thead>
                                <tr>
                                    <th>Subject</th>
                                    <th>Grade</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($grades as $grade)
                                <tr>
                                    <td>{{ optional($grade->course)->course_name ?? 'N/A' }}</td>
                                    <td>{{ $grade->letter_grade ?? $grade->grade ?? 'N/A' }}</td>
                                    <td>{{ optional($grade->created_at)->format('M d, Y') }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif
                </div>

                <!-- Fees Tab -->
                <div class="tab-pane fade" id="fees">
                    <h5>Fee Balance</h5>
                    <p>Unpaid: {{ config('app.fee_currency') }} {{ number_format(optional($invoiceData)->totalUnpaid ?? 0, 2) }}</p>
                    <p>Paid: {{ config('app.fee_currency') }} {{ number_format(optional($invoiceData)->totalPaid ?? 0, 2) }}</p>
                    
                    <div class="mt-3">
                        <h6>Invoices</h6>
                        <div class="table-responsive">
                            <table class="table table-hover small">
                                <thead>
                                    <tr>
                                        <th>Invoice #</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Due Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($invoiceData->invoices ?? collect() as $invoice)
                                    <tr>
                                        <td>{{ $invoice->invoice_number }}</td>
                                        <td>{{ number_format($invoice->amount, 2) }}</td>
                                        <td><span class="badge bg-{{ match($invoice->status) { 'unpaid' => 'danger', 'overdue' => 'warning', 'paid' => 'success', default => 'secondary' } }}">{{ ucfirst($invoice->status) }}</span></td>
                                        <td>{{ $invoice->due_date?->format('M d, Y') ?? '—' }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Leave Tab -->
                <div class="tab-pane fade" id="leave">
                    <h5>Leave Requests</h5>
                    @if (empty($leaveRequests))
                    <p>No leave requests.</p>
                    @else
                    <div class="table-responsive">
                        <table class="table table-hover small">
                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th>Status</th>
                                    <th>Dates</th>
                                    <th>Created</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($leaveRequests as $leave)
                                <tr>
                                    <td>{{ $leave->leave_type ?? 'N/A' }}</td>
                                    <td><span class="badge bg-{{ match(strtolower((string)$leave->status)) { 'approved' => 'success', 'rejected' => 'danger', 'pending' => 'warning', default => 'secondary' } }}">{{ ucfirst($leave->status) }}</span></td>
                                    <td>{{ $leave->start_date->format('M d') }} - {{ optional($leave->end_date)->format('M d') }}</td>
                                    <td>{{ optional($leave->created_at)->format('M d, Y') }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection