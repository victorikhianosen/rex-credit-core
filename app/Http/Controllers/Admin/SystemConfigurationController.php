<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemConfiguration;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SystemConfigurationController extends Controller
{
    public function index(Request $request)
    {
        $configurations = SystemConfiguration::orderByDesc('id')->get();

        return view('system_configuration.setting.index', [
            'configurations' => $configurations,
            'editing' => null,
        ]);
    }

    public function edit(Request $request, int $id)
    {
        $configurations = SystemConfiguration::orderByDesc('id')->get();
        $editing = $configurations->firstWhere('id', $id);
        abort_if(! $editing, 404);

        return view('system_configuration.setting.index', [
            'configurations' => $configurations,
            'editing' => $editing,
        ]);
    }

    public function store(Request $request)
    {
        $this->saveConfiguration($request, null);

        return redirect()->route('system_configuration.index')->with('message', 'Configuration added successfully.');
    }

    public function update(Request $request, int $id)
    {
        $configuration = SystemConfiguration::findOrFail($id);
        $this->saveConfiguration($request, $configuration);

        return redirect()->route('system_configuration.index')->with('message', 'Configuration updated.');
    }

    public function destroy(int $id)
    {
        SystemConfiguration::findOrFail($id)->delete();

        return redirect()->route('system_configuration.index')->with('message', 'Configuration deleted.');
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function saveConfiguration(Request $request, ?SystemConfiguration $configuration): void
    {
        $companyId = auth()->user()->company_id;

        $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('system_configurations', 'name')
                    ->where('company_id', $companyId)
                    ->ignore($configuration?->id),
            ],
            'field_keys' => 'required|array|min:1',
            'field_keys.*' => 'nullable|string|max:255',
            'field_values.*' => 'nullable|string',
        ]);

        $keys = $request->input('field_keys', []);
        $values = $request->input('field_values', []);

        $data = [];
        foreach ($keys as $i => $key) {
            $key = trim((string) $key);
            if ($key === '') {
                continue;
            }
            $data[$key] = $values[$i] ?? null;
        }

        abort_if(empty($data), 422, 'At least one key/value field is required.');

        $payload = [
            'company_id' => $companyId,
            'name' => $request->name,
            'data' => $data,
        ];

        if ($configuration) {
            $configuration->update($payload);
        } else {
            SystemConfiguration::create($payload);
        }
    }
}
