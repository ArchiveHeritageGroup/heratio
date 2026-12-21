<?php

/**
 * ReplicationTargetService - backup replication targets on the Preservation
 * settings page (preservation_replication_target), the table the replicate
 * command and the maturity report read.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace AhgSettings\Services;

use AhgCore\Support\DropdownOptions;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ReplicationTargetService
{
    /** The connection fields the form has for each type; nothing else in connection_config is ever shown. */
    private const FIELDS = [
        'local' => ['path'],
        'sftp' => ['host', 'port', 'path', 'user'],
        'rsync' => ['host', 'port', 'path', 'user'],
        's3' => ['bucket', 'region'],
        'azure' => ['bucket', 'region'],
        'gcs' => ['bucket', 'region'],
    ];

    /** @return array<string,string> code => label */
    public function types(): array
    {
        return DropdownOptions::known('replication_target_type', [
            'local' => 'Local', 'sftp' => 'SFTP', 's3' => 'AWS S3',
            'azure' => 'Azure Blob', 'gcs' => 'Google Cloud Storage', 'rsync' => 'Rsync',
        ]);
    }

    /** Targets for display. connection_config is reduced to the form's own fields, so stored credentials never reach the page. */
    public function all(): Collection
    {
        return DB::table('preservation_replication_target')->orderBy('name')->get()->map(function ($target) {
            $fields = self::FIELDS[$target->target_type] ?? [];
            $target->config = array_intersect_key($this->config($target), array_flip($fields));
            unset($target->connection_config);

            return $target;
        });
    }

    public function rules(?int $id): array
    {
        $path = 'regex:~^[^-\\x00-\\x1f][^\\x00-\\x1f]*$~';
        $name = 'regex:/^[A-Za-z0-9][A-Za-z0-9._:-]*$/';

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('preservation_replication_target', 'name')->ignore($id)],
            'target_type' => ['required', Rule::in(array_keys($this->types()))],
            'description' => 'nullable|string|max:2000',
            'path' => ['nullable', 'required_if:target_type,local,sftp,rsync', 'string', 'max:1000', $path],
            'host' => ['nullable', 'required_if:target_type,sftp,rsync', 'string', 'max:255', $name],
            'port' => 'nullable|integer|between:1,65535',
            'user' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9_][A-Za-z0-9._-]*$/'],
            'bucket' => ['nullable', 'required_if:target_type,s3,azure,gcs', 'string', 'max:255', $name],
            'region' => ['nullable', 'string', 'max:100', $name],
        ];
    }

    public function save(?int $id, array $data): int
    {
        $type = $data['target_type'];
        $config = array_filter(array_intersect_key($data, array_flip(self::FIELDS[$type])), fn ($v) => $v !== null && $v !== '');
        if (isset($config['port'])) {
            $config['port'] = (int) $config['port'];
        }

        $existing = $id ? DB::table('preservation_replication_target')->where('id', $id)->first() : null;
        if ($existing && $existing->target_type === $type) {
            // Keep what the form does not show, such as a key or password.
            $config += array_diff_key($this->config($existing), array_flip(self::FIELDS[$type]));
        }

        $row = [
            'name' => $data['name'],
            'target_type' => $type,
            'description' => $data['description'] ?? null,
            'connection_config' => json_encode($config, JSON_UNESCAPED_SLASHES),
            'updated_at' => now(),
        ];
        if ($existing) {
            DB::table('preservation_replication_target')->where('id', $id)->update($row);

            return $id;
        }

        return (int) DB::table('preservation_replication_target')->insertGetId($row + ['is_active' => 1, 'created_at' => now()]);
    }

    public function toggle(int $id): void
    {
        DB::table('preservation_replication_target')->where('id', $id)
            ->update(['is_active' => DB::raw('1 - COALESCE(is_active, 0)'), 'updated_at' => now()]);
    }

    /** The target's sync log goes with it (foreign key cascade). */
    public function delete(int $id): void
    {
        DB::table('preservation_replication_target')->where('id', $id)->delete();
    }

    private function config(object $target): array
    {
        return (array) json_decode((string) $target->connection_config, true);
    }
}
