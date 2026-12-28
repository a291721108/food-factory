<?php
declare(strict_types=1);

namespace App\Http\Controllers\BiscuitPreview;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class PreviewController extends Controller
{
    private function catalog(): array
    {
        return json_decode(file_get_contents(resource_path('biscuit-preview/catalog.json')), true, 512, JSON_THROW_ON_ERROR);
    }

    public function page(string $page = 'dashboard')
    {
        $catalog = $this->catalog();
        abort_unless(isset($catalog[$page]), 404);
        $meta = $catalog[$page];
        $view = in_array($page, ['dashboard', 'trace'], true) ? $page : 'list';

        return view('biscuit-preview.pages.' . $view, [
            'page' => $page, 'title' => $meta['title'], 'meta' => $meta,
        ]);
    }

    public function create(string $page)
    {
        $meta = $this->catalog()[$page] ?? [];
        abort_unless(!empty($meta['create']), 404);
        return view('biscuit-preview.forms.' . $page, [
            'page' => $page, 'title' => $meta['create'], 'meta' => $meta,
        ]);
    }

    public function store(Request $request, string $page)
    {
        $meta = $this->catalog()[$page] ?? [];
        abort_unless(!empty($meta['create']), 404);
        // 仅演示传统 Blade 表单提交 / 重定向 / Session Flash。
        // 正式接入 V3.0 后由 FormRequest 校验、Service + 事务过账。
        // 本控制器不保存用户输入，不写入数据库。
        return redirect()->route('biscuit.preview.page', ['page' => $page])
            ->with('biscuit_preview_message', '演示提交成功；未保存到正式数据库。');
    }
}
