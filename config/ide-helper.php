<?php

use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;

return [

    'filename' => 'meta/ide-helper.php',

    'models_filename' => 'meta/ide-helper-models.php',

    'meta_filename' => 'meta/phpstorm.php',

    'include_fluent' => true,

    'include_factory_builders' => true,

    'write_model_magic_where' => true,

    'write_model_external_builder_methods' => true,

    'write_model_relation_count_properties' => true,
    'write_model_relation_exists_properties' => false,

    'write_eloquent_model_mixins' => false,

    'include_helpers' => true,

    'helper_files' => [
        base_path().'/vendor/laravel/framework/src/Illuminate/Support/helpers.php',
        base_path().'/vendor/laravel/framework/src/Illuminate/Foundation/helpers.php',
    ],

    'model_locations' => [
        'app',
    ],

    'ignored_models' => [
    ],

    'model_hooks' => [
    ],

    'extra' => [
        'Eloquent' => ['Illuminate\Database\Eloquent\Builder', 'Illuminate\Database\Query\Builder'],
        'Session' => ['Illuminate\Session\Store'],
    ],

    'magic' => [],

    'interfaces' => [
    ],

    'model_camel_case_properties' => false,

    'type_overrides' => [
        'integer' => 'int',
        'boolean' => 'bool',
    ],

    'include_class_docblocks' => false,

    'force_fqn' => false,

    'use_generics_annotations' => true,

    'macro_default_return_types' => [
        Factory::class => PendingRequest::class,
    ],

    'additional_relation_types' => [],

    'additional_relation_return_types' => [],

    'enforce_nullable_relationships' => true,

    'post_migrate' => [
    ],

];
