<x-accadmin-shell title="Account Admin Dashboard | MCTBS">

    <div class="container workspace-page">
        @if (session('success'))
            <div class="alert alert-success" role="status">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
        @endif

        <section class="accadmin-welcome">
            <div>
                <h1>Account Admin Dashboard</h1>
                <p>Manage owner accounts and invitations. Property listings, bookings, and daily operations are handled by owners and their staff.</p>
            </div>
            <a href="{{ route('accadmin.owners.index') }}#invite-owner-modal" class="btn btn-primary">
                <i class="fa fa-user-plus"></i> Invite an Owner
            </a>
        </section>

        <div class="accadmin-dashboard-grid">
            <section class="card personnel-table-card accadmin-dashboard-section accadmin-dashboard-card accadmin-dashboard-card--owners">
                <div class="card-header"><span>Registered Owners</span></div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">Name</th>
                                <th scope="col">Email</th>
                                <th scope="col">Houses</th>
                                <th scope="col">Status</th>
                                <th scope="col">Date registered</th>
                                <th scope="col">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($owners as $owner)
                                <tr>
                                    <td><strong>{{ $owner->first_name }} {{ $owner->last_name }}</strong></td>
                                    <td><a href="mailto:{{ $owner->email }}">{{ $owner->email }}</a></td>
                                    <td>{{ $owner->transient_houses_count }}</td>
                                    <td>
                                        @if (! $owner->email_verified_at)
                                            <span class="badge badge-pending">Unverified</span>
                                        @else
                                            <span class="badge badge-accepted">Active</span>
                                        @endif
                                    </td>
                                    <td>{{ $owner->registered_at?->format('M j, Y') ?? '—' }}</td>
                                    <td>
                                        <form method="POST" action="{{ route('accadmin.owners.deactivate', $owner->user_id) }}" onsubmit="return confirm('Deactivate this owner account? Owner access will be removed immediately.')">
                                            @csrf
                                            <input type="hidden" name="from_dashboard" value="1">
                                            <button type="submit" class="btn btn-outline btn-sm">Deactivate</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="empty-table-cell">No active owners registered yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="card personnel-table-card accadmin-dashboard-card">
                <div class="card-header"><span>Pending Owner Invitations</span></div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">Email</th>
                                <th scope="col">Expires</th>
                                <th scope="col">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($ownerInvitations as $invitation)
                                <tr>
                                    <td><strong>{{ $invitation->email }}</strong></td>
                                    <td>
                                        @if ($invitation->expires_at->isFuture())
                                            {{ $invitation->expires_at->format('M j, Y g:i A') }}
                                        @else
                                            <span class="badge badge-cancelled">Expired</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="personnel-row-actions">
                                            <form method="POST" action="{{ route('accadmin.owners.invitations.resend', $invitation) }}">
                                                @csrf
                                                @php($canResend = ! $invitation->expires_at->isFuture())
                                                <input type="hidden" name="from_dashboard" value="1">
                                                <button type="submit" class="btn {{ $canResend ? 'btn-primary' : 'btn-outline' }} btn-sm" @disabled(! $canResend)>Resend Invitation</button>
                                            </form>
                                            <form method="POST" action="{{ route('accadmin.owners.invitations.cancel', $invitation) }}" onsubmit="return confirm('Cancel this owner invitation? Its link will stop working.')">
                                                @csrf
                                                @method('DELETE')
                                                <input type="hidden" name="from_dashboard" value="1">
                                                <button type="submit" class="btn btn-danger btn-sm">Cancel</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="empty-table-cell">No pending owner invitations.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="card personnel-table-card accadmin-dashboard-card">
                <div class="card-header"><span>Deactivated Owners</span></div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">Name</th>
                                <th scope="col">Email</th>
                                <th scope="col">Date deactivated</th>
                                <th scope="col">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($deactivatedOwners as $owner)
                                <tr>
                                    <td><strong>{{ $owner->first_name }} {{ $owner->last_name }}</strong></td>
                                    <td>{{ $owner->email }}</td>
                                    <td>{{ $owner->deactivated_at?->format('M j, Y') ?? '—' }}</td>
                                    <td>
                                        <form method="POST" action="{{ route('accadmin.owners.reactivate', $owner->user_id) }}">
                                            @csrf
                                            <input type="hidden" name="from_dashboard" value="1">
                                            <button type="submit" class="btn btn-outline btn-sm">Reactivate</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="empty-table-cell">No deactivated owners.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <div class="accadmin-dashboard-footer">
            <form method="POST" action="{{ route('accadmin.backups.store') }}">
                @csrf
                <button type="submit" class="btn btn-primary"><i class="fa fa-database"></i> Create Backup</button>
            </form>
        </div>
    </div>
</x-accadmin-shell>
