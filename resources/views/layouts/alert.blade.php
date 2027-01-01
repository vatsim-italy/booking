@if (session('text'))
    @push('scripts')
        <script type="module">
            Swal.fire({
                title: @js((string) session('title')),
                text: @js((string) session('text')),
                icon: @js(session('type') === 'danger' ? 'error' : session('type'))
            })
        </script>
    @endpush
@endif
