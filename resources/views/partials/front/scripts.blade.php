    @vite(['resources/js/app.js'])
    <x-alert-modal />
    <script>
        function confirmDelete(formEl) {
            Swal.fire({
                title: 'Are you sure?',
                text: 'This action cannot be undone.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Yes, delete it!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    formEl.submit();
                }
            });
        }
    </script>
    <script src="/assets/js/apexcharts.min.js"></script>
    <script src="/assets/js/fslightbox.js"></script>
    <script src="/assets/js/simplebar.min.js"></script>
    <script src="/assets/js/prism.js"></script>
    <script src="/assets/js/clipboard.min.js"></script>
    <script src="/assets/js/swiper-bundle.min.js"></script>
    <script src="/assets/js/fullcalendar.min.js"></script>
    <script src="/assets/js/jsvectormap.min.js"></script>
    <script src="/assets/js/world-merc.js"></script>
    <script src="/assets/js/quill.min.js"></script>
    <script src="/assets/js/custom.js"></script>
    </body>
</html>
