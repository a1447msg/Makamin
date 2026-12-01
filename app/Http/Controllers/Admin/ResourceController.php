<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Access;
use App\Support\Audit;
use App\Support\ResourceRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;

/** إدارة عامة مبنية على ResourceRegistry. الصلاحيات تُفحص على الخادم لكل عملية. */
class ResourceController extends Controller
{
    private function def(Request $request, string $key): array
    {
        $def = ResourceRegistry::get($key);
        abort_unless(Access::hasGlobal($request->user(), $def['roles']), 403, 'ليست لديك صلاحية على هذا القسم.');

        return $def;
    }

    private function fieldsWithOptions(array $def): array
    {
        return array_map(function ($f) {
            if (isset($f['options_from'])) {
                [$m, $label, $val] = $f['options_from'] + [null, null, 'id'];
                $f['options'] = array_merge($f['type'] === 'select' && str_contains((string) (is_array($f['rules']) ? implode('|', $f['rules']) : $f['rules']), 'nullable') ? [['value' => '', 'label' => '— بلا —']] : [], $m::all()->map(fn ($r) => ['value' => (string) $r->{$val}, 'label' => $r->{$label}])->all());
            }
            unset($f['options_from']);

            return $f;
        }, $def['fields']);
    }

    public function index(Request $request, string $key)
    {
        $def = $this->def($request, $key);
        $model = $def['model'];
        $rows = $model::orderByDesc('id')->paginate(30)->through(fn ($r) => $r->toArray());

        return Inertia::render('Admin/Resource', [
            'resource' => ['key' => $key, 'title' => $def['title'], 'columns' => $def['columns'], 'fields' => $this->fieldsWithOptions($def)],
            'rows' => $rows, 'nav' => $this->nav($request),
        ]);
    }

    private function nav(Request $request): array
    {
        $out = [];
        foreach (ResourceRegistry::all() as $k => $d) {
            if (Access::hasGlobal($request->user(), $d['roles'])) {
                $out[] = ['key' => $k, 'title' => $d['title']];
            }
        }

        return $out;
    }

    private function prepare(array $def, Request $request, ?object $old): array
    {
        $rules = [];
        foreach ($def['fields'] as $f) {
            $rules[$f['name']] = $f['rules'];
        }
        $input = $request->only(array_column($def['fields'], 'name'));
        foreach ($def['fields'] as $f) {
            $n = $f['name'];
            $v = $input[$n] ?? null;
            switch ($f['type']) {
                case 'json':
                    if (is_string($v) && trim($v) !== '') {
                        $dec = json_decode($v, true);
                        abort_if(json_last_error() !== JSON_ERROR_NONE, 422, "الحقل «{$f['label']}» ليس JSON صالحًا.");
                        $v = $dec;
                    } elseif ($v === '' || $v === null) {
                        $v = null;
                    }
                    break;
                case 'options':
                case 'comprehension':
                    if (is_string($v)) {
                        $v = json_decode($v, true);
                    }
                    $v = empty($v) ? null : $v;
                    break;
                case 'lines':
                    $v = is_string($v) ? array_values(array_filter(array_map('trim', preg_split('/\R/u', $v)), 'strlen')) : ($v ?: null);
                    break;
                case 'checkbox':
                    $v = filter_var($v, FILTER_VALIDATE_BOOLEAN);
                    break;
                case 'number':
                    $v = ($v === '' || $v === null) ? null : $v;
                    break;
                default:
                    $v = ($v === '') ? null : $v;
            }
            $input[$n] = $v;
        }
        $clean = Validator::make($input, $rules)->validate();
        // الحقول النصية العادية تُجرد من الوسوم (المحتوى الغني يُنقّى في before)
        foreach ($def['fields'] as $f) {
            if (in_array($f['type'], ['text', 'textarea'], true) && isset($clean[$f['name']]) && is_string($clean[$f['name']])) {
                $clean[$f['name']] = strip_tags($clean[$f['name']]);
            }
        }
        if (isset($def['before'])) {
            $clean = ($def['before'])($clean, $old);
        }

        return $clean;
    }

    public function store(Request $request, string $key)
    {
        $def = $this->def($request, $key);
        $data = $this->prepare($def, $request, null) + (isset($def['defaults']) ? ($def['defaults'])() : []);
        $row = $def['model']::create($data);
        Audit::log($request->user(), "resource.{$key}.create", $row);

        return back()->with('success', 'أُضيف السجل.');
    }

    public function update(Request $request, string $key, int $id)
    {
        $def = $this->def($request, $key);
        $row = $def['model']::findOrFail($id);
        $row->update($this->prepare($def, $request, $row));
        Audit::log($request->user(), "resource.{$key}.update", $row);

        return back()->with('success', 'حُدّث السجل.');
    }

    public function destroy(Request $request, string $key, int $id)
    {
        $def = $this->def($request, $key);
        $row = $def['model']::findOrFail($id);
        abort_if(($row->is_seed ?? false) && $key === 'role_cards' && ! Access::isAdmin($request->user()), 403);
        $row->delete();
        Audit::log($request->user(), "resource.{$key}.delete", $row);

        return back()->with('success', 'حُذف السجل.');
    }
}
