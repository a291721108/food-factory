<?php
namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateBiscuitUser extends Command
{
    protected $signature = 'biscuit:create-user';
    protected $description = '创建一个使用 Laravel 默认 web 认证的本地后台账号（不修改现有账号）';
    public function handle(): int
    {
        $name=$this->ask('姓名');
        $email=$this->ask('登录邮箱');
        $password=$this->secret('密码（至少12字符，不会显示）');
        $confirmed=$this->secret('再次输入密码');
        $v=Validator::make(['name'=>$name,'email'=>$email,'password'=>$password,'password_confirmation'=>$confirmed],
            ['name'=>'required|string|max:255','email'=>'required|email|max:255|unique:users,email','password'=>['required','confirmed',Password::min(12)]]);
        if ($v->fails()) {
            foreach ($v->errors()->all() as $message) $this->error($message);
            return self::FAILURE;
        }
        $user=new User;
        $user->forceFill(['name'=>$name,'email'=>$email,'password'=>Hash::make($password)])->save();
        $this->info('账号创建成功。请使用刚才填写的邮箱和密码登录。');
        return self::SUCCESS;
    }
}
