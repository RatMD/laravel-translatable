<?php

return [
    /*
     |--------------------------------------------------------------------------
     | Array-like casts
     |--------------------------------------------------------------------------
     |
     | List of cast types and cast classes that should be treated array-like.
     | Used to determine whether a translatable attribute should be stored
     | as array or interpreted as locale-to-value array map.
     |
     */
    'array_like_casts' => [
        'array',
        'json',
        'object',
        'collection',
        'encrypted:array',
        'encrypted:object',
        \Illuminate\Database\Eloquent\Casts\AsArrayObject::class,
        \Illuminate\Database\Eloquent\Casts\AsCollection::class,
    ],

    /*
     |--------------------------------------------------------------------------
     | Array-like attributes
     |--------------------------------------------------------------------------
     |
     | List of global attribute names that should always be treated array-like
     | even if they are not explicitly cast in the model. Used to handle
     | custom attributes or exceptions where array storage is required.
     |
     */
    'array_like_attributes' => [ ],

    /*
     |--------------------------------------------------------------------------
     | Translation model
     |--------------------------------------------------------------------------
     |
     | Leave null to choose the SQL or MongoDB model automatically.
     | Set a custom model class here or on the parent model.
     |
     */
    'translatable_model' => null,
];
