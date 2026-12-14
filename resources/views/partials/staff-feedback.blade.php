@if(session('status'))
    <div class="alert alert--success" role="status">{{ session('status') }}</div>
@endif
@if($errors->any())
    <div class="alert alert--danger" role="alert" tabindex="-1" data-error-summary>
        <ul class="alert__list">
            @foreach(array_unique($errors->all()) as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif
