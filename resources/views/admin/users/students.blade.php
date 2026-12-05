<div class="user-card">

    {{-- ==========================================================
         HEADER
    =========================================================== --}}

    <div class="user-card-header">
        <div>
            <h4>Student Accounts</h4>
            <p>Review student registrations and manage their account access.</p>
        </div>
    </div>


    {{-- ==========================================================
         SEARCH & FILTERS
    =========================================================== --}}

    <div class="toolbar">

        <form action="{{ route('users.index') }}" method="GET" class="row g-2 align-items-end">

            <input type="hidden" name="role" value="student">

            <div class="col-lg-5 col-md-12">
                <label class="form-label">Search</label>
                <div class="search-box">
                    <i class="bi bi-search"></i>
                    <input type="text"
                           name="search"
                           value="{{ $search }}"
                           class="form-control"
                           placeholder="Name, matric number, email or contact"
                           autocomplete="off">
                </div>
            </div>

            <div class="col-lg-2 col-md-4">
                <label class="form-label">Verification</label>
                <select name="verification" class="form-select">
                    <option value="">All</option>
                    <option value="unverified" {{ $verification === 'unverified' ? 'selected' : '' }}>Pending</option>
                    <option value="verified" {{ $verification === 'verified' ? 'selected' : '' }}>Verified</option>
                </select>
            </div>

            <div class="col-lg-2 col-md-4">
                <label class="form-label">Account Status</label>
                <select name="status" class="form-select">
                    <option value="">All</option>
                    <option value="Active" {{ $status === 'Active' ? 'selected' : '' }}>Active</option>
                    <option value="Inactive" {{ $status === 'Inactive' ? 'selected' : '' }}>Deactivated</option>
                </select>
            </div>

            <div class="col-lg-3 col-md-4 d-flex gap-2">
                <button type="submit" class="btn-filter flex-fill">
                    <i class="bi bi-funnel me-1"></i>
                    Apply
                </button>

                @if($search !== '' || $verification || $status)
                    <a href="{{ route('users.index', ['role' => 'student']) }}" class="btn-reset" title="Clear search and filters">
                        <i class="bi bi-x-lg me-1"></i>
                        Clear
                    </a>
                @endif
            </div>

        </form>

    </div>


    {{-- ==========================================================
         STUDENT TABLE
    =========================================================== --}}

    <div class="table-responsive">

        <table class="table user-table">

            <thead>
                <tr>
                    <th>Name</th>
                    <th>Contact</th>
                    <th>Verification</th>
                    <th>Account Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>

            <tbody>

                @forelse($users as $user)

                    @php
                        $isActive = $user->AccountStatus !== 'Inactive';
                    @endphp

                    <tr class="{{ $isActive ? '' : 'row-inactive' }}">

                        {{-- Name --}}
                        <td>
                            <span class="user-name">{{ $user->UserName }}</span>
                        </td>


                        {{-- Contact --}}
                        <td>
                            @if($user->UserContact)
                                {{ $user->UserContact }}
                            @else
                                <span class="not-available">-</span>
                            @endif
                        </td>


                        {{-- Verification --}}
                        <td>
                            @if($user->IsVerify)
                                <span class="status-badge verified">
                                    <i class="bi bi-check-circle-fill"></i>
                                    Verified
                                </span>
                            @else
                                <span class="status-badge pending">
                                    <i class="bi bi-hourglass-split"></i>
                                    Pending
                                </span>
                            @endif
                        </td>


                        {{-- Account Status --}}
                        <td>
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
                        </td>


                        {{-- Action --}}
                        <td>
                            <div class="action-buttons">

                                {{-- View / Review --}}
                                @if(!$user->IsVerify)
                                    <a href="{{ route('users.show', $user->UserID) }}"
                                       class="btn-act review"
                                       title="Open the student's details and matric card to verify">
                                        <i class="bi bi-person-check"></i>
                                        Review
                                    </a>
                                @else
                                    <a href="{{ route('users.show', $user->UserID) }}"
                                       class="btn-act view"
                                       title="View student details">
                                        <i class="bi bi-eye"></i>
                                        View
                                    </a>
                                @endif


                                {{-- Activate / Deactivate --}}
                                @if($isActive)
                                    <form action="{{ route('users.deactivate', $user->UserID) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit"
                                                class="btn-act deactivate"
                                                title="Block this student from using the mobile app"
                                                onclick="return confirm('Deactivate {{ addslashes($user->UserName) }}?\n\nThe student will be logged out and cannot use the StudyRide app until reactivated.')">
                                            <i class="bi bi-slash-circle"></i>
                                            Deactivate
                                        </button>
                                    </form>
                                @else
                                    <form action="{{ route('users.activate', $user->UserID) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit"
                                                class="btn-act activate"
                                                title="Allow this student to use the mobile app again"
                                                onclick="return confirm('Activate {{ addslashes($user->UserName) }}?')">
                                            <i class="bi bi-check-circle"></i>
                                            Activate
                                        </button>
                                    </form>
                                @endif


                                {{-- Delete --}}
                                <form action="{{ route('users.destroy', $user->UserID) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="btn-act delete"
                                            title="Delete account permanently"
                                            onclick="return confirm('Permanently delete {{ addslashes($user->UserName) }}?\n\nThis also deletes their bus check-ins and submitted reports. This cannot be undone.')">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>

                            </div>
                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="5" class="empty-state">

                            <i class="bi bi-people"></i>

                            <h6>No students found</h6>

                            @if($search !== '' || $verification || $status)
                                <p>No students match your search or filters.</p>
                                <a href="{{ route('users.index', ['role' => 'student']) }}" class="btn btn-sm btn-outline-secondary">
                                    Clear search and filters
                                </a>
                            @else
                                <p>Students who register through the mobile app will appear here.</p>
                            @endif

                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>


    {{-- ==========================================================
         PAGINATION
    =========================================================== --}}

    @if($users->total() > 0)

        <div class="pagination-wrapper">

            <div class="pagination-info">
                Showing <strong>{{ $users->firstItem() }}</strong>
                to <strong>{{ $users->lastItem() }}</strong>
                of <strong>{{ $users->total() }}</strong> students
            </div>

            @if($users->hasPages())
                {{ $users->links('pagination::bootstrap-5') }}
            @endif

        </div>

    @endif

</div>