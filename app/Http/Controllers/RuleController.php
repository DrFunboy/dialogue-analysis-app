<?php

namespace App\Http\Controllers;

use App\Analysis\RuleType;
use App\Models\AnalysisRule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class RuleController
{
    public function index(): View
    {
        return view('app', ['page' => [
            'view' => 'rules',
            'rules' => AnalysisRule::orderBy('id')->get(),
            'types' => RuleType::catalog(),
        ]]);
    }

    public function store(Request $request): JsonResponse
    {
        $type = RuleType::from($request->validate(['type' => ['required', Rule::enum(RuleType::class)]])['type']);
        $rule = AnalysisRule::create(['type' => $type, 'enabled' => true, ...$this->validated($request, $type)]);

        return response()->json($rule, 201);
    }

    public function update(Request $request, AnalysisRule $rule): JsonResponse
    {
        $rule->update($this->validated($request, $rule->type));

        return response()->json($rule);
    }

    public function toggle(Request $request, AnalysisRule $rule): JsonResponse
    {
        $rule->update($request->validate(['enabled' => ['required', 'boolean']]));

        return response()->json($rule);
    }

    private function validated(Request $request, RuleType $type): array
    {
        $fields = $type->fields();
        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:2000'],
            'severity' => ['required', 'integer', 'between:1,3'],
            'criteria' => ['required', 'array:'.implode(',', array_keys($fields))],
        ];
        $attributes = ['name' => 'название', 'description' => 'описание', 'severity' => 'критичность', 'criteria' => 'критерий'];

        foreach ($fields as $key => $field) {
            $attribute = 'criteria.'.$key;
            $attributes[$attribute] = $field['label'];

            if ($field['kind'] === 'number') {
                $rules[$attribute] = ['required', 'integer', 'between:'.$field['min'].','.$field['max']];
            } else {
                $rules[$attribute] = ['required', 'array', 'list', 'min:1', 'max:50'];
                $rules[$attribute.'.*'] = ['required', 'string', 'max:120', 'distinct:ignore_case'];
                $attributes[$attribute.'.*'] = 'слово или фраза';
            }
        }

        $validated = $request->validate($rules, [
            'required' => 'Заполните поле «:attribute».',
            'integer' => '«:attribute» должно быть целым числом.',
            'between.numeric' => '«:attribute» должно быть от :min до :max.',
            'max.string' => '«:attribute» должно содержать не более :max символов.',
            'max.array' => 'В поле «:attribute» допускается до :max значений.',
            'distinct' => 'Удалите повторяющиеся фразы.',
        ], $attributes);

        foreach ($fields as $key => $field) {
            if ($field['kind'] === 'number') {
                $validated['criteria'][$key] = (int) $validated['criteria'][$key];
            }
        }

        return $validated;
    }
}
