import {
    queryParams,
    type RouteQueryOptions,
    type RouteDefinition,
    type RouteFormDefinition,
    applyUrlDefaults,
} from './../../wayfinder';
/**
 * @see \App\Http\Controllers\MedicalRecordController::store
 * @see app/Http/Controllers/MedicalRecordController.php:15
 * @route '/patients/{patient}/records'
 */
export const store = (
    args:
        | { patient: number | { id: number } }
        | [patient: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
});

store.definition = {
    methods: ['post'],
    url: '/patients/{patient}/records',
} satisfies RouteDefinition<['post']>;

/**
 * @see \App\Http\Controllers\MedicalRecordController::store
 * @see app/Http/Controllers/MedicalRecordController.php:15
 * @route '/patients/{patient}/records'
 */
store.url = (
    args:
        | { patient: number | { id: number } }
        | [patient: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { patient: args };
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { patient: args.id };
    }

    if (Array.isArray(args)) {
        args = {
            patient: args[0],
        };
    }

    args = applyUrlDefaults(args);

    const parsedArgs = {
        patient:
            typeof args.patient === 'object' ? args.patient.id : args.patient,
    };

    return (
        store.definition.url
            .replace('{patient}', parsedArgs.patient.toString())
            .replace(/\/+$/, '') + queryParams(options)
    );
};

/**
 * @see \App\Http\Controllers\MedicalRecordController::store
 * @see app/Http/Controllers/MedicalRecordController.php:15
 * @route '/patients/{patient}/records'
 */
store.post = (
    args:
        | { patient: number | { id: number } }
        | [patient: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
});

/**
 * @see \App\Http\Controllers\MedicalRecordController::store
 * @see app/Http/Controllers/MedicalRecordController.php:15
 * @route '/patients/{patient}/records'
 */
const storeForm = (
    args:
        | { patient: number | { id: number } }
        | [patient: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteFormDefinition<'post'> => ({
    action: store.url(args, options),
    method: 'post',
});

/**
 * @see \App\Http\Controllers\MedicalRecordController::store
 * @see app/Http/Controllers/MedicalRecordController.php:15
 * @route '/patients/{patient}/records'
 */
storeForm.post = (
    args:
        | { patient: number | { id: number } }
        | [patient: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteFormDefinition<'post'> => ({
    action: store.url(args, options),
    method: 'post',
});

store.form = storeForm;

/**
 * @see \App\Http\Controllers\MedicalRecordController::update
 * @see app/Http/Controllers/MedicalRecordController.php:38
 * @route '/records/{record}'
 */
export const update = (
    args:
        | { record: number | { id: number } }
        | [record: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
});

update.definition = {
    methods: ['put'],
    url: '/records/{record}',
} satisfies RouteDefinition<['put']>;

/**
 * @see \App\Http\Controllers\MedicalRecordController::update
 * @see app/Http/Controllers/MedicalRecordController.php:38
 * @route '/records/{record}'
 */
update.url = (
    args:
        | { record: number | { id: number } }
        | [record: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { record: args };
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { record: args.id };
    }

    if (Array.isArray(args)) {
        args = {
            record: args[0],
        };
    }

    args = applyUrlDefaults(args);

    const parsedArgs = {
        record: typeof args.record === 'object' ? args.record.id : args.record,
    };

    return (
        update.definition.url
            .replace('{record}', parsedArgs.record.toString())
            .replace(/\/+$/, '') + queryParams(options)
    );
};

/**
 * @see \App\Http\Controllers\MedicalRecordController::update
 * @see app/Http/Controllers/MedicalRecordController.php:38
 * @route '/records/{record}'
 */
update.put = (
    args:
        | { record: number | { id: number } }
        | [record: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
});

/**
 * @see \App\Http\Controllers\MedicalRecordController::update
 * @see app/Http/Controllers/MedicalRecordController.php:38
 * @route '/records/{record}'
 */
const updateForm = (
    args:
        | { record: number | { id: number } }
        | [record: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        },
    }),
    method: 'post',
});

/**
 * @see \App\Http\Controllers\MedicalRecordController::update
 * @see app/Http/Controllers/MedicalRecordController.php:38
 * @route '/records/{record}'
 */
updateForm.put = (
    args:
        | { record: number | { id: number } }
        | [record: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        },
    }),
    method: 'post',
});

update.form = updateForm;

/**
 * @see \App\Http\Controllers\MedicalRecordController::destroy
 * @see app/Http/Controllers/MedicalRecordController.php:51
 * @route '/records/{record}'
 */
export const destroy = (
    args:
        | { record: number | { id: number } }
        | [record: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
});

destroy.definition = {
    methods: ['delete'],
    url: '/records/{record}',
} satisfies RouteDefinition<['delete']>;

/**
 * @see \App\Http\Controllers\MedicalRecordController::destroy
 * @see app/Http/Controllers/MedicalRecordController.php:51
 * @route '/records/{record}'
 */
destroy.url = (
    args:
        | { record: number | { id: number } }
        | [record: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { record: args };
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { record: args.id };
    }

    if (Array.isArray(args)) {
        args = {
            record: args[0],
        };
    }

    args = applyUrlDefaults(args);

    const parsedArgs = {
        record: typeof args.record === 'object' ? args.record.id : args.record,
    };

    return (
        destroy.definition.url
            .replace('{record}', parsedArgs.record.toString())
            .replace(/\/+$/, '') + queryParams(options)
    );
};

/**
 * @see \App\Http\Controllers\MedicalRecordController::destroy
 * @see app/Http/Controllers/MedicalRecordController.php:51
 * @route '/records/{record}'
 */
destroy.delete = (
    args:
        | { record: number | { id: number } }
        | [record: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
});

/**
 * @see \App\Http\Controllers\MedicalRecordController::destroy
 * @see app/Http/Controllers/MedicalRecordController.php:51
 * @route '/records/{record}'
 */
const destroyForm = (
    args:
        | { record: number | { id: number } }
        | [record: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        },
    }),
    method: 'post',
});

/**
 * @see \App\Http\Controllers\MedicalRecordController::destroy
 * @see app/Http/Controllers/MedicalRecordController.php:51
 * @route '/records/{record}'
 */
destroyForm.delete = (
    args:
        | { record: number | { id: number } }
        | [record: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        },
    }),
    method: 'post',
});

destroy.form = destroyForm;

const records = {
    store: Object.assign(store, store),
    update: Object.assign(update, update),
    destroy: Object.assign(destroy, destroy),
};

export default records;
