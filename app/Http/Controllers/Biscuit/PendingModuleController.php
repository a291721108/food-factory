<?php

namespace App\Http\Controllers\Biscuit;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * Only pages not yet connected to the database.
 * Routes are all explicitly defined in routes/biscuit.php, not a public catch-all.
 */
class PendingModuleController extends Controller
{
    private const MODULES = [
        'production', 'shipment', 'baking', 'quality', 'energy',
        'labor', 'equipment', 'sanitation', 'invoice',
    ];

    private function module(Request $request): string
    {
        $parts = explode('.', (string)$request->route()->getName());
        $module = $parts[1] ?? '';
        abort_unless(in_array($module, self::MODULES, true), 404);
        return $module;
    }

    private function catalog(): array
    {
        return json_decode(file_get_contents(resource_path('biscuit/pending.json')), true, 512, JSON_THROW_ON_ERROR);
    }

    public function index(Request $request)
    {
        $page = $this->module($request);
        $meta = $this->catalog()[$page];
        return view('biscuit.pending.list', [
            'page' => $page, 'title' => $meta['title'], 'meta' => $meta, 'pending' => true,
        ]);
    }

    public function create(Request $request)
    {
        $page = $this->module($request);
        $meta = $this->catalog()[$page];
        return view('biscuit.pending.forms.' . $page, [
            'page' => $page, 'title' => $meta['create'], 'meta' => $meta, 'pending' => true,
        ]);
    }

    public function store(Request $request)
    {
        $page = $this->module($request);
        // Deliberately does not store files, user inputs, stock or other data.
        return redirect()->route('biscuit.' . $page . '.create')
            ->with('biscuit_message', '此模块尚未接库，未保存任何数据。');
    }

    public function trace()
    {
        return view('biscuit.pending.trace', [
            'page' => 'trace', 'title' => '批次溯源', 'pending' => true,
        ]);
    }
}
