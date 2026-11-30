<?php

namespace App\Support;

/**
 * Reads config/permission_catalog.php and turns it into:
 *  - a flat list of every permission name the CRM uses,
 *  - a sections → modules → columns matrix for the Roles screen,
 *  - resolved default permission names for a role.
 *
 * Kept free of framework calls (except fromConfig) so it is easy to test.
 */
class PermissionCatalog
{
    public const COLUMNS = [
        'view'     => 'View',
        'create'   => 'Create',
        'edit'     => 'Edit',
        'show'     => 'Show',
        'delete'   => 'Delete',
        'active'   => 'Active',
        'upload'   => 'Upload',
        'download' => 'Download',
        'template' => 'Template',
    ];

    /** Name suffix → column. */
    private const SUFFIXES = [
        'access' => 'view', 'view' => 'view',
        'create' => 'create',
        'edit' => 'edit', 'update' => 'edit',
        'show' => 'show',
        'delete' => 'delete',
        'active' => 'active',
        'upload' => 'upload', 'import' => 'upload',
        'download' => 'download', 'export' => 'download',
        'template' => 'template',
    ];

    /** @var array<string, array{label:string, modules:array}> */
    private array $sections = [];

    public function __construct(private array $config)
    {
        foreach ($config['sections'] ?? [] as $sectionKey => [$sectionLabel, $modules]) {
            $parsed = [];
            foreach ($modules as $moduleKey => [$label, $perms]) {
                $parsed[$moduleKey] = $this->parseModule($moduleKey, $label, $perms);
            }
            $this->sections[$sectionKey] = ['label' => $sectionLabel, 'modules' => $parsed];
        }
    }

    public static function fromConfig(): self
    {
        return new self(config('permission_catalog'));
    }

    public function guard(): string
    {
        return $this->config['guard'] ?? 'users';
    }

    public function renames(): array
    {
        return $this->config['renames'] ?? [];
    }

    /**
     * @return array<string, array{label:string, modules:array<string, array{label:string, cells:array<string,string[]>, others:array<int,array{label:string,names:string[]}>}>}>
     */
    public function sections(): array
    {
        return $this->sections;
    }

    /** Every permission name in the catalog. */
    public function names(): array
    {
        $names = [];
        foreach ($this->sections as $section) {
            foreach ($section['modules'] as $module) {
                foreach ($this->moduleNames($module) as $n) {
                    $names[$n] = true;
                }
            }
        }
        return array_keys($names);
    }

    /**
     * Matrix for the UI. Permissions in the DB that are not in the catalog
     * are appended in an "Unlisted" section, grouped by their name prefix.
     *
     * @param array<string,int> $idsByName permission name → id (DB)
     */
    public function matrix(array $idsByName): array
    {
        $toIds = fn (array $names) => array_values(array_filter(array_map(fn ($n) => $idsByName[$n] ?? null, $names)));

        $out = [];
        $listed = [];
        foreach ($this->sections as $sectionKey => $section) {
            $modules = [];
            foreach ($section['modules'] as $moduleKey => $m) {
                $cells = [];
                foreach ($m['cells'] as $col => $names) {
                    if ($ids = $toIds($names)) {
                        $cells[$col] = ['ids' => $ids, 'names' => $names];
                    }
                }
                $others = [];
                foreach ($m['others'] as $o) {
                    if ($ids = $toIds($o['names'])) {
                        $others[] = ['label' => $o['label'], 'ids' => $ids, 'names' => $o['names']];
                    }
                }
                foreach ($this->moduleNames($m) as $n) {
                    $listed[$n] = true;
                }
                if ($cells || $others) {
                    $modules[] = ['key' => $moduleKey, 'label' => $m['label'], 'cells' => $cells, 'others' => $others];
                }
            }
            if ($modules) {
                $out[] = ['key' => $sectionKey, 'label' => $section['label'], 'modules' => $modules];
            }
        }

        // Anything in the DB the catalog does not know about.
        $unlisted = [];
        foreach ($idsByName as $name => $id) {
            if (isset($listed[$name])) {
                continue;
            }
            [$prefix, $col] = $this->splitSuffix($name);
            $key = $prefix ?? $name;
            $unlisted[$key] ??= ['key' => 'x_' . $key, 'label' => self::humanize($key), 'cells' => [], 'others' => []];
            if ($col && !isset($unlisted[$key]['cells'][$col])) {
                $unlisted[$key]['cells'][$col] = ['ids' => [$id], 'names' => [$name]];
            } else {
                $unlisted[$key]['others'][] = ['label' => self::humanize($name), 'ids' => [$id], 'names' => [$name]];
            }
        }
        if ($unlisted) {
            ksort($unlisted);
            $out[] = [
                'key' => 'unlisted',
                'label' => 'Not used in code',
                'note' => 'These exist in the database but no screen checks them.',
                'modules' => array_values($unlisted),
            ];
        }

        return $out;
    }

    /**
     * Resolve the default permission names for a role name, or null when
     * the catalog has no defaults for it.
     */
    public function defaultsForRole(string $roleName): ?array
    {
        $key = self::normalizeRole($roleName);
        $spec = null;
        foreach ($this->config['role_defaults'] ?? [] as $name => $s) {
            if (self::normalizeRole($name) === $key) {
                $spec = $s;
                break;
            }
        }
        if ($spec === null) {
            return null;
        }

        return $this->resolve($this->expandSpec($spec));
    }

    /** Resolve a token list (see config docs) to permission names. */
    public function resolve(array $tokens): array
    {
        $include = [];
        $exclude = [];
        foreach ($tokens as $token) {
            $negate = str_starts_with($token, '!');
            $names = $this->resolveToken($negate ? substr($token, 1) : $token);
            foreach ($names as $n) {
                if ($negate) {
                    $exclude[$n] = true;
                } else {
                    $include[$n] = true;
                }
            }
        }
        return array_values(array_diff(array_keys($include), array_keys($exclude)));
    }

    public static function normalizeRole(string $name): string
    {
        return strtolower(preg_replace('/[^a-z0-9]/i', '', $name));
    }

    public static function humanize(string $name): string
    {
        return ucwords(trim(preg_replace('/[_\-\s]+/', ' ', $name)));
    }

    // ------------------------------------------------------------------

    private function parseModule(string $key, string $label, array $perms): array
    {
        $cells = [];
        $others = [];
        $place = function (string $name, ?string $col, ?string $otherLabel) use (&$cells, &$others) {
            if ($col !== null && !isset($cells[$col])) {
                $cells[$col] = [$name];
                return;
            }
            $others[] = ['label' => $otherLabel ?? self::humanize($name), 'names' => [$name]];
        };

        foreach ($perms as $k => $v) {
            if (is_int($k)) {
                // 'beat_create' → derive the column from the suffix
                [, $col] = $this->splitSuffix($v);
                $place($v, $col, null);
            } elseif (isset(self::COLUMNS[$k])) {
                // 'create' => ['a', 'b'] → one checkbox, several names
                $cells[$k] = array_values(array_unique(array_merge($cells[$k] ?? [], (array) $v)));
            } elseif (isset(self::COLUMNS[$v])) {
                // 'branch' => 'view'
                $place($k, $v, null);
            } else {
                // 'expense_approve' => 'Approve'
                $place($k, null, $v);
            }
        }

        return ['label' => $label, 'cells' => $cells, 'others' => $others];
    }

    /** @return array{0:?string,1:?string} [prefix, column] */
    private function splitSuffix(string $name): array
    {
        if (preg_match('/^(.+)_(' . implode('|', array_keys(self::SUFFIXES)) . ')$/', $name, $m)) {
            return [$m[1], self::SUFFIXES[$m[2]]];
        }
        return [null, null];
    }

    private function moduleNames(array $module): array
    {
        $names = array_merge(...array_values($module['cells'] ?: [[]]));
        foreach ($module['others'] as $o) {
            $names = array_merge($names, $o['names']);
        }
        return $names;
    }

    /** Pick names out of a module for the given columns (null = all). */
    private function moduleColumns(array $module, ?array $cols): array
    {
        if ($cols === null) {
            return $this->moduleNames($module);
        }
        $names = [];
        foreach ($cols as $c) {
            if ($c === 'other') {
                foreach ($module['others'] as $o) {
                    $names = array_merge($names, $o['names']);
                }
            } else {
                $names = array_merge($names, $module['cells'][$c] ?? []);
            }
        }
        return $names;
    }

    private function expandSpec(string|array $spec, int $depth = 0): array
    {
        if ($depth > 5) {
            return [];
        }
        if (is_string($spec)) {
            $spec = [$spec];
        }
        $out = [];
        foreach ($spec as $token) {
            $presetName = null;
            if (preg_match('/^@preset:(\w+)$/', $token, $m)) {
                $presetName = $m[1];
            } elseif (preg_match('/^@(\w+)$/', $token, $m) && isset($this->config['role_presets'][$m[1]]) && !isset($this->sections[$m[1]])) {
                $presetName = $m[1];
            }
            if ($presetName !== null) {
                $out = array_merge($out, $this->expandSpec($this->config['role_presets'][$presetName] ?? [], $depth + 1));
            } else {
                $out[] = $token;
            }
        }
        return $out;
    }

    private function resolveToken(string $token): array
    {
        if (str_starts_with($token, '=')) {
            return [substr($token, 1)];
        }

        [$target, $colStr] = array_pad(explode(':', $token, 2), 2, null);
        $cols = $colStr === null ? null : array_map('trim', explode(',', $colStr));

        $modules = [];
        if ($target === '*') {
            foreach ($this->sections as $s) {
                $modules = array_merge($modules, array_values($s['modules']));
            }
        } elseif (str_starts_with($target, '@')) {
            $modules = array_values($this->sections[substr($target, 1)]['modules'] ?? []);
        } else {
            foreach ($this->sections as $s) {
                if (isset($s['modules'][$target])) {
                    $modules[] = $s['modules'][$target];
                }
            }
        }

        $names = [];
        foreach ($modules as $m) {
            $names = array_merge($names, $this->moduleColumns($m, $cols));
        }
        return $names;
    }
}
