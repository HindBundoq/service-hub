{{-- Shows all validation errors in one red box. Usage: @include('components.form-errors') --}}
@if ($errors->any())
    <div class="form-errors" role="alert">
        <strong>تأكد من التالي:</strong>
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>

    @once
        @push('styles')
            <style>
                .form-errors {
                    margin: 0 0 16px;
                    padding: 12px 16px;
                    border: 1px solid #f0caca;
                    border-radius: 10px;
                    color: #8b2929;
                    background: #fff2f2;
                    line-height: 1.7;
                }

                .form-errors ul {
                    margin: 6px 0 0;
                    padding-inline-start: 20px;
                }
            </style>
        @endpush
    @endonce
@endif
