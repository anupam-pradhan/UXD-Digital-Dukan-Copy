@extends('layout.admin.layout')
@section('content')
    <div class="page-content h-100">
        <div class="container-fluid h-100 d-flex flex-column">
            <div class="row flex-grow-1">
                <div class="col-12">
                    <div class="card h-100">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0">Manage Admins</h5>
                            <a href="" class="btn btn-primary">
                                <i class="bx bx-plus me-1"></i> Add New
                            </a>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="table-responsive overflow-hidden">
                                        <form method="GET" action="" class="row mb-3">
                                            <div class="col-md-4">
                                                <input type="text" name="search" value="{{ request('search') }}"
                                                    class="form-control" placeholder="Search by username or email...">
                                            </div>
                                            <div class="col-md-2">
                                                <button type="submit" class="btn btn-primary">
                                                    <i class="fas fa-search me-1"></i> Search
                                                </button>
                                            </div>
                                        </form>

                                        <table id="adminsTable" class="table table-striped table-bordered"
                                            style="width:100%;">
                                            <thead>
                                                <tr>
                                                    <th>ID</th>
                                                    <th>Username</th>
                                                    <th>Email</th>
                                                    <th>Role</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($admins as $admin)
                                                    <tr>
                                                        <td>{{ $admin->id }}</td>
                                                        <td>{{ $admin->username }}</td>
                                                        <td>{{ $admin->email }}</td>
                                                        <td>{{ $admin->roles->first()->name ?? 'N/A' }}</td>
                                                        <td>
                                                            <a href="{{ route('admin.management.edit', $admin->id) }}"
                                                                class="btn btn-sm btn-warning">Edit</a>
                                                            @if ($admin->id !== auth('admin')->id())
                                                                <form
                                                                    action="{{ route('admin.management.delete', $admin->id) }}"
                                                                    method="POST" style="display:inline;">
                                                                    @csrf
                                                                    @method('DELETE')
                                                                    <button type="submit"
                                                                        class="btn btn-sm btn-danger">Delete</button>
                                                                </form>
                                                            @else
                                                                <button class="btn btn-sm btn-secondary"
                                                                    disabled>Delete</button>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                        <div class=" justify-content-end mt-3">
                                            {{ $admins->links('vendor.pagination.bootstrap-5') }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection


@push('scripts')
    @include('layout.admin.datatable-asset')
    <script>
        console.log($.fn.dataTable);

        $(document).ready(function() {
            const table = $('#adminsTable').DataTable({
                dom: "<'row'<'col-sm-12'f>>rt<'row'<'col-sm-12'>>",
                lengthChange: false,
                scrollY: '60vh',
                scrollX: true,
                scrollCollapse: true,
                paging: false,
                autoWidth: false,
                order: [],
                initComplete: function() {
                    const api = this.api();

                    api.columns().every(function() {
                        const column = this;
                        const header = $(column.header());
                        const headerText = header.text().trim();

                        if (!headerText) return;

                        header.html(`<div class="header-wrapper">${headerText}</div>`);
                        const select = $('<select multiple class="column-filter"></select>')
                            .append('<option value="all">All</option>')
                            .appendTo(header);

                        column.nodes().to$().each(function() {
                            const text = $(this).text().trim();
                            if (text && select.find(`option[value="${text}"]`)
                                .length === 0) {
                                select.append(
                                    `<option value="${text}">${text}</option>`);
                            }
                        });

                        select.on('change', function() {
                            const selected = $(this).val() || [];
                            if (selected.includes('all')) {
                                column.search('').draw();
                            } else {
                                const regex =
                                    `^(${selected.map(v => v.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')).join('|')})$`;
                                column.search(regex, true, false).draw();
                            }
                        });

                        new SlimSelect({
                            select: select[0],
                            placeholder: `Filter ${headerText}`,
                            closeOnSelect: false
                        });
                    });

                    setTimeout(() => table.columns.adjust(), 200);
                }
            });

            table.on('init.dt', function() {
                table.columns.adjust();
            });
        });
    </script>
@endpush
