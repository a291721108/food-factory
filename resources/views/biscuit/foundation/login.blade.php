<!doctype html>
<html lang="zh-CN"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>登录 · 饼干厂管理</title><link rel="stylesheet" href="{{ asset('biscuit/admin.css') }}?v=foundation1"></head>
<body class="login-page"><main class="login-card">
<div class="login-brand"><span class="brand-mark">饼</span><h1>饼干厂管理系统</h1></div>
<p class="muted">请使用内部工作账号登录。</p>
@include('biscuit.foundation.partials.messages')
<form method="post" action="{{ route('biscuit.login.submit') }}">@csrf
<label class="field">邮箱<input required type="email" name="email" value="{{ old('email') }}" autocomplete="username" autofocus></label>
<label class="field">密码<input required type="password" name="password" autocomplete="current-password"></label>
<button type="submit" class="btn primary full">登录</button>
</form></main></body></html>
