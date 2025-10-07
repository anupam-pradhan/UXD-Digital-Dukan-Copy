@extends('layout.admin.layout')
@section('content')
    <style>
        #industry-table_paginate .pagination {
            float: right !important;
        }

        .dataTables_filter {
            float: right !important;
        }
    </style>
    <div class="page-content h-100">
        <div class="container-fluid h-100 d-flex flex-column">



            <div class="row flex-grow-1 mt-1">
                <div class="col-12">
                    <div class="card h-100">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0">Industry</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="table-responsive overflow-hidden">
                                        <table id="industry-table" class="table table-striped table-bordered"
                                            style="width:100%;">
                                            <thead>
                                                <tr>
                                                    <th>Sl</th>
                                                    <th>Industry Type</th>
                                                    <th>Industry Category</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($industries as $key => $industry)
                                                    <tr>
                                                        <td>{{ $key + 1 }}</td>
                                                        <td>{{ $industry->business_type ?? '' }}</td>
                                                        <td>{{ $industry->business_category ?? '' }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div> <!-- /row -->
                        </div><!-- /card-body -->
                    </div>
                </div>
            </div>

        </div>
    </div>
@endsection

@push('scripts')
    {{-- <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script> --}}
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#industry-table').DataTable({
                processing: true,
                pageLength: 50,
                columnDefs: [{
                    targets: [0],
                    orderable: false,
                    searchable: false
                }]
            });
        });
    </script>
@endpush
