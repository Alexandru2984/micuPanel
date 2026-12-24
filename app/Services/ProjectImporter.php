<?php

namespace App\Services;

use App\Http\Requests\ProjectRequest;
use App\Models\Project;
use App\Support\ProjectRecordType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Restores the format produced by the JSON export. Projects are matched by
 * slug and records by their natural key, so importing twice changes nothing.
 */
class ProjectImporter
{
    private const MAX_PROJECTS = 1000;

    private const MAX_RECORDS = 200;

    /**
     * @return array{created: int, updated: int, records: int}
     *
     * @throws ValidationException
     */
    public function import(string $json): array
    {
        $payload = json_decode($json, true, 12);
        $items = is_array($payload) ? ($payload['data'] ?? $payload) : null;

        if (! is_array($items) || ! array_is_list($items) || $items === []) {
            $this->fail('This is not a MicuPanel JSON export.');
        }

        if (count($items) > self::MAX_PROJECTS) {
            $this->fail('The file contains more than '.self::MAX_PROJECTS.' projects.');
        }

        return DB::transaction(function () use ($items) {
            $totals = ['created' => 0, 'updated' => 0, 'records' => 0];

            foreach ($items as $index => $item) {
                $position = $index + 1;

                if (! is_array($item)) {
                    $this->fail("Project #{$position} is malformed.");
                }

                $project = $this->importProject($item, $position);
                $totals[$project->wasRecentlyCreated ? 'created' : 'updated']++;

                foreach (ProjectRecordType::cases() as $type) {
                    $totals['records'] += $this->importRecords($project, $type, $item[$type->exportKey()] ?? [], $position);
                }

                if (is_array($item['tags'] ?? null)) {
                    $project->syncTagNames(array_slice(array_filter(array_column($item['tags'], 'name'), is_string(...)), 0, 20));
                }
            }

            return $totals;
        });
    }

    private function importProject(array $item, int $position): Project
    {
        $data = $this->validate(array_filter($item, fn ($value) => $value !== null), ProjectRequest::baseRules(), "Project #{$position}");

        return Project::updateOrCreate(['slug' => $data['slug']], collect($data)->except(['slug', 'tags'])->all());
    }

    private function importRecords(Project $project, ProjectRecordType $type, mixed $records, int $position): int
    {
        if (! is_array($records) || count($records) > self::MAX_RECORDS) {
            $this->fail("Project #{$position} has an invalid list of {$type->value}.");
        }

        foreach ($records as $record) {
            $data = $this->validate(is_array($record) ? $record : [], $type->rules(), "Project #{$position}, {$type->singular()}");
            $key = $type->naturalKey();

            $project->{$type->relation()}()->updateOrCreate([$key => $data[$key]], $data);
        }

        return count($records);
    }

    private function validate(array $data, array $rules, string $where): array
    {
        $validator = Validator::make($data, $rules);

        if ($validator->fails()) {
            $this->fail("{$where}: {$validator->errors()->first()}");
        }

        return $validator->validated();
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
