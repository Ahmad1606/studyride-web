@extends('layouts.admin')

@section('title', 'User Details')
@section('page-title', 'User Details')

@section('content')

@php
    $isStudent = $user->UserRole === 'student';
    $isActive  = $user->AccountStatus !== 'Inactive';
    $roleLabel = $isStudent ? 'Student' : 'Bus Driver';
    // $canDelete comes from the controller (User::canBeDeleted()).
@endphp

<div class="container-fluid px-0">

    {{-- ==========================================================
         BACK + FLASH MESSAGES
    =========================================================== --}}

    <div class="mb-3">
        <a href="{{ route('users.index', ['role' => $user->UserRole]) }}" class="back-button">
            <i class="bi bi-arrow-left"></i>
            Back to {{ $isStudent ? 'Students' : 'Bus Drivers' }}
        </a>
    </div>

    @foreach (['success' => ['alert-success', 'bi-check-circle'], 'warning' => ['alert-warning', 'bi-exclamation-triangle'], 'error' => ['alert-danger', 'bi-exclamation-circle']] as $key => $style)
        @if(session($key))
            <div class="alert {{ $style[0] }} alert-dismissible fade show ud-alert" role="alert">
                <i class="bi {{ $style[1] }} me-2"></i>
                {{ session($key) }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
    @endforeach


    {{-- ==========================================================
         SUMMARY HEADER
    =========================================================== --}}

    <div class="detail-card summary-header mb-4">

        <div>
            <div class="role-label">{{ $roleLabel }}</div>
            <h3>{{ $user->UserName }}</h3>
            <div class="summary-sub">
                {{ $user->UserEmail }}
                @if($isStudent && $user->UserMatricNo)
                    <span class="mx-1">&middot;</span>
                    {{ $user->UserMatricNo }}
                @endif
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2">
            @if($isActive)
                <span class="status-badge active">
                    <span class="status-dot"></span>
                    Active
                </span>
            @else
                <span class="status-badge inactive">
                    <span class="status-dot"></span>
                    Deactivated
                </span>
            @endif
        </div>

    </div>


    <div class="row g-4">

        {{-- ==========================================================
             LEFT: ACCOUNT INFORMATION + ACTIVITY
        =========================================================== --}}

        <div class="col-lg-8">

            <div class="detail-card mb-4">

                <div class="detail-card-header">
                    <h4>Account Information</h4>
                </div>

                <div class="information-section">

                    <div class="information-row">
                        <div class="information-label"><i class="bi bi-person"></i> Full Name</div>
                        <div class="information-value">{{ $user->UserName }}</div>
                    </div>

                    @if($isStudent)
                        <div class="information-row">
                            <div class="information-label"><i class="bi bi-card-text"></i> Matric Number</div>
                            <div class="information-value">{{ $user->UserMatricNo ?? 'Not provided' }}</div>
                        </div>
                    @endif

                    <div class="information-row">
                        <div class="information-label"><i class="bi bi-envelope"></i> Email Address</div>
                        <div class="information-value">{{ $user->UserEmail }}</div>
                    </div>

                    <div class="information-row">
                        <div class="information-label"><i class="bi bi-telephone"></i> Contact Number</div>
                        <div class="information-value">{{ $user->UserContact ?? 'Not provided' }}</div>
                    </div>

                    <div class="information-row">
                        <div class="information-label"><i class="bi bi-person-badge"></i> Role</div>
                        <div class="information-value">{{ $roleLabel }}</div>
                    </div>

                    <div class="information-row">
                        <div class="information-label"><i class="bi bi-calendar3"></i> Joined On</div>
                        <div class="information-value">
                            {{ $user->created_at ? $user->created_at->format('d M Y, h:i A') : '-' }}
                        </div>
                    </div>

                </div>

            </div>


            {{-- Activity --}}
            <div class="detail-card">

                <div class="detail-card-header">
                    <h4>{{ $isStudent ? 'Riding Activity' : 'Driving Activity' }}</h4>
                </div>

                <div class="p-3 p-md-4">

                    <div class="ud-stats mb-3">
                        @if($isStudent)
                            <div class="ud-stat">
                                <div class="ud-stat-num">{{ $activity['rides'] }}</div>
                                <div class="ud-stat-label">Rides</div>
                            </div>
                            <div class="ud-stat">
                                <div class="ud-stat-num">{{ $activity['rides_30'] }}</div>
                                <div class="ud-stat-label">Last 30 days</div>
                            </div>
                            <div class="ud-stat">
                                <div class="ud-stat-num">{{ $activity['reports'] }}</div>
                                <div class="ud-stat-label">Reports & feedback</div>
                            </div>
                            <div class="ud-stat">
                                <div class="ud-stat-num">
                                    @if($activity['avg_rating'] !== null)
                                        <i class="bi bi-star-fill text-warning"></i> {{ $activity['avg_rating'] }}
                                    @else
                                        -
                                    @endif
                                </div>
                                <div class="ud-stat-label">Avg rating given</div>
                            </div>
                        @else
                            <div class="ud-stat">
                                <div class="ud-stat-num">{{ $activity['trips'] }}</div>
                                <div class="ud-stat-label">Trips driven</div>
                            </div>
                            <div class="ud-stat">
                                <div class="ud-stat-num">{{ $activity['trips_30'] }}</div>
                                <div class="ud-stat-label">Last 30 days</div>
                            </div>
                            <div class="ud-stat">
                                <div class="ud-stat-num">{{ $activity['on_trip'] ? 'Yes' : 'No' }}</div>
                                <div class="ud-stat-label">On a trip now</div>
                            </div>
                        @endif
                    </div>

                    @if($isStudent)

                        @if($recentRides->isEmpty())
                            <p class="text-muted mb-0">No rides yet.</p>
                        @else
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>Checked in</th>
                                            <th>Bus</th>
                                            <th>Schedule</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($recentRides as $ride)
                                            @php $schedule = $ride->operation?->schedule; @endphp
                                            <tr>
                                                <td>{{ $ride->CheckInTime?->format('d M Y, h:i A') ?? '-' }}</td>
                                                <td>{{ $ride->operation?->bus?->BusPlateNo ?? '-' }}</td>
                                                <td>
                                                    {{ $schedule
                                                        ? $schedule->Day . ' ' . ($schedule->StartTime?->format('H:i') ?? '')
                                                        : '-' }}
                                                </td>
                                                <td>{{ $ride->CheckInStatus }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <p class="text-muted small mt-2 mb-0">The {{ $recentRides->count() }} most recent rides.</p>
                        @endif

                    @else

                        <p class="text-muted mb-0">
                            Assignments, ratings and the current trip are in
                            <a href="{{ route('drivers.index', ['search' => $user->UserEmail]) }}">Manage Bus Driver</a>.
                        </p>

                    @endif

                </div>

            </div>

        </div>


        {{-- ==========================================================
             RIGHT: ACTIONS
        =========================================================== --}}

        <div class="col-lg-4">

            <div class="detail-card">

                <div class="detail-card-header">
                    <h4>Actions</h4>
                </div>

                <div class="actions-section">

                    {{-- Account access --}}
                    <div class="action-group">

                        <div class="action-group-title">Account Access</div>

                        @if($isActive)

                            <p class="action-note">
                                The {{ strtolower($roleLabel) }} can sign in to the StudyRide app.
                            </p>

                            <form action="{{ route('users.deactivate', $user->UserID) }}" method="POST">
                                @csrf
                                <button type="submit"
                                        class="btn-action-full outline-secondary"
                                        onclick="return confirm('Deactivate {{ addslashes($user->UserName) }}?\n\nThey will be signed out and cannot use the StudyRide app until reactivated.')">
                                    <i class="bi bi-slash-circle"></i>
                                    Deactivate Account
                                </button>
                            </form>

                        @else

                            <p class="action-note">
                                This account is deactivated and cannot sign in to the StudyRide app.
                            </p>

                            <form action="{{ route('users.activate', $user->UserID) }}" method="POST">
                                @csrf
                                <button type="submit"
                                        class="btn-action-full activate"
                                        onclick="return confirm('Activate {{ addslashes($user->UserName) }}?')">
                                    <i class="bi bi-check-circle"></i>
                                    Activate Account
                                </button>
                            </form>

                        @endif

                    </div>


                    {{-- Password (forgot password) --}}
                    <div class="action-group">

                        <div class="action-group-title">Password</div>

                        <p class="action-note">
                            Forgot their password? Set a new one and give it to them in person.
                            @if($isStudent)
                                Students can also sign in with their UMPSA Google account.
                            @endif
                        </p>

                        <button type="button"
                                class="btn-action-full outline-secondary"
                                data-bs-toggle="modal"
                                data-bs-target="#resetPasswordModal">
                            <i class="bi bi-key"></i>
                            Reset Password
                        </button>

                    </div>


                    {{-- Danger zone --}}
                    <div class="action-group mb-0">

                        <div class="action-group-title text-danger">Danger Zone</div>

                        @if($isStudent && $canDelete)

                            <p class="action-note">
                                This student has no rides or reports, so the account can be deleted.
                            </p>

                            <form action="{{ route('users.destroy', $user->UserID) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="btn-action-full danger"
                                        onclick="return confirm('Permanently delete {{ addslashes($user->UserName) }}?\n\nThis cannot be undone.')">
                                    <i class="bi bi-trash"></i>
                                    Delete Student Account
                                </button>
                            </form>

                        @elseif($isStudent)

                            <p class="action-note">
                                This student has {{ $activity['rides'] }} ride(s) and {{ $activity['reports'] }} report(s)
                                in the trip records, so the account is kept. Deactivate it instead.
                            </p>

                        @else

                            <p class="action-note">
                                Bus driver accounts are deleted in
                                <a href="{{ route('drivers.index') }}">Manage Bus Driver</a>.
                            </p>

                        @endif

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>

{{-- ==========================================================
     RESET PASSWORD MODAL
=========================================================== --}}

<div class="modal fade" id="resetPasswordModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('users.password.reset', $user->UserID) }}" class="modal-content">
            @csrf

            <div class="modal-header">
                <h5 class="modal-title">Reset password for {{ $user->UserName }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">

                <p class="text-muted small">
                    They will be signed out of the StudyRide app and must sign in with this new password.
                </p>

                <div class="mb-3">
                    <label class="form-label">New password</label>
                    <input type="password"
                           name="NewPassword"
                           class="form-control @error('NewPassword', 'resetPassword') is-invalid @enderror"
                           minlength="8"
                           required
                           autocomplete="new-password">
                    @error('NewPassword', 'resetPassword')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="form-text">At least 8 characters.</div>
                </div>

                <div>
                    <label class="form-label">Confirm new password</label>
                    <input type="password"
                           name="NewPassword_confirmation"
                           class="form-control"
                           minlength="8"
                           required
                           autocomplete="new-password">
                </div>

            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-key me-1"></i>
                    Reset Password
                </button>
            </div>
        </form>
    </div>
</div>

@if($errors->resetPassword->any())
    @push('scripts')
        <script>
            // Validation failed: show the form again with the message.
            document.addEventListener('DOMContentLoaded', function () {
                new bootstrap.Modal(document.getElementById('resetPasswordModal')).show();
            });
        </script>
    @endpush
@endif


@push('styles')

<style>

    .ud-alert {
        font-size: 13px;
        border-radius: 10px;
    }


    /* Back */

    .back-button {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: #4B5A70;
        text-decoration: none;
        font-size: 13px;
        font-weight: 500;
    }

    .back-button:hover {
        color: #08BBD0;
    }


    /* Cards */

    .detail-card {
        background: #ffffff;
        border: 1px solid #e7ebef;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(23, 37, 58, 0.04);
        overflow: hidden;
    }

    .detail-card-header {
        padding: 16px 22px;
        border-bottom: 1px solid #edf0f3;
    }

    .detail-card-header h4 {
        margin: 0;
        color: #17253A;
        font-size: 15px;
        font-weight: 700;
    }


    /* Summary header */

    .summary-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
        padding: 20px 24px;
    }

    .summary-header h3 {
        margin: 6px 0 4px;
        color: #17253A;
        font-size: 20px;
        font-weight: 700;
    }

    .summary-sub {
        color: #8994A5;
        font-size: 13px;
    }

    .role-label {
        display: inline-block;
        color: #2C7C96;
        background: #edf7f9;
        padding: 3px 9px;
        border-radius: 15px;
        font-size: 11px;
        font-weight: 600;
    }


    /* Information rows */

    .information-section {
        padding: 4px 22px;
    }

    .information-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        padding: 14px 0;
        border-bottom: 1px solid #edf0f3;
    }

    .information-row:last-child {
        border-bottom: none;
    }

    .information-label {
        display: flex;
        align-items: center;
        gap: 9px;
        color: #8994A5;
        font-size: 13px;
    }

    .information-label i {
        font-size: 15px;
    }

    .information-value {
        color: #17253A;
        font-size: 13px;
        font-weight: 600;
        text-align: right;
        word-break: break-word;
    }


    /* Status badges */

    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 6px 11px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    .status-badge.active   { color: #198754; background: rgba(25, 135, 84, 0.10); }
    .status-badge.inactive { color: #6c757d; background: #eef0f2; }

    .status-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: currentColor;
    }


    /* Activity stats */

    .ud-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
        gap: 12px;
    }

    .ud-stat {
        background: #f7f9fb;
        border-radius: 12px;
        padding: 12px 14px;
    }

    .ud-stat-num {
        font-size: 20px;
        font-weight: 700;
        color: #17253a;
    }

    .ud-stat-label {
        font-size: 12px;
        color: #6c757d;
    }


    /* Actions */

    .actions-section {
        padding: 18px 22px;
    }

    .action-group {
        margin-bottom: 20px;
        padding-bottom: 18px;
        border-bottom: 1px solid #edf0f3;
    }

    .action-group.mb-0 {
        padding-bottom: 0;
        border-bottom: none;
    }

    .action-group-title {
        margin-bottom: 8px;
        color: #17253A;
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }

    .action-note {
        margin-bottom: 10px;
        color: #8994A5;
        font-size: 12px;
        line-height: 1.5;
    }

    .action-note a {
        color: #08A3B5;
        font-weight: 600;
    }

    .btn-action-full {
        width: 100%;
        height: 40px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 0 14px;
        border-radius: 8px;
        border: 1px solid transparent;
        font-size: 13px;
        font-weight: 600;
        white-space: nowrap;
        transition: all 0.2s ease;
    }

    .btn-action-full:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    .btn-action-full.activate {
        background: #ffffff;
        color: #198754;
        border-color: rgba(25, 135, 84, 0.4);
    }

    .btn-action-full.activate:hover {
        background: #198754;
        color: #ffffff;
    }

    .btn-action-full.outline-secondary {
        background: #ffffff;
        color: #4B5A70;
        border-color: #dfe5eb;
    }

    .btn-action-full.outline-secondary:hover {
        background: #6c757d;
        border-color: #6c757d;
        color: #ffffff;
    }

    .btn-action-full.danger {
        background: rgba(220, 53, 69, 0.08);
        color: #dc3545;
    }

    .btn-action-full.danger:hover {
        background: #dc3545;
        color: #ffffff;
    }


    /* Responsive */

    @media (max-width: 768px) {

        .information-row {
            flex-direction: column;
            align-items: flex-start;
            gap: 4px;
        }

        .information-value {
            text-align: left;
        }

    }

</style>

@endpush

@endsection