@if(session('success'))<div class="alert success" role="status">{{ session('success') }}</div>@endif
@if(session('warning'))<div class="alert warning" role="status">{{ session('warning') }}</div>@endif
@if($errors->any())
<div class="alert error" role="alert"><strong>请修改以下信息后重新提交：</strong><ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>
@endif
