@extends('layout.admin.layout')
@section('content')
    <div class="page-content h-100">
        <div class="container-fluid h-100 d-flex flex-column">
            <div class="row flex-grow-1">
                <div class="col-12">
                    <div class="card h-100">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0">Google Analytics Reports</h5>
                            <form method="GET" class="d-flex" action="{{ route('admin.google-analytics.index') }}">
                                <input type="date" name="start_date" value="{{ $startDate }}" class="form-control me-2">
                                <input type="date" name="end_date" value="{{ $endDate }}" class="form-control me-2">
                                <button type="submit" class="btn btn-primary">Filter</button>
                            </form>
                        </div>

                        <div class="card-body">
                            <div class="table-responsive overflow-hidden">
                                <table id="ga4Table" class="table table-striped table-bordered" style="width:100%;">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Customer Slug</th>
                                          
                                            {{-- <th>Event Count</th> --}}
                                            <th>Page Views</th>
                                            {{-- <th>Sessions</th> --}}
                                            <th>Scroll Count</th>
                                            <th>Click Count</th>
                                              {{-- <th>Events</th> --}}
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($reports as $report)
                                            <tr>
                                  <td>{{ \Carbon\Carbon::parse($report->date)->format('j F') }}</td>

                                                <td>{{ $report->customer_slug }}</td>
                                                
                                                {{-- <td>{{ $report->event_count }}</td> --}}
                                                <td>{{ $report->page_views }}</td>
                                                {{-- <td>{{ $report->sessions }}</td> --}}
                                                <td>{{ $report->scroll_count }}</td>
                                                <td>{{ $report->click_count }}</td>
                                                {{-- <td>{{ $report->event_names }}</td> --}}
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                                <div class="mt-3 d-flex justify-content-end">
                                    {{-- {{ $reports->links('vendor.pagination.bootstrap-5') }} --}}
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
    $(document).ready(function() {
        const table = $('#ga4Table').DataTable({
            dom: "<'row'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6'f>>" +
                 "rt" +
                 "<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
            lengthChange: true,
            scrollY: '60vh',
            scrollX: true,
            scrollCollapse: true,
            paging: true,
            autoWidth: false,
            pageLength: 25,
            // initComplete: function() {
            //     const api = this.api();

            //     api.columns().every(function() {
            //         const column = this;
            //         const header = $(column.header());
            //         const headerText = header.text().trim();
            //         if (!headerText) return;

            //         header.html(`<div class="header-wrapper">${headerText}</div>`);
            //         const select = $('<select multiple class="column-filter"></select>')
            //             .append('<option value="all">All</option>')
            //             .appendTo(header);

            //         // Populate filter dropdown with unique column values
            //         column.nodes().to$().each(function() {
            //             const text = $(this).text().trim();
            //             if (text && select.find(`option[value="${text}"]`).length === 0) {
            //                 select.append(`<option value="${text}">${text}</option>`);
            //             }
            //         });

            //         // Handle filtering
            //         select.on('change', function() {
            //             const selected = $(this).val() || [];

            //             if (selected.length === 0 || selected.includes('all')) {
            //                 column.search('').draw(); // Reset search when cleared
            //             } else {
            //                 const regex = `^(${selected
            //                     .map(v => v.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'))
            //                     .join('|')})$`;
            //                 column.search(regex, true, false).draw();
            //             }
            //         });

            //         // Initialize SlimSelect
            //         new SlimSelect({
            //             select: select[0],
            //             placeholder: `Filter ${headerText}`,
            //             closeOnSelect: false
            //         });
            //     });

            //     setTimeout(() => table.columns.adjust(), 200);
            // }
        });

        table.on('init.dt', function() {
            table.columns.adjust();
        });
    });
</script>

@endpush
