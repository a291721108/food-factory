@if(session('biscuit_message'))
<div class="notice business-success" role="status">{{ session('biscuit_message') }}</div>
@endif
@if($errors->any())
<div class="notice business-error" role="alert"><strong>请检查以下信息：</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif
