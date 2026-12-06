{{-- Shows every validation error as its own red alert. --}}
@foreach ($errors->all() as $error)
    <div class="alert alert-error">{{ $error }}</div>
@endforeach
