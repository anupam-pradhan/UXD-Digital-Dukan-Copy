@extends('layout.admin.layout')
@section('content')
    <div class="page-content h-100">
        <div class="container-fluid h-100 d-flex flex-column">
            <div class="row flex-grow-1">
                <div class="col-12">
                    <div class="card h-100">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0">
                                Google Analytics Reports 
                                <span class="badge bg-info ms-2" id="dataStatus">All Data</span>
                            </h5>
                            <form id="filterForm" class="d-flex align-items-center">
                                @csrf
                                <div class="input-group input-group-sm me-2" style="width: 300px;">
                                    <input type="date" name="start_date" id="start_date" value="{{ $startDate ?? '' }}" class="form-control form-control-sm">
                                    <span class="input-group-text">to</span>
                                    <input type="date" name="end_date" id="end_date" value="{{ $endDate ?? '' }}" class="form-control form-control-sm">
                                </div>
                                <button type="submit" class="btn btn-primary btn-sm me-2" id="filterBtn">
                                    <i class="fas fa-filter me-1"></i> Filter
                                </button>
                                <button type="button" id="clearFilter" class="btn btn-outline-secondary btn-sm">
                                    <i class="fas fa-times me-1"></i> Clear
                                </button>
                            </form>
                        </div>

                        <div class="card-body">
                            <!-- Summary Stats Cards -->
                            <div id="summaryCards">
                                <div class="row mb-4">
                                    <div class="col-md-{{ !$hasDateFilter ? '3' : '2' }}">
                                        <div class="card bg-light">
                                            <div class="card-body text-center">
                                                <h5 class="card-title">{{ number_format($reports->count()) }}</h5>
                                                <p class="card-text text-muted">
                                                    @if($hasDateFilter)
                                                        Customers
                                                    @else
                                                        Total Records
                                                    @endif
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-{{ !$hasDateFilter ? '3' : '2' }}">
                                        <div class="card bg-light">
                                            <div class="card-body text-center">
                                                <h5 class="card-title">
                                                    @if($hasDateFilter)
                                                        {{ number_format($reports->sum('days_count')) }}
                                                    @else
                                                        {{ number_format($reports->unique('customer_slug')->count()) }}
                                                    @endif
                                                </h5>
                                                <p class="card-text text-muted">
                                                    @if($hasDateFilter)
                                                        Total Days
                                                    @else
                                                        Unique Customers
                                                    @endif
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-{{ !$hasDateFilter ? '3' : '2' }}">
                                        <div class="card bg-light">
                                            <div class="card-body text-center">
                                                <h5 class="card-title">
                                                    @if($hasDateFilter)
                                                        {{ number_format($reports->sum('total_page_views')) }}
                                                    @else
                                                        {{ number_format($reports->sum('page_views')) }}
                                                    @endif
                                                </h5>
                                                <p class="card-text text-muted">Total Page Views</p>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-{{ !$hasDateFilter ? '3' : '2' }}">
                                        <div class="card bg-light">
                                            <div class="card-body text-center">
                                                <h5 class="card-title">
                                                    @if($hasDateFilter)
                                                        {{ number_format($reports->sum('total_scroll_count')) }}
                                                    @else
                                                        {{ number_format($reports->sum('scroll_count')) }}
                                                    @endif
                                                </h5>
                                                <p class="card-text text-muted">Total Scrolls</p>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    @if($hasDateFilter)
                                    <!-- Additional cards only when filtered -->
                                    <div class="col-md-2">
                                        <div class="card bg-light">
                                            <div class="card-body text-center">
                                                <h5 class="card-title">
                                                    @if($reports->count() > 0)
                                                        {{ number_format($reports->sum('days_count') / $reports->count(), 1) }}
                                                    @else
                                                        0
                                                    @endif
                                                </h5>
                                                <p class="card-text text-muted">Avg /Customer</p>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-2">
                                        <div class="card bg-light">
                                            <div class="card-body text-center">
                                                <h5 class="card-title">
                                                    @if($hasDateFilter)
                                                        {{ number_format($reports->sum('total_click_count')) }}
                                                    @else
                                                        {{ number_format($reports->sum('click_count')) }}
                                                    @endif
                                                </h5>
                                                <p class="card-text text-muted">Total Clicks</p>
                                            </div>
                                        </div>
                                    </div>
                                    @endif
                                </div>
                            </div>

                            <div class="table-responsive overflow-hidden">
                                <div id="tableContainer">
                                    <table id="ga4Table" class="table table-striped table-bordered" style="width:100%;">
                                        <thead>
                                            <tr>
                                                @if($hasDateFilter)
                                                    <th>Customer Slug</th>
                                                    <th>Date Range</th>
                                                    <th>Days</th>
                                                    <th>Page Views</th>
                                                    <th>Scroll Count</th>
                                                @else
                                                    <th>Date</th>
                                                    <th>Customer Slug</th>
                                                    <th>Page Views</th>
                                                    <th>Scroll Count</th>
                                                @endif
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @if($hasDateFilter)
                                                <!-- Filtered View - Grouped by Customer -->
                                                @foreach ($reports as $report)
                                                    <tr>
                                                        <td>
                                                            <strong>{{ $report->customer_slug }}</strong>
                                                        </td>
                                                        <td>
                                                            {{ \Carbon\Carbon::parse($report->start_date)->format('M j, Y') }} - 
                                                            {{ \Carbon\Carbon::parse($report->end_date)->format('M j, Y') }}
                                                        </td>
                                                        <td>
                                                            <span class="badge bg-primary">{{ $report->days_count }} days</span>
                                                        </td>
                                                        <td>{{ number_format($report->total_page_views) }}</td>
                                                        <td>{{ number_format($report->total_scroll_count) }}</td>
                                                    </tr>
                                                @endforeach
                                            @else
                                                <!-- All Data View - Individual Records -->
                                                @foreach ($reports as $report)
                                                    <tr>
                                                        <td>{{ \Carbon\Carbon::parse($report->date)->format('M j, Y') }}</td>
                                                        <td>
                                                            <strong>{{ $report->customer_slug }}</strong>
                                                        </td>
                                                        <td>{{ number_format($report->page_views) }}</td>
                                                        <td>{{ number_format($report->scroll_count) }}</td>
                                                    </tr>
                                                @endforeach
                                            @endif
                                        </tbody>
                                    </table>
                                    
                                    @if($reports->isEmpty())
                                        <div class="text-center py-4">
                                            <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                            <h5 class="text-muted">No data found</h5>
                                            <p class="text-muted">No analytics data available for the selected criteria.</p>
                                        </div>
                                    @endif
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
        $(document).ready(function() {
            let table = null;
            initializeDataTable();

            function initializeDataTable() {
                if ($.fn.DataTable.isDataTable('#ga4Table')) {
                    table.destroy();
                }

                table = $('#ga4Table').DataTable({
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
                    @if($hasDateFilter)
                        order: [[3, 'desc']],
                        columnDefs: [
                            { 
                                targets: [3, 4],
                                type: 'num'
                            }
                        ]
                    @else
                        order: [[2, 'desc']],
                        columnDefs: [
                            { 
                                targets: [2, 3],
                                type: 'num'
                            }
                        ]
                    @endif
                });

                table.on('init.dt', function() {
                    table.columns.adjust();
                });
            }

            // AJAX form submission
            $('#filterForm').on('submit', function(e) {
                e.preventDefault();
                filterData();
            });

            $('#clearFilter').on('click', function() {
                $('#start_date').val('');
                $('#end_date').val('');
                filterData();
            });

            function filterData() {
                const formData = {
                    start_date: $('#start_date').val(),
                    end_date: $('#end_date').val(),
                    _token: '{{ csrf_token() }}'
                };

                const filterBtn = $('#filterBtn');
                const originalText = filterBtn.html();
                
                // Show loading state
                filterBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> Filtering...');

                $.ajax({
                    url: '{{ route("admin.google-analytics.filter") }}',
                    type: 'POST',
                    data: formData,
                    success: function(response) {
                        if (response.success) {
                            // Update summary cards
                            $('#summaryCards').html(response.summary);
                            
                            // Update table
                            $('#tableContainer').html(response.html);
                            
                            // Update data status badge
                            if (response.hasDateFilter) {
                                $('#dataStatus').removeClass('bg-info').addClass('bg-secondary').text('Filtered');
                            } else {
                                $('#dataStatus').removeClass('bg-secondary').addClass('bg-info').text('All Data');
                            }
                            
                            // Reinitialize DataTable
                            setTimeout(() => {
                                initializeDataTable();
                            }, 100);
                        }
                    },
                    error: function(xhr) {
                        console.error('Error:', xhr);
                        alert('Error filtering data. Please try again.');
                    },
                    complete: function() {
                        // Restore button state
                        filterBtn.prop('disabled', false).html(originalText);
                    }
                });
            }
        });
    </script>
@endpush