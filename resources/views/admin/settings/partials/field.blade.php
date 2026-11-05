@php
    $type = $fieldCfg['type'] ?? null;

    if (!$type) {
        $type = match(true) {
            is_bool($value)             => 'boolean',
            is_array($value)            => 'json',
            is_int($value)              => 'number',
            is_float($value)            => 'number',
            str_contains($key, 'logo') ||
            str_contains($key, 'favicon') ||
            str_contains($key, 'image') => 'image',
            str_contains($key, 'password') ||
            str_contains($key, 'secret') => 'password',
            str_contains($key, 'description') ||
            str_contains($key, 'message') ||
            str_contains($key, 'policy') ||
            str_contains($key, 'signature') ||
            str_contains($key, 'notes') => 'textarea',
            default                     => 'text',
        };
    }
@endphp

@includeIf("admin.settings.partials.fields.{$type}", [
    'key'      => $key,
    'value'    => $value,
    'fieldCfg' => $fieldCfg,
    'label'    => $fieldCfg['label'] ?? ucwords(str_replace('_', ' ', $key)),
    'suffix'   => $fieldCfg['suffix'] ?? null,
    'options'  => $fieldCfg['options'] ?? [],
    'hint'     => $fieldCfg['description'] ?? null,
])