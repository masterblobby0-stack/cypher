@props([
    'success' => session('success'),
    'error' => session('error'),
    'info' => session('info'),
    'warning' => session('warning'),
])

<script>
    document.addEventListener('DOMContentLoaded', function () {
        @if($success)
            Swal.fire({
                icon: 'success',
                title: 'Success',
                text: @json($success),
                confirmButtonColor: '#3085d6',
            });
        @endif

        @if($error)
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: @json($error),
                confirmButtonColor: '#d33',
            });
        @endif

        @if($info)
            Swal.fire({
                icon: 'info',
                title: 'Info',
                text: @json($info),
                confirmButtonColor: '#3085d6',
            });
        @endif

        @if($warning)
            Swal.fire({
                icon: 'warning',
                title: 'Warning',
                text: @json($warning),
                confirmButtonColor: '#f59e0b',
            });
        @endif
    });
</script>
