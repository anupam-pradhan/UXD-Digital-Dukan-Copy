<!doctype html>
<html lang="en" data-bs-theme="light">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ env('APP_NAME') }} - {{ $pageTitle ?? 'Admin' }}</title>
    <link rel="icon" href="{{ asset('assets/images/favicon-32x32.png') }}" type="image/png">
    <!--plugins-->
    <link href="{{ asset('assets/plugins/vectormap/jquery-jvectormap-2.0.2.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/plugins/simplebar/css/simplebar.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/plugins/perfect-scrollbar/css/perfect-scrollbar.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/plugins/metismenu/css/metisMenu.min.css') }}" rel="stylesheet">
    <!-- loader-->
    <link href="{{ asset('assets/css/pace.min.css') }}" rel="stylesheet" />
    <script data-pace-options='{ "ajax": true }' src="{{ asset('assets/js/pace.min.js') }}"></script>
    <!-- Bootstrap CSS -->
    <link href="{{ asset('assets/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/bootstrap-extended.css') }}" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&amp;display=swap" rel="stylesheet">
    {{-- <link href="{{ asset('assets/css/bootstrap-icons.min.css') }}" rel="stylesheet"> --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">

    <link href="{{ asset('assets/sass/app.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/icons.css') }}" rel="stylesheet">
    <!-- Theme Style CSS -->
    <link rel="stylesheet" href="{{ asset('assets/sass/dark-theme.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/sass/semi-dark.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/sass/bordered-theme.css') }}">
    <script src="{{ asset('assets/js/jquery.min.js') }}"></script>
    <link href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet" />

    <!-- <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" /> -->
    <!-- Lightbox CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/css/lightbox.min.css">
    <!-- jQuery (required by Lightbox2) -->
    {{-- <link href="{{ asset('assets/plugins/bs-stepper/css/bs-stepper.css') }}" rel="stylesheet"> --}}
    <link href="https://cdn.jsdelivr.net/npm/slim-select@1.26.0/dist/slimselect.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/jquery-confirm/3.3.2/jquery-confirm.min.css">

</head>

<body>
    <!-- Wrapper -->
    <div class="wrapper">
        @include('layout.admin.sidebar')
        @include('layout.admin.header')
        <?php
        // if (isset($dataTableNeeded)) {
        //     include ROOT_DIR . '/partial/datatable-css.php';
        // }
        ?>
        <!-- Section Area -->
        <div class="content">
            <!--start page wrapper -->
            <div class="page-wrapper" style="min-height:92vh">
                <?php
                // if (Flash::has('success')) {
                //     echo '<div class="alert alert-success p-2" style="margin: 75px 10px 0 10px !important;">' . Flash::get('success') . '</div>';
                // }
                // if (Flash::has('error')) {
                //     echo '<div class="alert alert-danger p-2" style="margin: 75px 10px 0 10px !important;">' . Flash::get('error') . '</div>';
                // }
                ?>

                @yield('content')
            </div>
            <!--end page wrapper -->
        </div>

        <!-- Start overlay -->
        <div class="overlay mobile-toggle-icon"></div>
        <!-- End overlay -->

        <!-- Start Back To Top Button -->
        <a href="javascript:;" class="back-to-top"><i class='bx bxs-up-arrow-alt'></i></a>
        <!-- End Back To Top Button -->

        <footer class="page-footer d-none">
            <p class="mb-0">Copyright © {{ date('Y') }}. All Rights Reserved.</p>
        </footer>

    </div>
    <!-- End wrapper -->
    @include('layout.admin.footer')
    @stack('scripts')
    <?php
    // if (isset($dataTableNeeded)) {
    //     include ROOT_DIR . '/partial/datatable-js.php';
    // }
    ?>

</body>

</html>
