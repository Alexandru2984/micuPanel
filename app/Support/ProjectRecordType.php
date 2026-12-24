<?php

namespace App\Support;

use App\Models\Domain;
use App\Models\Note;
use App\Models\QuickLink;
use App\Models\Repository;
use App\Models\Service;
use App\Rules\RepositoryUrl;
use Illuminate\Validation\Rule;

/**
 * The kinds of records attached to a project. Routes, validation, forms and
 * the JSON import all read their definition from here.
 */
enum ProjectRecordType: string
{
    case Domains = 'domains';
    case Repositories = 'repositories';
    case Services = 'services';
    case Notes = 'notes';
    case Links = 'links';

    public function relation(): string
    {
        return match ($this) {
            self::Notes => 'projectNotes',
            self::Links => 'quickLinks',
            default => $this->value,
        };
    }

    /**
     * Key used by ProjectResource and therefore by exported files.
     */
    public function exportKey(): string
    {
        return match ($this) {
            self::Notes => 'project_notes',
            self::Links => 'quick_links',
            default => $this->value,
        };
    }

    /**
     * Column that identifies a record inside its project during an import.
     */
    public function naturalKey(): string
    {
        return match ($this) {
            self::Domains => 'domain',
            self::Repositories => 'repo_url',
            self::Services => 'service_name',
            self::Notes => 'title',
            self::Links => 'url',
        };
    }

    public function singular(): string
    {
        return match ($this) {
            self::Domains => 'domain',
            self::Repositories => 'repository',
            self::Services => 'service',
            self::Notes => 'note',
            self::Links => 'link',
        };
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return match ($this) {
            self::Domains => [
                'domain' => ['required', 'string', 'max:253', 'regex:/^(\*\.)?([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+[a-z0-9-]{2,}$/i'],
                'type' => ['required', Rule::in(Domain::TYPES)],
                'cloudflare_enabled' => ['sometimes', 'boolean'],
                'ssl_enabled' => ['sometimes', 'boolean'],
                'notes' => ['nullable', 'string', 'max:5000'],
            ],
            self::Repositories => [
                'repo_url' => ['required', 'string', 'max:255', new RepositoryUrl],
                'provider' => ['required', Rule::in(Repository::PROVIDERS)],
                'default_branch' => ['required', 'string', 'max:255'],
                'notes' => ['nullable', 'string', 'max:5000'],
            ],
            self::Services => [
                'service_name' => ['required', 'string', 'max:255'],
                'service_type' => ['required', Rule::in(Service::TYPES)],
                'local_port' => ['nullable', 'integer', 'between:1,65535'],
                'config_path' => ['nullable', 'string', 'max:255'],
                'log_hint' => ['nullable', 'string', 'max:255'],
                'notes' => ['nullable', 'string', 'max:5000'],
            ],
            self::Notes => [
                'title' => ['required', 'string', 'max:255'],
                'body' => ['required', 'string', 'max:20000'],
                'type' => ['required', Rule::in(Note::TYPES)],
                'pinned' => ['sometimes', 'boolean'],
            ],
            self::Links => [
                'label' => ['required', 'string', 'max:255'],
                'url' => ['required', 'url:http,https', 'max:255'],
                'type' => ['required', Rule::in(QuickLink::TYPES)],
            ],
        };
    }

    /**
     * Form fields: name => [label, input type, select options].
     *
     * @return array<string, array{0: string, 1: string, 2?: array<int, string>}>
     */
    public function fields(): array
    {
        return match ($this) {
            self::Domains => [
                'domain' => ['Domain', 'text'],
                'type' => ['Type', 'select', Domain::TYPES],
                'cloudflare_enabled' => ['Behind Cloudflare', 'checkbox'],
                'ssl_enabled' => ['HTTPS enabled', 'checkbox'],
                'notes' => ['Notes', 'textarea'],
            ],
            self::Repositories => [
                'repo_url' => ['Repository URL', 'text'],
                'provider' => ['Provider', 'select', Repository::PROVIDERS],
                'default_branch' => ['Default branch', 'text'],
                'notes' => ['Notes', 'textarea'],
            ],
            self::Services => [
                'service_name' => ['Service name', 'text'],
                'service_type' => ['Type', 'select', Service::TYPES],
                'local_port' => ['Local port', 'number'],
                'config_path' => ['Config path', 'text'],
                'log_hint' => ['Log command or path', 'text'],
                'notes' => ['Notes', 'textarea'],
            ],
            self::Notes => [
                'title' => ['Title', 'text'],
                'type' => ['Type', 'select', Note::TYPES],
                'body' => ['Text', 'textarea'],
                'pinned' => ['Pin to the top', 'checkbox'],
            ],
            self::Links => [
                'label' => ['Label', 'text'],
                'url' => ['URL', 'url'],
                'type' => ['Type', 'select', QuickLink::TYPES],
            ],
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function defaults(): array
    {
        return match ($this) {
            self::Repositories => ['provider' => 'GitHub', 'default_branch' => 'main'],
            self::Notes => ['type' => 'todo'],
            default => [],
        };
    }
}
